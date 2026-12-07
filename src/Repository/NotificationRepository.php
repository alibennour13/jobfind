<?php

namespace App\Repository;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Notification> */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    public function countNonLues(User $user): int
    {
        return $this->count(['destinataire' => $user, 'isLue' => false]);
    }

    /** @return list<Notification> */
    public function findRecentes(User $user, int $limit = 30): array
    {
        return $this->findBy(['destinataire' => $user], ['createdAt' => 'DESC'], $limit);
    }

    public function marquerToutesLues(User $user): int
    {
        return $this->createQueryBuilder('n')
            ->update()
            ->set('n.isLue', 'true')
            ->where('n.destinataire = :u')
            ->andWhere('n.isLue = false')
            ->setParameter('u', $user)
            ->getQuery()
            ->execute();
    }
}
