<?php

namespace App\Tests\Dto;

use App\Dto\GameDetails;
use App\Dto\RelatedGame;
use App\Entity\Company;
use App\Entity\Game;
use App\Entity\Genre;
use App\Entity\Platform;
use App\Enum\GameType;
use PHPUnit\Framework\TestCase;

final class GameDetailsTest extends TestCase
{
    public function testConstruitLUrlDeLaJaquette(): void
    {
        self::assertSame(
            'https://images.igdb.com/igdb/image/upload/t_cover_big/co1wyy.jpg',
            GameDetails::coverUrl('co1wyy'),
        );
    }

    public function testRenvoieNullSansJaquette(): void
    {
        self::assertNull(GameDetails::coverUrl(null));
        self::assertNull(GameDetails::coverUrl(''));
    }

    public function testRenvoieNullPourLesChampsAbsents(): void
    {
        $details = GameDetails::fromEntity($this->game('jeu', 'Jeu'));

        self::assertNull($details->releaseDate);
        self::assertNull($details->summary);
        self::assertNull($details->coverUrl);
        self::assertSame([], $details->developers);
        self::assertSame([], $details->relatedGames);
    }

    public function testFormateLaDateEtReprendLesChamps(): void
    {
        $game = $this->game('jeu', 'Jeu')
            ->setReleaseDate(new \DateTimeImmutable('2015-05-19'))
            ->setSummary('Résumé')
            ->setCoverImageId('co1wyy');

        $details = GameDetails::fromEntity($game);

        self::assertSame('jeu', $details->slug);
        self::assertSame('Jeu', $details->title);
        self::assertSame('main_game', $details->type);
        self::assertSame('2015-05-19', $details->releaseDate);
        self::assertSame('Résumé', $details->summary);
        self::assertSame('https://images.igdb.com/igdb/image/upload/t_cover_big/co1wyy.jpg', $details->coverUrl);
    }

    public function testTrieLesNomsParOrdreAlphabetique(): void
    {
        $game = $this->game('jeu', 'Jeu')
            ->addDeveloper((new Company())->setName('CD Projekt Red'))
            ->addDeveloper((new Company())->setName('Abstraction Games'))
            ->addPublisher((new Company())->setName('Warner Bros.'))
            ->addPublisher((new Company())->setName('bandai Namco'))
            ->addPlatform((new Platform())->setName('Xbox One'))
            ->addPlatform((new Platform())->setName('PC (Microsoft Windows)'))
            ->addPlatform((new Platform())->setName('Nintendo Switch'))
            ->addGenre((new Genre())->setName('Role-playing (RPG)'))
            ->addGenre((new Genre())->setName('Adventure'));

        $details = GameDetails::fromEntity($game);

        self::assertSame(['Abstraction Games', 'CD Projekt Red'], $details->developers);
        self::assertSame(['bandai Namco', 'Warner Bros.'], $details->publishers);
        self::assertSame(['Nintendo Switch', 'PC (Microsoft Windows)', 'Xbox One'], $details->platforms);
        self::assertSame(['Adventure', 'Role-playing (RPG)'], $details->genres);
    }

    public function testListeLesExtensionsSansDoublonNiLeJeuLuiMeme(): void
    {
        $game = $this->game('jeu', 'Jeu');
        $late = $this->game('extension-b', 'Extension B', GameType::Expansion)
            ->setReleaseDate(new \DateTimeImmutable('2016-05-31'));
        $early = $this->game('extension-a', 'Extension A', GameType::Expansion)
            ->setReleaseDate(new \DateTimeImmutable('2015-10-13'));
        $undated = $this->game('extension-c', 'Extension C', GameType::Expansion);
        $game->addExpansion($late)->addExpansion($undated)->addExpansion($early);
        // Doublon (même slug) et le jeu lui-même, qui ne doivent pas apparaître
        $game->getExpansions()->add($this->game('extension-a', 'Extension A', GameType::Expansion));
        $game->getExpansions()->add($game);

        $related = GameDetails::fromEntity($game)->relatedGames;

        self::assertSame(['extension-a', 'extension-b', 'extension-c'], array_map(static fn (RelatedGame $r): string => $r->slug, $related));
        self::assertSame([RelatedGame::RELATION_EXPANSION], array_values(array_unique(array_map(static fn (RelatedGame $r): string => $r->relation, $related))));
    }

    public function testListeLeJeuDeBaseDUneExtension(): void
    {
        $base = $this->game('jeu', 'Jeu')->setCoverImageId('co1wyy');
        $expansion = $this->game('extension', 'Extension', GameType::Expansion);
        $base->addExpansion($expansion);

        $related = GameDetails::fromEntity($expansion)->relatedGames;

        self::assertEquals([
            new RelatedGame('jeu', 'Jeu', 'main_game', null, 'https://images.igdb.com/igdb/image/upload/t_cover_big/co1wyy.jpg', 'jeu_de_base'),
        ], $related);
    }

    private function game(string $slug, string $title, GameType $type = GameType::MainGame): Game
    {
        return (new Game())->setSlug($slug)->setTitle($title)->setType($type);
    }
}
