<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Service\Performance;

use MauticPlugin\MauticPatchesBundle\Service\Performance\SegmentFilterInspector;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:performance')]
#[Group('risk:INFRA')]
class SegmentFilterInspectorTest extends TestCase
{
    public function testBehaviourFilterIsFlagged(): void
    {
        $flags = (new SegmentFilterInspector())->inspect([['object' => 'behaviors', 'field' => 'lead_email_read_count', 'operator' => 'gt']], [], []);

        $this->assertTrue($flags['behaviour']);
    }

    public function testUnindexedCustomFieldIsFlaggedAndIndexedIsNot(): void
    {
        $filters = [
            ['object' => 'lead', 'field' => 'cpf', 'operator' => '='],
            ['object' => 'lead', 'field' => 'email', 'operator' => '='],
            ['object' => 'lead', 'field' => 'cpf', 'operator' => '!='],
        ];
        $flags = (new SegmentFilterInspector())->inspect($filters, ['email'], ['cpf', 'email']);

        $this->assertSame(['cpf'], $flags['unindexed']);
        $this->assertFalse($flags['behaviour']);
    }

    public function testWildcardOperatorsAreFlaggedEvenOnIndexedField(): void
    {
        $filters = [
            ['object' => 'lead', 'field' => 'email', 'operator' => 'contains'],
            ['object' => 'lead', 'field' => 'city', 'operator' => 'eq'],
        ];
        $flags = (new SegmentFilterInspector())->inspect($filters, ['email', 'city'], ['email', 'city']);

        $this->assertSame(['email'], $flags['wildcard']);
        $this->assertSame([], $flags['unindexed']);
    }

    public function testEmptyFiltersAreClean(): void
    {
        $this->assertSame(['behaviour' => false, 'unindexed' => [], 'wildcard' => []], (new SegmentFilterInspector())->inspect([], [], []));
    }

    public function testExplainFullScanOfBigTableIsFlagged(): void
    {
        $summary = SegmentFilterInspector::summarizeExplain([
            ['table' => 'l', 'type' => 'ALL', 'rows' => 50000],
            ['table' => 'll', 'type' => 'ref', 'rows' => 3],
        ]);

        $this->assertTrue($summary['scan']);
        $this->assertSame(50000, $summary['rows']);
        $this->assertSame(['l'], $summary['tables']);
    }

    public function testExplainSmallTableScanOrIndexIsNotFlagged(): void
    {
        $summary = SegmentFilterInspector::summarizeExplain([
            ['table' => 'x', 'type' => 'ALL', 'rows' => 1000],
            ['table' => 'y', 'type' => 'range', 'rows' => 90000],
        ]);

        $this->assertFalse($summary['scan']);
        $this->assertSame([], $summary['tables']);
    }
}
