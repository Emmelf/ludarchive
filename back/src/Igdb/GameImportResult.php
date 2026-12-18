<?php

namespace App\Igdb;

use App\Entity\Game;

/**
 * Résultat d'un import : le jeu, s'il vient d'être créé (sinon mis à jour), le nombre de portages et d'éditions
 * fusionnés et les plateformes qu'ils ont ajoutées au jeu de base.
 */
final readonly class GameImportResult
{
    /**
     * @param list<string> $addedPlatformNames
     */
    public function __construct(
        public Game $game,
        public bool $created,
        public int $mergedVersionCount,
        public array $addedPlatformNames,
    ) {
    }
}
