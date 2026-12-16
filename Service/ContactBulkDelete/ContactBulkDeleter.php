<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service\ContactBulkDelete;

use Mautic\LeadBundle\Entity\LeadList;
use Mautic\LeadBundle\Model\LeadModel;
use Mautic\LeadBundle\Segment\ContactSegmentFilterFactory;
use Mautic\LeadBundle\Segment\Query\ContactSegmentQueryBuilder;
use Mautic\LeadBundle\Segment\Query\QueryBuilder;

/**
 * Finds and deletes the contacts that match the filters of the bulk delete page. The filters are the ones of a segment (the same
 * format core saves in a segment), so the contacts are found with the query core uses to build a segment (its filter factory and query
 * builder): nothing is saved, the segment built here only carries the filters. Anonymous visitors are left out, as the contact list does.
 */
class ContactBulkDeleter
{
    private const BATCH_SIZE = 200;

    public function __construct(private LeadModel $leadModel, private ContactSegmentFilterFactory $filterFactory, private ContactSegmentQueryBuilder $queryBuilder)
    {
    }

    /**
     * @param array<int|string, mixed> $filters
     */
    public function hasFilters(array $filters): bool
    {
        return [] !== $filters;
    }

    /**
     * The ids of one page of the contacts the filters match, in the order asked (the contact list's own sort; id ascending by default),
     * and the total.
     *
     * @param array<int|string, mixed> $filters
     *
     * @return array{ids: int[], count: int}
     */
    public function page(array $filters, int $start, int $limit, string $orderBy = 'l.id', string $orderByDir = 'ASC'): array
    {
        if (!$this->hasFilters($filters)) {
            return ['ids' => [], 'count' => 0];
        }

        return ['ids' => $this->ids($filters, $start, $limit, $orderBy, $orderByDir), 'count' => $this->count($filters)];
    }

    /**
     * How many contacts the filters match.
     *
     * @param array<int|string, mixed> $filters
     */
    public function count(array $filters): int
    {
        if (!$this->hasFilters($filters)) {
            return 0;
        }

        $total = $this->query($filters);
        $total->resetQueryPart('select');
        $total->select('COUNT(DISTINCT l.id)');

        return (int) $total->executeQuery()->fetchOne();
    }

    /**
     * The SQL of the query that selects the ids the filters match (the parameters written in), to narrow another query to them: the
     * table's search runs in the database over these contacts, never over a list of ids held in PHP. Empty when there is no filter.
     *
     * @param array<int|string, mixed> $filters
     */
    public function idsSql(array $filters): string
    {
        if (!$this->hasFilters($filters)) {
            return '';
        }

        $query = $this->query($filters);
        $query->resetQueryPart('select');
        $query->select('l.id');
        $connection = $query->getConnection();
        $params     = $query->getParameters();

        return (string) preg_replace_callback('/:(\w+)/', static function (array $m) use ($params, $connection): string {
            if (!array_key_exists($m[1], $params)) {
                return $m[0];
            }

            $value  = $params[$m[1]];
            $quote  = static fn ($v): string => null === $v ? 'NULL' : (is_bool($v) ? (string) (int) $v : (is_int($v) || is_float($v) ? (string) $v : (string) $connection->quote((string) $v)));

            return is_array($value) ? implode(',', array_map($quote, $value ?: [null])) : $quote($value);
        }, $query->getSQL());
    }

    /**
     * Deletes up to $limit contacts the filters match. The deleted ones leave the result set, so the next call finds the next ones.
     * `done` is true when the batch was not full: nothing is left.
     *
     * @param array<int|string, mixed> $filters
     *
     * @return array{deleted: int, done: bool}
     *
     * @throws \InvalidArgumentException when there is no filter
     */
    public function deleteBatch(array $filters, int $limit = self::BATCH_SIZE): array
    {
        // No filter matches every contact. The controller answers 400 first; this is the second layer, so that no caller can delete them all.
        if (!$this->hasFilters($filters)) {
            throw new \InvalidArgumentException('No filter matches every contact: nothing is deleted.');
        }

        // the ids only: no count per batch
        $ids = $this->ids($filters, 0, $limit);

        if ([] === $ids) {
            return ['deleted' => 0, 'done' => true];
        }

        $this->leadModel->deleteEntities($ids);

        return ['deleted' => count($ids), 'done' => count($ids) < $limit];
    }

    /**
     * @param array<int|string, mixed> $filters
     *
     * @return int[]
     */
    private function ids(array $filters, int $start, int $limit, string $orderBy = 'l.id', string $orderByDir = 'ASC'): array
    {
        $query = $this->query($filters);
        // a join can repeat a contact
        $query->select('DISTINCT l.id');
        // only a column of the contact table (l.something), else the id: the sort comes from the session
        $column = 1 === preg_match('/^l\.[a-z0-9_]+$/', $orderBy) ? $orderBy : 'l.id';
        if ('l.id' !== $column) {
            // the sort column must be in the select of a DISTINCT query
            $query->addSelect($column);
        }
        $query->orderBy($column, 'DESC' === strtoupper($orderByDir) ? 'DESC' : 'ASC');
        if ('l.id' !== $column) {
            $query->addOrderBy('l.id', 'ASC');
        }
        $query->setFirstResult($start);
        // (the biggest limit means every id)
        $query->setMaxResults(PHP_INT_MAX === $limit ? null : $limit);

        return array_map('intval', $query->executeQuery()->fetchFirstColumn());
    }

    /**
     * @param array<int|string, mixed> $filters
     */
    private function query(array $filters): QueryBuilder
    {
        $segment = new LeadList();
        $segment->setFilters(array_values($filters));

        // the id 0 is no segment: nothing to resolve (a segment id would look up the segments it depends on)
        $query = $this->queryBuilder->assembleContactsSegmentQueryBuilder(0, $this->filterFactory->getSegmentFilters($segment));
        // anonymous visitors are not contacts of the list (core's excludeVisitors of the segment build)
        $query->andWhere($query->expr()->isNotNull('l.date_identified'));

        return $query;
    }
}
