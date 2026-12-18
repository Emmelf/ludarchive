<?php

namespace App\Tests\Igdb;

use App\Igdb\IgdbClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class IgdbClientTest extends TestCase
{
    public function testQueryEnvoieUneRequeteAuthentifiee(): void
    {
        $tokenResponse = new JsonMockResponse(['access_token' => 'jeton-test', 'expires_in' => 5000000, 'token_type' => 'bearer']);
        $gamesResponse = new JsonMockResponse([['id' => 1942, 'name' => 'The Witcher 3: Wild Hunt']]);
        $client = new IgdbClient(new MockHttpClient([$tokenResponse, $gamesResponse]), 'id-test', 'secret-test');

        $results = $client->query('games', 'fields name; search "Witcher";');

        self::assertSame([['id' => 1942, 'name' => 'The Witcher 3: Wild Hunt']], $results);

        self::assertSame('POST', $tokenResponse->getRequestMethod());
        self::assertSame('https://id.twitch.tv/oauth2/token', $tokenResponse->getRequestUrl());
        self::assertSame(
            'client_id=id-test&client_secret=secret-test&grant_type=client_credentials',
            $tokenResponse->getRequestOptions()['body'],
        );

        self::assertSame('POST', $gamesResponse->getRequestMethod());
        self::assertSame('https://api.igdb.com/v4/games', $gamesResponse->getRequestUrl());
        self::assertSame('fields name; search "Witcher";', $gamesResponse->getRequestOptions()['body']);
        $headers = $gamesResponse->getRequestOptions()['headers'];
        self::assertContains('Client-ID: id-test', $headers);
        self::assertContains('Authorization: Bearer jeton-test', $headers);
    }

    public function testLeJetonEstDemandeUneSeuleFois(): void
    {
        $httpClient = new MockHttpClient([
            new JsonMockResponse(['access_token' => 'jeton-test']),
            new JsonMockResponse([]),
            new JsonMockResponse([]),
        ]);
        $client = new IgdbClient($httpClient, 'id-test', 'secret-test');

        $client->query('games', 'fields name;');
        $client->query('platforms', 'fields name;');

        self::assertSame(3, $httpClient->getRequestsCount());
    }

    public function testReponseTwitchSansJetonLeveUneException(): void
    {
        $client = new IgdbClient(new MockHttpClient([new JsonMockResponse(['message' => 'invalid client'])]), 'id-test', 'secret-test');

        $this->expectException(\RuntimeException::class);

        $client->query('games', 'fields name;');
    }
}
