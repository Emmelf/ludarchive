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
            'search "%s"; fields %s; where game_type = %d; limit 1;',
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
        $game->getPlatforms()->clear();
        foreach (self::items($data, 'platforms') as $item) {
            $game->addPlatform($this->platform($item));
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

        return new GameImportResult($game, $created);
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
