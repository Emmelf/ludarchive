<?php

namespace App\Repository;

use App\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Game>
 */
class GameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    /**
     * Charge un jeu et toutes les relations affichées sur sa fiche en une seule requête,
     * pour éviter une requête par relation (problème N+1).
     */
    public function findOneBySlugWithDetails(string $slug): ?Game
    {
        return $this->createQueryBuilder('g')
            ->addSelect('developer', 'publisher', 'platform', 'genre', 'baseGame', 'expansion')
            ->leftJoin('g.developers', 'developer')
            ->leftJoin('g.publishers', 'publisher')
            ->leftJoin('g.platforms', 'platform')
            ->leftJoin('g.genres', 'genre')
            ->leftJoin('g.baseGame', 'baseGame')
            ->leftJoin('g.expansions', 'expansion')
            ->andWhere('g.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
