<?php

namespace App\Tests\Igdb;

use App\Entity\Company;
use App\Entity\Game;
use App\Entity\Platform;
use App\Enum\GameType;
use App\Igdb\GameImporter;
use App\Igdb\IgdbClient;
use App\Repository\CompanyRepository;
use App\Repository\GameRepository;
use App\Repository\GenreRepository;
use App\Repository\PlatformRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class GameImporterTest extends TestCase
{
    /** @var list<object> entités passées à persist() */
    private array $persisted = [];

    private int $flushCount = 0;

    private JsonMockResponse $gamesResponse;

    public function testJeuCree(): void
    {
        $importer = $this->importer([self::witcher3()]);

        $result = $importer->importByName('The "Witcher" 3');

        self::assertNotNull($result);
        self::assertTrue($result->created);
        $game = $result->game;
        self::assertSame(1942, $game->getIgdbId());
        self::assertSame('The Witcher 3: Wild Hunt', $game->getTitle());
        self::assertSame('the-witcher-3-wild-hunt', $game->getSlug());
        self::assertSame('RPG en monde ouvert.', $game->getSummary());
        self::assertSame('2015-05-19', $game->getReleaseDate()?->format('Y-m-d'));
        self::assertSame('co1wyy', $game->getCoverImageId());
        self::assertSame(GameType::MainGame, $game->getType());
        self::assertSame(self::witcher3(), $game->getRawData());

        self::assertSame(['PC', 'PlayStation 4'], $game->getPlatforms()->map(static fn (Platform $p) => $p->getName())->getValues());
        self::assertSame(['Role-playing (RPG)'], $game->getGenres()->map(static fn ($g) => $g->getName())->getValues());
        self::assertSame(['CD Projekt RED'], $game->getDevelopers()->map(static fn (Company $c) => $c->getName())->getValues());
        self::assertSame(['CD Projekt RED', 'Bandai Namco'], $game->getPublishers()->map(static fn (Company $c) => $c->getName())->getValues());
        // Société à la fois développeur et éditeur : une seule entité ; société de portage ignorée.
        self::assertSame($game->getDevelopers()->first(), $game->getPublishers()->first());
        self::assertCount(1 + 2 + 1 + 2, $this->persisted, 'jeu, 2 plateformes, 1 genre, 2 sociétés');
        self::assertSame(1, $this->flushCount);

        $query = $this->gamesResponse->getRequestOptions()['body'];
        self::assertIsString($query);
        self::assertStringStartsWith('search "The \"Witcher\" 3";', $query);
        self::assertStringContainsString('where game_type = 0;', $query);
    }

    public function testJeuExistantMisAJourSansDoublon(): void
    {
        $existing = (new Game())
            ->setIgdbId(1942)
            ->setTitle('Ancien titre')
            ->setSlug('ancien-slug')
            ->setType(GameType::MainGame)
            ->addPlatform((new Platform())->setIgdbId(999)->setName('Plateforme retirée'));
        $importer = $this->importer([self::witcher3()], $existing);

        $result = $importer->importByName('The Witcher 3');

        self::assertNotNull($result);
        self::assertFalse($result->created);
        self::assertSame($existing, $result->game);
        self::assertSame('The Witcher 3: Wild Hunt', $existing->getTitle());
        self::assertSame(['PC', 'PlayStation 4'], $existing->getPlatforms()->map(static fn (Platform $p) => $p->getName())->getValues());
        self::assertNotContains($existing, $this->persisted);
        self::assertEmpty(array_filter($this->persisted, static fn (object $e) => $e instanceof Game), 'aucun nouveau jeu');
        self::assertSame(1, $this->flushCount);
    }

    public function testAucunResultat(): void
    {
        $importer = $this->importer([]);

        self::assertNull($importer->importByName('Jeu introuvable'));
        self::assertSame([], $this->persisted);
        self::assertSame(0, $this->flushCount);
    }

    public function testEchappementApicalypse(): void
    {
        self::assertSame('Ab \"c\" \\\\ d', GameImporter::escape('Ab "c" \\ d'));
    }

    /**
     * @param list<array<string, mixed>> $igdbGames
     */
    private function importer(array $igdbGames, ?Game $existingGame = null): GameImporter
    {
        $this->gamesResponse = new JsonMockResponse($igdbGames);
        $igdbClient = new IgdbClient(
            new MockHttpClient([new JsonMockResponse(['access_token' => 'jeton-test']), $this->gamesResponse]),
            'id-test',
            'secret-test',
        );

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(function (object $entity): void {
            $this->persisted[] = $entity;
        });
        $entityManager->method('flush')->willReturnCallback(function (): void {
            ++$this->flushCount;
        });

        $gameRepository = $this->createStub(GameRepository::class);
        $gameRepository->method('findOneBy')->willReturn($existingGame);

        return new GameImporter(
            $igdbClient,
            $entityManager,
            $gameRepository,
            $this->createStub(PlatformRepository::class),
            $this->createStub(GenreRepository::class),
            $this->createStub(CompanyRepository::class),
        );
    }

    /**
     * Réponse simulée de /games, au format d'IGDB.
     *
     * @return array<string, mixed>
     */
    private static function witcher3(): array
    {
        return [
            'id' => 1942,
            'name' => 'The Witcher 3: Wild Hunt',
            'slug' => 'the-witcher-3-wild-hunt',
            'summary' => 'RPG en monde ouvert.',
            'first_release_date' => 1431993600,
            'game_type' => 0,
            'cover' => ['id' => 89386, 'image_id' => 'co1wyy'],
            'platforms' => [['id' => 6, 'name' => 'PC'], ['id' => 48, 'name' => 'PlayStation 4']],
            'genres' => [['id' => 12, 'name' => 'Role-playing (RPG)']],
            'involved_companies' => [
                ['id' => 1, 'company' => ['id' => 908, 'name' => 'CD Projekt RED'], 'developer' => true, 'publisher' => true],
                ['id' => 2, 'company' => ['id' => 248, 'name' => 'Bandai Namco'], 'developer' => false, 'publisher' => true],
                ['id' => 3, 'company' => ['id' => 777, 'name' => 'Studio de portage'], 'developer' => false, 'publisher' => false],
            ],
        ];
    }
}
