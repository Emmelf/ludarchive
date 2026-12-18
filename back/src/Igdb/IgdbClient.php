<?php

namespace App\Igdb;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client de l'API IGDB : authentification Twitch et requêtes Apicalypse.
 */
final class IgdbClient
{
    private const string TOKEN_URL = 'https://id.twitch.tv/oauth2/token';
    private const string API_URL = 'https://api.igdb.com/v4/';

    /** Jeton Twitch gardé en mémoire pour la durée du processus. */
    private ?string $accessToken = null;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire(env: 'IGDB_CLIENT_ID')]
        private readonly string $clientId,
        #[Autowire(env: 'IGDB_CLIENT_SECRET')]
        #[\SensitiveParameter]
        private readonly string $clientSecret,
    ) {
    }

    /**
     * Envoie une requête Apicalypse sur un point d'accès IGDB (games, platforms…).
     *
     * @return list<array<string, mixed>>
     */
    public function query(string $endpoint, string $query): array
    {
        $response = $this->httpClient->request('POST', self::API_URL.$endpoint, [
            'headers' => [
                'Client-ID' => $this->clientId,
                'Authorization' => 'Bearer '.$this->getAccessToken(),
                'Accept' => 'application/json',
            ],
            'body' => $query,
        ]);

        /** @var list<array<string, mixed>> $results */
        $results = $response->toArray();

        return $results;
    }

    /**
     * Obtient un jeton par le flux OAuth « client credentials », une seule fois par processus.
     */
    private function getAccessToken(): string
    {
        if (null === $this->accessToken) {
            $response = $this->httpClient->request('POST', self::TOKEN_URL, [
                'body' => [
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'grant_type' => 'client_credentials',
                ],
            ]);

            $token = $response->toArray()['access_token'] ?? null;
            if (!\is_string($token)) {
                throw new \RuntimeException('Réponse de Twitch sans jeton d\'accès.');
            }

            $this->accessToken = $token;
        }

        return $this->accessToken;
    }
}
