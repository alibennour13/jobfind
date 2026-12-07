<?php

namespace App\Repository;

use App\Entity\Candidat;
use App\Entity\Candidature;
use App\Entity\Entreprise;
use App\Entity\Offre;
use App\Enum\StatutCandidature;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Candidature> */
class CandidatureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Candidature::class);
    }

    public function createEntrepriseQueryBuilder(Entreprise $entreprise, ?Offre $offre = null, ?StatutCandidature $statut = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('ca')
            ->addSelect('o', 'cand')
            ->join('ca.offre', 'o')
            ->join('ca.candidat', 'cand')
            ->where('o.entreprise = :entreprise')
            ->setParameter('entreprise', $entreprise)
            ->orderBy('ca.datePostulation', 'DESC');
        if (null !== $offre) {
            $qb->andWhere('ca.offre = :offre')->setParameter('offre', $offre);
        }
        if (null !== $statut) {
            $qb->andWhere('ca.statut = :statut')->setParameter('statut', $statut);
        }

        return $qb;
    }

    /** @return list<Candidature> */
    public function findPourCandidat(Candidat $candidat, ?StatutCandidature $statut = null): array
    {
        $qb = $this->createQueryBuilder('ca')
            ->addSelect('o', 'e')
            ->join('ca.offre', 'o')
            ->join('o.entreprise', 'e')
            ->where('ca.candidat = :candidat')
            ->setParameter('candidat', $candidat)
            ->orderBy('ca.datePostulation', 'DESC');
        if (null !== $statut) {
            $qb->andWhere('ca.statut = :statut')->setParameter('statut', $statut);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return array<string, int> nombre de candidatures par statut */
    public function countParStatut(?Entreprise $entreprise = null, ?Candidat $candidat = null): array
    {
        $qb = $this->createQueryBuilder('ca')
            ->select('ca.statut AS statut, COUNT(ca.id) AS total')
            ->groupBy('ca.statut');
        if (null !== $entreprise) {
            $qb->join('ca.offre', 'o')->andWhere('o.entreprise = :e')->setParameter('e', $entreprise);
        }
        if (null !== $candidat) {
            $qb->andWhere('ca.candidat = :c')->setParameter('c', $candidat);
        }
        $result = array_fill_keys(array_map(fn (StatutCandidature $s) => $s->value, StatutCandidature::cases()), 0);
        foreach ($qb->getQuery()->getArrayResult() as $row) {
            $key = $row['statut'] instanceof StatutCandidature ? $row['statut']->value : (string) $row['statut'];
            $result[$key] = (int) $row['total'];
        }

        return $result;
    }

    /** @return list<array{jour: string, total: int}> candidatures reçues par jour sur N jours */
    public function countParJour(int $jours = 30): array
    {
        $depuis = new \DateTimeImmutable(\sprintf('-%d days', $jours - 1));
        $rows = $this->createQueryBuilder('ca')
            ->select('ca.datePostulation AS d')
            ->where('ca.datePostulation >= :depuis')
            ->setParameter('depuis', $depuis->setTime(0, 0))
            ->getQuery()
            ->getArrayResult();

        $serie = [];
        for ($i = 0; $i < $jours; ++$i) {
            $serie[$depuis->modify("+$i days")->format('Y-m-d')] = 0;
        }
        foreach ($rows as $row) {
            $jour = $row['d']->format('Y-m-d');
            if (isset($serie[$jour])) {
                ++$serie[$jour];
            }
        }

        return array_map(fn ($j, $t) => ['jour' => $j, 'total' => $t], array_keys($serie), $serie);
    }
}
