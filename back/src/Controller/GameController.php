<?php

namespace App\Controller;

use App\Dto\GameDetails;
use App\Repository\GameRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GameController extends AbstractController
{
    #[Route('/api/games/{slug}', name: 'api_game_show', methods: ['GET'])]
    public function show(string $slug, GameRepository $games): JsonResponse
    {
        $game = $games->findOneBySlugWithDetails($slug);

        if (null === $game) {
            return $this->json(['error' => 'Jeu introuvable.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(GameDetails::fromEntity($game));
    }
}
