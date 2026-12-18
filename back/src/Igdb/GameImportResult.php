<?php

namespace App\Igdb;

use App\Entity\Game;

/**
 * Résultat d'un import : le jeu et s'il vient d'être créé (sinon mis à jour).
 */
final readonly class GameImportResult
{
    public function __construct(
        public Game $game,
        public bool $created,
    ) {
    }
}
