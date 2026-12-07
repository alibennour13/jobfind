<?php

namespace App\Repository;

use App\Entity\Entreprise;
use App\Enum\StatutOffre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Entreprise> */
class EntrepriseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Entreprise::class);
    }

    /**
     * Entreprises qui recrutent, avec leur nombre d'offres ouvertes.
     *
     * @return list<array{entreprise: Entreprise, nbOffres: int}>
     */
    public function findQuiRecrutent(int $limit = 6): array
    {
        $rows = $this->createQueryBuilder('e')
            ->select('e AS entreprise, COUNT(o.id) AS nbOffres')
            ->join('e.offres', 'o')
            ->where('o.statut = :publiee')
            ->andWhere('o.dateExpiration >= :today')
            ->setParameter('publiee', StatutOffre::PUBLIEE)
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->groupBy('e.id')
            ->orderBy('nbOffres', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return array_map(fn (array $r) => ['entreprise' => $r['entreprise'], 'nbOffres' => (int) $r['nbOffres']], $rows);
    }
}
