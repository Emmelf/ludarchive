<?php

namespace App\Igdb;

use App\Entity\Company;
use App\Entity\Game;
use App\Entity\Genre;
use App\Entity\Platform;
use App\Enum\GameType;
use App\Repository\CompanyRepository;
use App\Repository\GameRepository;
use App\Repository\GenreRepository;
use App\Repository\PlatformRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Importe depuis IGDB un jeu principal cherché par son nom
 * (voir docs/specifications-techniques.md, « Import depuis IGDB »).
 */
final class GameImporter
{
    /**
     * Identifiant IGDB du type « Main Game » : game_type remplace l'ancien champ category, où main_game = 0.
     */
    public const int MAIN_GAME_TYPE_ID = 0;

    /**
     * Autres identifiants de game_type utilisés, repris de l'énumération category qu'il remplace.
     */
    public const int EXPANSION_TYPE_ID = 2;
    public const int STANDALONE_EXPANSION_TYPE_ID = 4;
    public const int MOD_TYPE_ID = 5;
    public const int REMAKE_TYPE_ID = 8;
    public const int REMASTER_TYPE_ID = 9;
    public const int PORT_TYPE_ID = 11;
    public const int UPDATE_TYPE_ID = 14;

    /** Types qui ont leur propre fiche ou sont ignorés : jamais fusionnés dans le jeu de base. */
    private const array NOT_A_VERSION_TYPE_IDS = [
        self::EXPANSION_TYPE_ID,
        self::STANDALONE_EXPANSION_TYPE_ID,
        self::MOD_TYPE_ID,
        self::REMAKE_TYPE_ID,
        self::REMASTER_TYPE_ID,
    ];

    /** Types rattachés par parent_game (les autres jeux liés par parent_game : DLC, extensions, bundles). */
    private const array PARENT_GAME_VERSION_TYPE_IDS = [self::PORT_TYPE_ID, self::UPDATE_TYPE_ID];

    /** Garde-fou : nombre maximal de niveaux suivis dans les chaînes de versions. */
    private const int MAX_VERSION_DEPTH = 10;

    private const string VERSION_FIELDS = 'id, name, game_type, parent_game, version_parent, platforms.id, platforms.name';

    private const string FIELDS = 'id, name, slug, summary, first_release_date, game_type, cover.image_id, '
        .'platforms.id, platforms.name, genres.id, genres.name, '
        .'involved_companies.company.id, involved_companies.company.name, '
        .'involved_companies.developer, involved_companies.publisher';

    /** @var array<int, Platform> plateformes déjà traitées pendant l'import, par igdbId */
    private array $platforms = [];

    /** @var array<int, Genre> */
    private array $genres = [];

    /** @var array<int, Company> */
    private array $companies = [];

    public function __construct(
        private readonly IgdbClient $igdbClient,
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRepository $gameRepository,
        private readonly PlatformRepository $platformRepository,
        private readonly GenreRepository $genreRepository,
        private readonly CompanyRepository $companyRepository,
    ) {
    }

    /**
     * Crée ou met à jour le jeu principal le plus pertinent pour ce nom ; null si IGDB n'en trouve aucun.
     */
    public function importByName(string $name): ?GameImportResult
    {
        $query = \sprintf(
            'search "%s"; fields %s; where game_type = %d & version_parent = null; limit 1;',
            self::escape($name),
            self::FIELDS,
            self::MAIN_GAME_TYPE_ID,
        );

        $data = $this->igdbClient->query('games', $query)[0] ?? null;
        if (null === $data) {
            return null;
        }

        $this->platforms = $this->genres = $this->companies = [];

        $igdbId = self::toInt($data['id'] ?? null);
        $game = $this->gameRepository->findOneBy(['igdbId' => $igdbId]);
        $created = null === $game;
        if (null === $game) {
            $game = (new Game())->setIgdbId($igdbId);
            $this->entityManager->persist($game);
        }

        $releaseDate = $data['first_release_date'] ?? null;
        $cover = $data['cover'] ?? null;

        $game
            ->setTitle(self::toString($data['name'] ?? null))
            ->setSlug(self::toString($data['slug'] ?? null))
            ->setSummary(\is_string($data['summary'] ?? null) ? $data['summary'] : null)
            ->setReleaseDate(\is_int($releaseDate) ? new \DateTimeImmutable('@'.$releaseDate) : null)
            ->setCoverImageId(\is_array($cover) && \is_string($cover['image_id'] ?? null) ? $cover['image_id'] : null)
            ->setType(GameType::MainGame)
            ->setRawData($data);

        // Les relations reflètent IGDB : on les vide avant de les reconstruire.
        // Plateformes du jeu de base, puis celles de ses portages et éditions (F10.2).
        $game->getPlatforms()->clear();
        foreach (self::items($data, 'platforms') as $item) {
            $game->addPlatform($this->platform($item));
        }
        $versions = $this->findVersions($igdbId);
        $addedPlatformNames = [];
        foreach ($versions as $version) {
            foreach (self::items($version, 'platforms') as $item) {
                $platform = $this->platform($item);
                if (!$game->getPlatforms()->contains($platform)) {
                    $game->addPlatform($platform);
                    $addedPlatformNames[] = (string) $platform->getName();
                }
            }
        }

        $game->getGenres()->clear();
        foreach (self::items($data, 'genres') as $item) {
            $game->addGenre($this->genre($item));
        }

        $game->getDevelopers()->clear();
        $game->getPublishers()->clear();
        foreach (self::items($data, 'involved_companies') as $involvement) {
            $company = $involvement['company'] ?? null;
            if (!\is_array($company)) {
                continue;
            }
            // Les sociétés ni développeur ni éditeur (portage, support) sont ignorées.
            if (true === ($involvement['developer'] ?? false)) {
                $game->addDeveloper($this->company($company));
            }
            if (true === ($involvement['publisher'] ?? false)) {
                $game->addPublisher($this->company($company));
            }
        }

        $this->entityManager->flush();

        return new GameImportResult($game, $created, \count($versions), $addedPlatformNames);
    }

    /**
     * Portages et éditions du jeu de base, en suivant les chaînes parent_game et version_parent
     * (une édition d'un portage remonte jusqu'au jeu de base).
     *
     * Parcours en largeur : chaque tour demande à IGDB les jeux rattachés au tour précédent. Les identifiants déjà vus
     * ne sont jamais redemandés, ce qui empêche une boucle infinie si les données IGDB contiennent un cycle.
     *
     * @return list<array<string, mixed>>
     */
    private function findVersions(int $baseGameId): array
    {
        $versions = [];
        $seen = [$baseGameId => true];
        $parentIds = [$baseGameId];

        for ($depth = 0; [] !== $parentIds && $depth < self::MAX_VERSION_DEPTH; ++$depth) {
            $ids = implode(',', $parentIds);
            $candidates = $this->igdbClient->query('games', \sprintf(
                'fields %s; where version_parent = (%s) | parent_game = (%s); limit 500;',
                self::VERSION_FIELDS,
                $ids,
                $ids,
            ));

            $nextParentIds = [];
            foreach ($candidates as $candidate) {
                $id = self::toInt($candidate['id'] ?? null);
                if (isset($seen[$id]) || !self::isVersionOf($candidate, $parentIds)) {
                    continue;
                }
                $seen[$id] = true;
                $versions[] = $candidate;
                $nextParentIds[] = $id;
            }
            $parentIds = $nextParentIds;
        }

        return $versions;
    }

    /**
     * Un jeu est une version (pas de fiche) s'il est l'édition d'un jeu de la chaîne (version_parent),
     * ou un portage ou une mise à jour d'un jeu de la chaîne (parent_game).
     *
     * @param array<string, mixed> $candidate
     * @param list<int>            $parentIds
     */
    private static function isVersionOf(array $candidate, array $parentIds): bool
    {
        $type = $candidate['game_type'] ?? null;
        if (\in_array($type, self::NOT_A_VERSION_TYPE_IDS, true)) {
            return false;
        }

        if (\in_array($candidate['version_parent'] ?? null, $parentIds, true)) {
            return true;
        }

        return \in_array($type, self::PARENT_GAME_VERSION_TYPE_IDS, true)
            && \in_array($candidate['parent_game'] ?? null, $parentIds, true);
    }

    /**
     * Échappe un texte pour une chaîne Apicalypse entre guillemets.
     */
    public static function escape(string $text): string
    {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], $text);
    }

    /** @param array<mixed> $item */
    private function platform(array $item): Platform
    {
        $igdbId = self::toInt($item['id'] ?? null);
        $platform = $this->platforms[$igdbId] ??= $this->platformRepository->findOneBy(['igdbId' => $igdbId])
            ?? $this->persist((new Platform())->setIgdbId($igdbId));

        return $platform->setName(self::toString($item['name'] ?? null));
    }

    /** @param array<mixed> $item */
    private function genre(array $item): Genre
    {
        $igdbId = self::toInt($item['id'] ?? null);
        $genre = $this->genres[$igdbId] ??= $this->genreRepository->findOneBy(['igdbId' => $igdbId])
            ?? $this->persist((new Genre())->setIgdbId($igdbId));

        return $genre->setName(self::toString($item['name'] ?? null));
    }

    /** @param array<mixed> $item */
    private function company(array $item): Company
    {
        $igdbId = self::toInt($item['id'] ?? null);
        $company = $this->companies[$igdbId] ??= $this->companyRepository->findOneBy(['igdbId' => $igdbId])
            ?? $this->persist((new Company())->setIgdbId($igdbId));

        return $company->setName(self::toString($item['name'] ?? null));
    }

    /**
     * @template T of object
     *
     * @param T $entity
     *
     * @return T
     */
    private function persist(object $entity): object
    {
        $this->entityManager->persist($entity);

        return $entity;
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<array<mixed>>
     */
    private static function items(array $data, string $key): array
    {
        $items = $data[$key] ?? [];

        return \is_array($items) ? array_values(array_filter($items, \is_array(...))) : [];
    }

    private static function toInt(mixed $value): int
    {
        if (!\is_int($value)) {
            throw new \UnexpectedValueException('Identifiant IGDB manquant ou invalide.');
        }

        return $value;
    }

    private static function toString(mixed $value): string
    {
        if (!\is_string($value)) {
            throw new \UnexpectedValueException('Champ texte IGDB manquant ou invalide.');
        }

        return $value;
    }
}
