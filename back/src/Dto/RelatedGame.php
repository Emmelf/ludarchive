<?php

namespace App\Dto;

use App\Entity\Game;

/**
 * Jeu lié affiché sur la fiche d'un jeu : son jeu de base ou l'une de ses extensions.
 */
final readonly class RelatedGame
{
    public const string RELATION_BASE_GAME = 'jeu_de_base';
    public const string RELATION_EXPANSION = 'extension';

    public function __construct(
        public string $slug,
        public string $title,
        public string $type,
        public ?string $releaseDate,
        public ?string $coverUrl,
        public string $relation,
    ) {
    }

    public static function fromEntity(Game $game, string $relation): self
    {
        return new self(
            slug: (string) $game->getSlug(),
            title: (string) $game->getTitle(),
            type: (string) $game->getType()?->value,
            releaseDate: $game->getReleaseDate()?->format(GameDetails::DATE_FORMAT),
            coverUrl: GameDetails::coverUrl($game->getCoverImageId()),
            relation: $relation,
        );
    }
}
