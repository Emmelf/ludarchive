<?php

namespace App\Tests\Controller;

use App\Entity\Company;
use App\Entity\Game;
use App\Entity\Genre;
use App\Entity\Platform;
use App\Enum\GameType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests sur la base PostgreSQL de test : chaque test s'exécute dans une transaction annulée à la fin,
 * la base reste donc vide d'un test à l'autre.
 */
final class GameControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private int $nextIgdbId = 1;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // Garde le même noyau, donc la même connexion et la même transaction, pendant la requête
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }
        parent::tearDown();
    }

    public function testRenvoieLaFicheDuJeu(): void
    {
        $game = $this->game('the-witcher-3-wild-hunt', 'The Witcher 3: Wild Hunt')
            ->setReleaseDate(new \DateTimeImmutable('2015-05-19'))
            ->setSummary('RPG en monde ouvert.')
            ->setCoverImageId('co1wyy')
            ->addDeveloper($this->company('CD Projekt Red'))
            ->addPublisher($this->company('Warner Bros.'))
            ->addPublisher($this->company('CD Projekt'))
            ->addPlatform($this->platform('Xbox One'))
            ->addPlatform($this->platform('PC (Microsoft Windows)'))
            ->addGenre($this->genre('Role-playing (RPG)'))
            ->addGenre($this->genre('Adventure'));
        $this->save($game);

        $data = $this->getJson('/api/games/the-witcher-3-wild-hunt', 200);

        self::assertSame([
            'slug' => 'the-witcher-3-wild-hunt',
            'title' => 'The Witcher 3: Wild Hunt',
            'type' => 'main_game',
            'releaseDate' => '2015-05-19',
            'summary' => 'RPG en monde ouvert.',
            'coverUrl' => 'https://images.igdb.com/igdb/image/upload/t_cover_big/co1wyy.jpg',
            'developers' => ['CD Projekt Red'],
            'publishers' => ['CD Projekt', 'Warner Bros.'],
            'platforms' => ['PC (Microsoft Windows)', 'Xbox One'],
            'genres' => ['Adventure', 'Role-playing (RPG)'],
            'relatedGames' => [],
        ], $data);
    }

    public function testRenvoieUne404EnJsonSiLeJeuNExistePas(): void
    {
        $data = $this->getJson('/api/games/inconnu', 404);

        self::assertSame(['error' => 'Jeu introuvable.'], $data);
    }

    public function testRefuseUneAutreMethodeQueGet(): void
    {
        $this->client->request('POST', '/api/games/inconnu');

        self::assertResponseStatusCodeSame(405);
    }

    public function testRenvoieNullPourUnJeuSansDateNiJaquetteNiDescription(): void
    {
        $this->save($this->game('jeu-minimal', 'Jeu minimal'));

        $data = $this->getJson('/api/games/jeu-minimal', 200);

        self::assertNull($data['releaseDate']);
        self::assertNull($data['summary']);
        self::assertNull($data['coverUrl']);
        self::assertSame([], $data['developers']);
        self::assertSame([], $data['relatedGames']);
    }

    public function testListeLeJeuDeBaseEtLesExtensions(): void
    {
        $base = $this->game('the-witcher-3-wild-hunt', 'The Witcher 3: Wild Hunt')->setCoverImageId('co1wyy');
        $bloodAndWine = $this->game('blood-and-wine', 'Blood and Wine', GameType::Expansion)
            ->setReleaseDate(new \DateTimeImmutable('2016-05-31'));
        $heartsOfStone = $this->game('hearts-of-stone', 'Hearts of Stone', GameType::Expansion)
            ->setReleaseDate(new \DateTimeImmutable('2015-10-13'))
            ->setCoverImageId('co2abc');
        $base->addExpansion($bloodAndWine)->addExpansion($heartsOfStone);
        $this->save($base, $bloodAndWine, $heartsOfStone);

        $baseData = $this->getJson('/api/games/the-witcher-3-wild-hunt', 200);

        self::assertSame([
            [
                'slug' => 'hearts-of-stone',
                'title' => 'Hearts of Stone',
                'type' => 'expansion',
                'releaseDate' => '2015-10-13',
                'coverUrl' => 'https://images.igdb.com/igdb/image/upload/t_cover_big/co2abc.jpg',
                'relation' => 'extension',
            ],
            [
                'slug' => 'blood-and-wine',
                'title' => 'Blood and Wine',
                'type' => 'expansion',
                'releaseDate' => '2016-05-31',
                'coverUrl' => null,
                'relation' => 'extension',
            ],
        ], $baseData['relatedGames']);

        $expansionData = $this->getJson('/api/games/blood-and-wine', 200);

        self::assertSame([
            [
                'slug' => 'the-witcher-3-wild-hunt',
                'title' => 'The Witcher 3: Wild Hunt',
                'type' => 'main_game',
                'releaseDate' => null,
                'coverUrl' => 'https://images.igdb.com/igdb/image/upload/t_cover_big/co1wyy.jpg',
                'relation' => 'jeu_de_base',
            ],
        ], $expansionData['relatedGames']);
    }

    public function testNExposePasLesDonneesInternes(): void
    {
        $this->save($this->game('jeu', 'Jeu')->setRawData(['secret' => 'interne']));

        $data = $this->getJson('/api/games/jeu', 200);

        self::assertArrayNotHasKey('rawData', $data);
        self::assertArrayNotHasKey('igdbId', $data);
        self::assertArrayNotHasKey('id', $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function getJson(string $url, int $expectedStatus): array
    {
        $this->client->request('GET', $url);

        self::assertResponseStatusCodeSame($expectedStatus);
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        /* @var array<string, mixed> $data */
        return $data;
    }

    private function save(object ...$entities): void
    {
        foreach ($entities as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        // Vide la mémoire de Doctrine : la requête relit tout depuis la base, comme en production
        $this->em->clear();
    }

    private function game(string $slug, string $title, GameType $type = GameType::MainGame): Game
    {
        return (new Game())
            ->setIgdbId($this->nextIgdbId++)
            ->setSlug($slug)
            ->setTitle($title)
            ->setType($type);
    }

    private function company(string $name): Company
    {
        $company = (new Company())->setIgdbId($this->nextIgdbId++)->setName($name);
        $this->em->persist($company);

        return $company;
    }

    private function platform(string $name): Platform
    {
        $platform = (new Platform())->setIgdbId($this->nextIgdbId++)->setName($name);
        $this->em->persist($platform);

        return $platform;
    }

    private function genre(string $name): Genre
    {
        $genre = (new Genre())->setIgdbId($this->nextIgdbId++)->setName($name);
        $this->em->persist($genre);

        return $genre;
    }
}
