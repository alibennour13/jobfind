<?php

namespace App\Repository;

use App\Entity\Alerte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Alerte> */
class AlerteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Alerte::class);
    }

    /** @return list<Alerte> */
    public function findActives(): array
    {
        return $this->createQueryBuilder('a')
            ->addSelect('c')
            ->join('a.candidat', 'c')
            ->where('a.isActive = true')
            ->andWhere('c.isActive = true')
            ->getQuery()
            ->getResult();
    }
}
