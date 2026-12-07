<?php

namespace App\Repository;

use App\Entity\Signalement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Signalement> */
class SignalementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Signalement::class);
    }

    /** @return list<Signalement> */
    public function findOuverts(): array
    {
        return $this->createQueryBuilder('s')
            ->addSelect('o', 'a')
            ->join('s.offre', 'o')
            ->join('s.auteur', 'a')
            ->where('s.statut = :ouvert')
            ->setParameter('ouvert', Signalement::STATUT_OUVERT)
            ->orderBy('s.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countOuverts(): int
    {
        return $this->count(['statut' => Signalement::STATUT_OUVERT]);
    }
}
