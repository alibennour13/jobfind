<?php

namespace App\Repository;

use App\Dto\OffreSearch;
use App\Entity\Candidat;
use App\Entity\Candidature;
use App\Entity\Entreprise;
use App\Entity\Offre;
use App\Enum\StatutOffre;
use App\Pagination\Paginator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Offre> */
class OffreRepository extends ServiceEntityRepository
{
    public const PAR_PAGE = 10;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Offre::class);
    }

    /** Offres visibles du public : publiées et non expirées. */
    public function createOuvertesQueryBuilder(string $alias = 'o'): QueryBuilder
    {
        return $this->createQueryBuilder($alias)
            ->addSelect('e', 'c')
            ->join($alias.'.entreprise', 'e')
            ->join($alias.'.categorie', 'c')
            ->where($alias.'.statut = :publiee')
            ->andWhere($alias.'.dateExpiration >= :today')
            ->setParameter('publiee', StatutOffre::PUBLIEE)
            ->setParameter('today', new \DateTimeImmutable('today'));
    }

    /** @return Paginator<Offre> */
    public function search(OffreSearch $s, int $page = 1, int $parPage = self::PAR_PAGE): Paginator
    {
        $qb = $this->createOuvertesQueryBuilder();

        if ($s->q) {
            $qb->andWhere('LOWER(o.titre) LIKE :q OR LOWER(o.description) LIKE :q OR LOWER(e.nom) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower(trim($s->q)).'%');
        }
        if ($s->ville) {
            $qb->andWhere('LOWER(o.ville) LIKE :ville')->setParameter('ville', mb_strtolower(trim($s->ville)).'%');
        }
        if ($s->categorie) {
            $qb->andWhere('o.categorie = :categorie')->setParameter('categorie', $s->categorie);
        }
        if ($s->typeContrat) {
            $qb->andWhere('o.typeContrat = :contrat')->setParameter('contrat', $s->typeContrat);
        }
        if (null !== $s->salaireMin) {
            $qb->andWhere('COALESCE(o.salaireMax, o.salaireMin) >= :salaire')->setParameter('salaire', $s->salaireMin);
        }
        if (null !== $s->experienceMax) {
            $qb->andWhere('o.experienceRequise <= :exp')->setParameter('exp', $s->experienceMax);
        }
        if ($s->teletravail) {
            $qb->andWhere('o.teletravail = true');
        }

        match ($s->tri) {
            'salaire' => $qb->orderBy('o.salaireMax', 'DESC')->addOrderBy('o.datePublication', 'DESC'),
            'expiration' => $qb->orderBy('o.dateExpiration', 'ASC'),
            default => $qb->orderBy('o.datePublication', 'DESC'),
        };

        return (new Paginator($qb, $page, $parPage))->paginate();
    }

    /**
     * Offres ouvertes qui partagent le plus de compétences avec le candidat,
     * hors offres auxquelles il a déjà postulé.
     *
     * @return list<Offre>
     */
    public function findRecommandees(Candidat $candidat, int $limit = 4): array
    {
        $qb = $this->createOuvertesQueryBuilder()
            ->andWhere(\sprintf('o.id NOT IN (SELECT IDENTITY(ca.offre) FROM %s ca WHERE ca.candidat = :candidat)', Candidature::class))
            ->setParameter('candidat', $candidat)
            ->setMaxResults($limit);

        if ($candidat->getCompetences()->isEmpty()) {
            return $qb->orderBy('o.datePublication', 'DESC')->getQuery()->getResult();
        }

        return $qb
            ->join('o.competences', 'comp')
            ->andWhere('comp IN (:competences)')
            ->setParameter('competences', $candidat->getCompetences()->toArray())
            ->addSelect('COUNT(comp.id) AS HIDDEN score')
            ->groupBy('o.id, e.id, c.id')
            ->orderBy('score', 'DESC')
            ->addOrderBy('o.datePublication', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Offre> */
    public function findDernieres(int $limit = 6): array
    {
        return $this->createOuvertesQueryBuilder()
            ->orderBy('o.datePublication', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Offre> */
    public function findSimilaires(Offre $offre, int $limit = 3): array
    {
        return $this->createOuvertesQueryBuilder()
            ->andWhere('o.categorie = :categorie')
            ->andWhere('o != :offre')
            ->setParameter('categorie', $offre->getCategorie())
            ->setParameter('offre', $offre)
            ->orderBy('o.datePublication', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Offre> offres ouvertes publiées après la date donnée (alertes e-mail) */
    public function findPublieesDepuis(?\DateTimeImmutable $depuis): array
    {
        $qb = $this->createOuvertesQueryBuilder()->orderBy('o.datePublication', 'DESC');
        if (null !== $depuis) {
            $qb->andWhere('o.datePublication > :depuis')->setParameter('depuis', $depuis);
        }

        return $qb->getQuery()->getResult();
    }

    public function createEntrepriseQueryBuilder(Entreprise $entreprise, ?StatutOffre $statut = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('o')
            ->addSelect('c')
            ->join('o.categorie', 'c')
            ->where('o.entreprise = :entreprise')
            ->setParameter('entreprise', $entreprise)
            ->orderBy('o.createdAt', 'DESC');
        if (null !== $statut) {
            $qb->andWhere('o.statut = :statut')->setParameter('statut', $statut);
        }

        return $qb;
    }

    /** @return array<string, int> nombre d'offres par statut (clé = valeur de l'enum) */
    public function countParStatut(?Entreprise $entreprise = null): array
    {
        $qb = $this->createQueryBuilder('o')->select('o.statut AS statut, COUNT(o.id) AS total')->groupBy('o.statut');
        if (null !== $entreprise) {
            $qb->where('o.entreprise = :e')->setParameter('e', $entreprise);
        }
        $result = array_fill_keys(array_map(fn (StatutOffre $s) => $s->value, StatutOffre::cases()), 0);
        foreach ($qb->getQuery()->getArrayResult() as $row) {
            $key = $row['statut'] instanceof StatutOffre ? $row['statut']->value : (string) $row['statut'];
            $result[$key] = (int) $row['total'];
        }

        return $result;
    }

    /** @return list<array{label: string, total: int}> offres ouvertes par catégorie */
    public function countParCategorie(): array
    {
        $rows = $this->createOuvertesQueryBuilder()
            ->select('c.nom AS label, COUNT(o.id) AS total')
            ->groupBy('c.id')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getArrayResult();

        return array_map(fn (array $r) => ['label' => $r['label'], 'total' => (int) $r['total']], $rows);
    }

    public function countOuvertes(): int
    {
        return (int) $this->createOuvertesQueryBuilder()->select('COUNT(o.id)')->getQuery()->getSingleScalarResult();
    }
}
