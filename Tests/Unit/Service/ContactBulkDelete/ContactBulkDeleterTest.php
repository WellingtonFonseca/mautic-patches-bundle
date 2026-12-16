<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Service\ContactBulkDelete;

use Mautic\LeadBundle\Model\LeadModel;
use Mautic\LeadBundle\Segment\ContactSegmentFilterFactory;
use Mautic\LeadBundle\Segment\Query\ContactSegmentQueryBuilder;
use MauticPlugin\MauticPatchesBundle\Service\ContactBulkDelete\ContactBulkDeleter;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The safety rule of the bulk delete: no filter means no contact is read, counted or deleted (an empty filter list would match every
 * contact). What the filters match is checked against the database in scripts/5/e2e/tests/contact-bulk-delete-filters.spec.js.
 */
#[Group('area:contacts')]
#[Group('risk:CRITICO')]
#[Group('risk:DADOS')]
class ContactBulkDeleterTest extends TestCase
{
    private function deleter(LeadModel $model, ContactSegmentFilterFactory $factory, ContactSegmentQueryBuilder $builder): ContactBulkDeleter
    {
        return new ContactBulkDeleter($model, $factory, $builder);
    }

    /** @return array{LeadModel, ContactSegmentFilterFactory, ContactSegmentQueryBuilder, ContactBulkDeleter} */
    private function untouchable(): array
    {
        $model = $this->createMock(LeadModel::class);
        $model->expects(self::never())->method('deleteEntities');
        $factory = $this->createMock(ContactSegmentFilterFactory::class);
        $factory->expects(self::never())->method('getSegmentFilters');
        $builder = $this->createMock(ContactSegmentQueryBuilder::class);
        $builder->expects(self::never())->method('assembleContactsSegmentQueryBuilder');

        return [$model, $factory, $builder, $this->deleter($model, $factory, $builder)];
    }

    public function testNoFilterIsNotAFilter(): void
    {
        [, , , $deleter] = $this->untouchable();

        self::assertFalse($deleter->hasFilters([]));
        self::assertTrue($deleter->hasFilters([['field' => 'lastname']]));
    }

    public function testDeleteBatchWithoutFiltersIsRefusedBeforeAnyRead(): void
    {
        [, , , $deleter] = $this->untouchable();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('every contact');
        $deleter->deleteBatch([]);
    }

    public function testWithoutFiltersNothingIsCountedListedOrSelected(): void
    {
        [, , , $deleter] = $this->untouchable();

        self::assertSame(0, $deleter->count([]));
        self::assertSame(['ids' => [], 'count' => 0], $deleter->page([], 0, 10));
        self::assertSame('', $deleter->idsSql([]));
    }
}
