<?php

namespace App\Pagination;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator as DoctrinePaginator;

/**
 * Pagination légère au-dessus du Paginator Doctrine (évite une dépendance externe).
 *
 * @template T
 */
final class Paginator
{
    /** @var list<T> */
    private array $items = [];
    private int $total = 0;

    public function __construct(
        private readonly QueryBuilder $queryBuilder,
        private readonly int $page = 1,
        private readonly int $parPage = 12,
    ) {
    }

    /** @return self<T> */
    public function paginate(): self
    {
        $page = max(1, $this->page);
        $query = $this->queryBuilder
            ->setFirstResult(($page - 1) * $this->parPage)
            ->setMaxResults($this->parPage)
            ->getQuery();

        $paginator = new DoctrinePaginator($query, fetchJoinCollection: true);
        $this->total = \count($paginator);
        $this->items = iterator_to_array($paginator->getIterator(), false);

        return $this;
    }

    /** @return list<T> */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function getPage(): int
    {
        return max(1, $this->page);
    }

    public function getNbPages(): int
    {
        return max(1, (int) ceil($this->total / $this->parPage));
    }

    public function hasPrecedente(): bool
    {
        return $this->getPage() > 1;
    }

    public function hasSuivante(): bool
    {
        return $this->getPage() < $this->getNbPages();
    }
}
