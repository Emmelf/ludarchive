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
    private const int BASE_ID = 1942;

    /** @var list<object> entités passées à persist() */
    private array $persisted = [];

    private int $flushCount = 0;

    /** @var list<string> requêtes Apicalypse reçues par le faux IGDB */
    private array $queries = [];

    public function testJeuCree(): void
    {
        $importer = $this->importer([self::witcher3()]);

        $result = $importer->importByName('The "Witcher" 3');

        self::assertNotNull($result);
        self::assertTrue($result->created);
        $game = $result->game;
        self::assertSame(self::BASE_ID, $game->getIgdbId());
        self::assertSame('The Witcher 3: Wild Hunt', $game->getTitle());
        self::assertSame('the-witcher-3-wild-hunt', $game->getSlug());
        self::assertSame('RPG en monde ouvert.', $game->getSummary());
        self::assertSame('2015-05-19', $game->getReleaseDate()?->format('Y-m-d'));
        self::assertSame('co1wyy', $game->getCoverImageId());
        self::assertSame(GameType::MainGame, $game->getType());
        self::assertSame(self::witcher3(), $game->getRawData());

        self::assertSame(['PC', 'PlayStation 4'], self::platformNames($game));
        self::assertSame(0, $result->mergedVersionCount);
        self::assertSame([], $result->addedPlatformNames);
        self::assertSame(['Role-playing (RPG)'], $game->getGenres()->map(static fn ($g) => $g->getName())->getValues());
        self::assertSame(['CD Projekt RED'], $game->getDevelopers()->map(static fn (Company $c) => $c->getName())->getValues());
        self::assertSame(['CD Projekt RED', 'Bandai Namco'], $game->getPublishers()->map(static fn (Company $c) => $c->getName())->getValues());
        // Société à la fois développeur et éditeur : une seule entité ; société de portage ignorée.
        self::assertSame($game->getDevelopers()->first(), $game->getPublishers()->first());
        self::assertCount(1 + 2 + 1 + 2, $this->persisted, 'jeu, 2 plateformes, 1 genre, 2 sociétés');
        self::assertSame(1, $this->flushCount);

        self::assertStringStartsWith('search "The \"Witcher\" 3";', $this->queries[0]);
        self::assertStringContainsString('where game_type = 0 & version_parent = null;', $this->queries[0]);
    }

    public function testJeuExistantMisAJourSansDoublon(): void
    {
        $existing = (new Game())
            ->setIgdbId(self::BASE_ID)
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
        self::assertSame(['PC', 'PlayStation 4'], self::platformNames($existing));
        self::assertNotContains($existing, $this->persisted);
        self::assertSame([], self::persistedGames($this->persisted), 'aucun nouveau jeu');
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

    public function testUnPortageAjouteSaPlateformeAuJeuDeBase(): void
    {
        $importer = $this->importer([
            self::witcher3(),
            self::version(10, 'The Witcher 3: Wild Hunt (Switch)', GameImporter::PORT_TYPE_ID, parentGame: self::BASE_ID, platforms: [[130, 'Nintendo Switch']]),
        ]);

        $result = $importer->importByName('The Witcher 3');

        self::assertNotNull($result);
        $game = $result->game;
        self::assertSame(['PC', 'PlayStation 4', 'Nintendo Switch'], self::platformNames($game));
        self::assertSame(1, $result->mergedVersionCount);
        self::assertSame(['Nintendo Switch'], $result->addedPlatformNames);
        self::assertSame([$game], self::persistedGames($this->persisted), 'aucun Game pour le portage');
    }

    public function testUneEditionSansNouvellePlateformeNeChangeRien(): void
    {
        $importer = $this->importer([
            self::witcher3(),
            self::version(20, 'The Witcher 3: Game of the Year Edition', GameImporter::MAIN_GAME_TYPE_ID, versionParent: self::BASE_ID, platforms: [[6, 'PC'], [48, 'PlayStation 4']]),
        ]);

        $result = $importer->importByName('The Witcher 3');

        self::assertNotNull($result);
        self::assertSame(['PC', 'PlayStation 4'], self::platformNames($result->game));
        self::assertSame(1, $result->mergedVersionCount);
        self::assertSame([], $result->addedPlatformNames);
        self::assertCount(1 + 2 + 1 + 2, $this->persisted, 'aucune plateforme ni aucun Game en plus');
    }

    public function testUneChaineEditionPortageJeuDeBaseEstSuivie(): void
    {
        $importer = $this->importer([
            self::witcher3(),
            self::version(10, 'The Witcher 3 (Switch)', GameImporter::PORT_TYPE_ID, parentGame: self::BASE_ID, platforms: [[130, 'Nintendo Switch']]),
            self::version(11, 'The Witcher 3: Complete Edition (Switch 2)', GameImporter::MAIN_GAME_TYPE_ID, versionParent: 10, platforms: [[508, 'Nintendo Switch 2']]),
        ]);

        $result = $importer->importByName('The Witcher 3');

        self::assertNotNull($result);
        $game = $result->game;
        self::assertSame(['PC', 'PlayStation 4', 'Nintendo Switch', 'Nintendo Switch 2'], self::platformNames($game));
        self::assertSame(2, $result->mergedVersionCount);
        self::assertSame(['Nintendo Switch', 'Nintendo Switch 2'], $result->addedPlatformNames);
        self::assertSame([$game], self::persistedGames($this->persisted));
    }

    public function testLesJeuxQuiNeSontPasDesVersionsSontIgnores(): void
    {
        $importer = $this->importer([
            self::witcher3(),
            self::version(30, 'The Witcher 3 + Dark Souls III', 3, parentGame: self::BASE_ID, platforms: [[49, 'Xbox One']]),
            self::version(31, 'Blood and Wine', GameImporter::EXPANSION_TYPE_ID, parentGame: self::BASE_ID, platforms: [[169, 'Xbox Series X|S']]),
            self::version(32, 'Mod HD', GameImporter::MOD_TYPE_ID, versionParent: self::BASE_ID, platforms: [[3, 'Linux']]),
        ]);

        $result = $importer->importByName('The Witcher 3');

        self::assertNotNull($result);
        self::assertSame(['PC', 'PlayStation 4'], self::platformNames($result->game));
        self::assertSame(0, $result->mergedVersionCount);
    }

    public function testUnCycleNeBloquePas(): void
    {
        // Données incohérentes : 40 et 41 sont l'édition l'un de l'autre, et le jeu de base pointe vers 41.
        $importer = $this->importer([
            [...self::witcher3(), 'parent_game' => 41],
            self::version(40, 'Portage A', GameImporter::PORT_TYPE_ID, parentGame: self::BASE_ID, versionParent: 41, platforms: [[130, 'Nintendo Switch']]),
            self::version(41, 'Édition B', GameImporter::MAIN_GAME_TYPE_ID, versionParent: 40, platforms: [[167, 'PlayStation 5']]),
        ]);

        $game = $importer->importByName('The Witcher 3')?->game;

        self::assertNotNull($game);
        self::assertSame(['PC', 'PlayStation 4', 'Nintendo Switch', 'PlayStation 5'], self::platformNames($game));
        self::assertCount(1 + 3, $this->queries, 'recherche, puis un tour par niveau : 1942, 40, 41');
    }

    public function testReimportAvecVersionsSansDoublon(): void
    {
        $existing = (new Game())->setIgdbId(self::BASE_ID)->setTitle('The Witcher 3')->setSlug('the-witcher-3')->setType(GameType::MainGame);
        $importer = $this->importer([
            self::witcher3(),
            self::version(10, 'Portage Switch', GameImporter::PORT_TYPE_ID, parentGame: self::BASE_ID, platforms: [[130, 'Nintendo Switch'], [6, 'PC']]),
            self::version(20, 'GOTY', GameImporter::MAIN_GAME_TYPE_ID, versionParent: self::BASE_ID, platforms: [[130, 'Nintendo Switch']]),
        ], $existing);

        $importer->importByName('The Witcher 3');
        $importer->importByName('The Witcher 3');

        self::assertSame(['PC', 'PlayStation 4', 'Nintendo Switch'], self::platformNames($existing));
        self::assertSame([], self::persistedGames($this->persisted));
    }

    /**
     * Importeur branché sur un faux IGDB : la recherche renvoie le premier jeu, les requêtes de versions renvoient les
     * jeux dont version_parent ou parent_game figure dans la liste demandée.
     *
     * @param list<array<string, mixed>> $igdbGames
     */
    private function importer(array $igdbGames, ?Game $existingGame = null): GameImporter
    {
        $fakeIgdb = function (string $method, string $url, array $options) use ($igdbGames): JsonMockResponse {
            if (str_starts_with($url, 'https://id.twitch.tv/')) {
                return new JsonMockResponse(['access_token' => 'jeton-test']);
            }

            $query = $options['body'];
            self::assertIsString($query);
            $this->queries[] = $query;

            if (str_starts_with($query, 'search ')) {
                return new JsonMockResponse(\array_slice($igdbGames, 0, 1));
            }

            self::assertSame(1, preg_match('/where version_parent = \(([\d,]+)\) \| parent_game = \(\1\);/', $query, $matches));
            $ids = array_map(\intval(...), explode(',', $matches[1]));

            return new JsonMockResponse(array_values(array_filter(
                $igdbGames,
                static fn (array $g) => \in_array($g['version_parent'] ?? null, $ids, true)
                    || \in_array($g['parent_game'] ?? null, $ids, true),
            )));
        };
        $igdbClient = new IgdbClient(new MockHttpClient($fakeIgdb), 'id-test', 'secret-test');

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

    /** @return list<string|null> */
    private static function platformNames(Game $game): array
    {
        return $game->getPlatforms()->map(static fn (Platform $p) => $p->getName())->getValues();
    }

    /**
     * @param list<object> $entities
     *
     * @return list<Game>
     */
    private static function persistedGames(array $entities): array
    {
        return array_values(array_filter($entities, static fn (object $e) => $e instanceof Game));
    }

    /**
     * Réponse simulée de /games pour le jeu de base, au format d'IGDB.
     *
     * @return array<string, mixed>
     */
    private static function witcher3(): array
    {
        return [
            'id' => self::BASE_ID,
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

    /**
     * Jeu lié au jeu de base, au format de la requête de versions.
     *
     * @param list<array{int, string}> $platforms
     *
     * @return array<string, mixed>
     */
    private static function version(int $id, string $name, int $gameType, ?int $parentGame = null, ?int $versionParent = null, array $platforms = []): array
    {
        return array_filter([
            'id' => $id,
            'name' => $name,
            'game_type' => $gameType,
            'parent_game' => $parentGame,
            'version_parent' => $versionParent,
            'platforms' => array_map(static fn (array $p) => ['id' => $p[0], 'name' => $p[1]], $platforms),
        ], static fn ($value) => null !== $value);
    }
}
