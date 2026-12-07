<?php

namespace App\Repository;

use App\Entity\Categorie;
use App\Enum\StatutOffre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Categorie> */
class CategorieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Categorie::class);
    }

    /** @return list<array{categorie: Categorie, nbOffres: int}> */
    public function findAvecNbOffres(): array
    {
        $rows = $this->createQueryBuilder('c')
            ->select('c AS categorie, COUNT(o.id) AS nbOffres')
            ->leftJoin('c.offres', 'o', 'WITH', 'o.statut = :publiee AND o.dateExpiration >= :today')
            ->setParameter('publiee', StatutOffre::PUBLIEE)
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->groupBy('c.id')
            ->orderBy('c.nom', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(fn (array $r) => ['categorie' => $r['categorie'], 'nbOffres' => (int) $r['nbOffres']], $rows);
    }
}
