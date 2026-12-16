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
     * The ids of one page of the contacts the filters match (ordered by id) and the total.
     *
     * @param array<int|string, mixed> $filters
     *
     * @return array{ids: int[], count: int}
     */
    public function page(array $filters, int $start, int $limit): array
    {
        if (!$this->hasFilters($filters)) {
            return ['ids' => [], 'count' => 0];
        }

        $query = $this->query($filters);
        $total = clone $query;
        $total->resetQueryPart('select');
        $total->select('COUNT(DISTINCT l.id)');
        $count = (int) $total->executeQuery()->fetchOne();

        // a join can repeat a contact
        $query->select('DISTINCT l.id');
        $query->orderBy('l.id', 'ASC');
        $query->setFirstResult($start);
        // (the biggest limit means every id: the search of the table narrows them)
        $query->setMaxResults(PHP_INT_MAX === $limit ? null : $limit);

        return ['ids' => array_map('intval', $query->executeQuery()->fetchFirstColumn()), 'count' => $count];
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

        $ids = $this->page($filters, 0, $limit)['ids'];

        if ([] === $ids) {
            return ['deleted' => 0, 'done' => true];
        }

        $this->leadModel->deleteEntities($ids);

        return ['deleted' => count($ids), 'done' => count($ids) < $limit];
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
