<?php

namespace App\Dto;

use App\Entity\Company;
use App\Entity\Game;
use App\Entity\Genre;
use App\Entity\Platform;

/**
 * Fiche d'un jeu exposée par l'API, en lecture seule.
 *
 * Seuls ces champs sont renvoyés : les données internes de l'entité (rawData, igdbId) ne sortent jamais.
 */
final readonly class GameDetails
{
    public const string DATE_FORMAT = 'Y-m-d';
    private const string COVER_URL = 'https://images.igdb.com/igdb/image/upload/t_cover_big/%s.jpg';

    /**
     * @param list<string>      $developers
     * @param list<string>      $publishers
     * @param list<string>      $platforms
     * @param list<string>      $genres
     * @param list<RelatedGame> $relatedGames
     */
    public function __construct(
        public string $slug,
        public string $title,
        public string $type,
        public ?string $releaseDate,
        public ?string $summary,
        public ?string $coverUrl,
        public array $developers,
        public array $publishers,
        public array $platforms,
        public array $genres,
        public array $relatedGames,
    ) {
    }

    public static function fromEntity(Game $game): self
    {
        return new self(
            slug: (string) $game->getSlug(),
            title: (string) $game->getTitle(),
            type: (string) $game->getType()?->value,
            releaseDate: $game->getReleaseDate()?->format(self::DATE_FORMAT),
            summary: $game->getSummary(),
            coverUrl: self::coverUrl($game->getCoverImageId()),
            developers: self::sortedNames($game->getDevelopers()),
            publishers: self::sortedNames($game->getPublishers()),
            platforms: self::sortedNames($game->getPlatforms()),
            genres: self::sortedNames($game->getGenres()),
            relatedGames: self::relatedGames($game),
        );
    }

    public static function coverUrl(?string $coverImageId): ?string
    {
        if (null === $coverImageId || '' === $coverImageId) {
            return null;
        }

        return sprintf(self::COVER_URL, $coverImageId);
    }

    /**
     * @param iterable<Company|Genre|Platform> $items
     *
     * @return list<string>
     */
    private static function sortedNames(iterable $items): array
    {
        $names = [];
        foreach ($items as $item) {
            $names[] = (string) $item->getName();
        }
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);

        return $names;
    }

    /**
     * Jeu de base d'abord, puis extensions par date de sortie (sans date en dernier) puis par titre.
     * Le jeu lui-même et les doublons sont écartés.
     *
     * @return list<RelatedGame>
     */
    private static function relatedGames(Game $game): array
    {
        $related = [];

        $baseGame = $game->getBaseGame();
        if (null !== $baseGame && $baseGame !== $game && $baseGame->getSlug() !== $game->getSlug()) {
            $related[(string) $baseGame->getSlug()] = RelatedGame::fromEntity($baseGame, RelatedGame::RELATION_BASE_GAME);
        }

        $expansions = $game->getExpansions()->toArray();
        usort($expansions, static fn (Game $a, Game $b): int => [null === $a->getReleaseDate(), $a->getReleaseDate(), $a->getTitle()]
            <=> [null === $b->getReleaseDate(), $b->getReleaseDate(), $b->getTitle()]);

        foreach ($expansions as $expansion) {
            $slug = (string) $expansion->getSlug();
            if ($expansion === $game || $slug === $game->getSlug() || isset($related[$slug])) {
                continue;
            }
            $related[$slug] = RelatedGame::fromEntity($expansion, RelatedGame::RELATION_EXPANSION);
        }

        return array_values($related);
    }
}
