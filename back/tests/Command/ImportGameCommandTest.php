<?php

namespace App\Tests\Command;

use App\Command\ImportGameCommand;
use App\Igdb\GameImporter;
use App\Igdb\IgdbClient;
use App\Repository\CompanyRepository;
use App\Repository\GameRepository;
use App\Repository\GenreRepository;
use App\Repository\PlatformRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class ImportGameCommandTest extends TestCase
{
    public function testAfficheLesVersionsFusionneesEtLesPlateformesAjoutees(): void
    {
        $tester = $this->tester([
            [['id' => 1, 'name' => 'Jeu', 'slug' => 'jeu', 'platforms' => [['id' => 6, 'name' => 'PC']]]],
            [['id' => 2, 'game_type' => GameImporter::PORT_TYPE_ID, 'parent_game' => 1, 'platforms' => [['id' => 130, 'name' => 'Nintendo Switch']]]],
            [],
        ]);

        self::assertSame(Command::SUCCESS, $tester->execute(['name' => 'Jeu']));
        $output = $tester->getDisplay(true);
        self::assertStringContainsString('Jeu créé : Jeu (IGDB 1).', $output);
        self::assertStringContainsString('Portages et éditions fusionnés : 1', $output);
        self::assertStringContainsString('Plateformes ajoutées par ces versions : Nintendo Switch', $output);
    }

    public function testAfficheAucunePlateformeAjoutee(): void
    {
        $tester = $this->tester([
            [['id' => 1, 'name' => 'Jeu', 'slug' => 'jeu', 'platforms' => [['id' => 6, 'name' => 'PC']]]],
            [],
        ]);

        self::assertSame(Command::SUCCESS, $tester->execute(['name' => 'Jeu']));
        $output = $tester->getDisplay(true);
        self::assertStringContainsString('Portages et éditions fusionnés : 0', $output);
        self::assertStringContainsString('Plateformes ajoutées par ces versions : aucune', $output);
    }

    public function testAucunJeuTrouve(): void
    {
        $tester = $this->tester([[]]);

        self::assertSame(Command::FAILURE, $tester->execute(['name' => 'Introuvable']));
        self::assertStringContainsString('Aucun jeu principal trouvé', $tester->getDisplay(true));
    }

    /**
     * @param list<list<array<string, mixed>>> $igdbResponses réponses successives d'IGDB après le jeton
     */
    private function tester(array $igdbResponses): CommandTester
    {
        $responses = [new JsonMockResponse(['access_token' => 'jeton-test'])];
        foreach ($igdbResponses as $body) {
            $responses[] = new JsonMockResponse($body);
        }

        $importer = new GameImporter(
            new IgdbClient(new MockHttpClient($responses), 'id-test', 'secret-test'),
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(GameRepository::class),
            $this->createStub(PlatformRepository::class),
            $this->createStub(GenreRepository::class),
            $this->createStub(CompanyRepository::class),
        );

        return new CommandTester(new ImportGameCommand($importer));
    }
}
