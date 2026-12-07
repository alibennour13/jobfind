<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/** @extends ServiceEntityRepository<User> */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /** Ré-hache automatiquement le mot de passe quand l'algorithme évolue. */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(\sprintf('Instances of "%s" are not supported.', $user::class));
        }
        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->flush();
    }

    /**
     * Liste filtrée pour le back-office.
     *
     * @param class-string<User>|null $type
     */
    public function createAdminQueryBuilder(?string $type = null, ?string $q = null)
    {
        $qb = $this->createQueryBuilder('u')->orderBy('u.createdAt', 'DESC');
        if (null !== $type) {
            $qb->andWhere('u INSTANCE OF :type')->setParameter('type', $this->getEntityManager()->getClassMetadata($type));
        }
        if (null !== $q && '' !== $q) {
            $qb->andWhere('LOWER(u.email) LIKE :q OR LOWER(u.nom) LIKE :q OR LOWER(u.prenom) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($q).'%');
        }

        return $qb;
    }

    /** @param class-string<User> $type */
    public function countByType(string $type): int
    {
        return (int) $this->getEntityManager()
            ->createQuery(\sprintf('SELECT COUNT(u.id) FROM %s u', $type))
            ->getSingleScalarResult();
    }
}
