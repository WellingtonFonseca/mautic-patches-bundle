<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Service;

use MauticPlugin\MauticPatchesBundle\Service\ContactFields\CustomObjectCriteriaCatalog;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:campaign')]
#[Group('risk:DADOS')]
class CustomObjectCriteriaCatalogTest extends TestCase
{
    public function testTypePatternMatchesOnlyTheFieldValueConditionOfAnObject(): void
    {
        $this->assertSame(1, preg_match(CustomObjectCriteriaCatalog::TYPE_PATTERN, 'custom_item.12.fieldvalue', $m));
        $this->assertSame('12', $m[1]);
        $this->assertSame(0, preg_match(CustomObjectCriteriaCatalog::TYPE_PATTERN, 'custom_item.12.other'));
        $this->assertSame(0, preg_match(CustomObjectCriteriaCatalog::TYPE_PATTERN, 'custom_item.x.fieldvalue'));
        $this->assertSame(0, preg_match(CustomObjectCriteriaCatalog::TYPE_PATTERN, 'lead.field_values'));
    }
}
