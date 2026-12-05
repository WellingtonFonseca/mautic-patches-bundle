<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use Mautic\CoreBundle\Helper\CoreParametersHelper;
use MauticPlugin\MauticPatchesBundle\EventListener\SegmentFilterUiSubscriber;
use MauticPlugin\MauticPatchesBundle\EventListener\SegmentFilterSelectorSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:segment')]
#[Group('risk:UI')]
class SegmentFilterSelectorSubscriberTest extends TestCase
{
    private const PANE = ':root #filters:has(> .form-group > .available-filters)';

    private function switch(bool $uiOn): CoreParametersHelper
    {
        $helper = $this->createMock(CoreParametersHelper::class);
        $helper->method('get')->with(SegmentFilterUiSubscriber::PARAMETER)->willReturn($uiOn);

        return $helper;
    }

    private function css(string $context = 'page.header.left', bool $uiOn = false): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new SegmentFilterSelectorSubscriber($this->switch($uiOn)))->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testNothingIsInjectedOnOtherContexts(): void
    {
        $this->assertSame('', $this->css('page.header.right'));
    }

    public function testTheOldScreenIsNotInjectedWhenTheNewFilterScreenIsOn(): void
    {
        $this->assertSame('', $this->css('page.header.left', true));
    }
}
