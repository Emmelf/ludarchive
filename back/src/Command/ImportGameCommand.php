<?php

namespace App\Command;

use App\Igdb\GameImporter;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:import-game', description: 'Importe depuis IGDB un jeu principal par son nom')]
final class ImportGameCommand
{
    public function __construct(
        private readonly GameImporter $gameImporter,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Nom du jeu à chercher sur IGDB')]
        string $name,
    ): int {
        $result = $this->gameImporter->importByName($name);

        if (null === $result) {
            $io->warning(\sprintf('Aucun jeu principal trouvé pour « %s ».', $name));

            return Command::FAILURE;
        }

        $io->success(\sprintf(
            'Jeu %s : %s (IGDB %d).',
            $result->created ? 'créé' : 'mis à jour',
            $result->game->getTitle(),
            $result->game->getIgdbId(),
        ));
        $io->text([
            \sprintf('Portages et éditions fusionnés : %d', $result->mergedVersionCount),
            \sprintf(
                'Plateformes ajoutées par ces versions : %s',
                [] === $result->addedPlatformNames ? 'aucune' : implode(', ', $result->addedPlatformNames),
            ),
        ]);

        return Command::SUCCESS;
    }
}
