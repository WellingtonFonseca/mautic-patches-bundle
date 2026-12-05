<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use Mautic\CoreBundle\Helper\CoreParametersHelper;
use MauticPlugin\MauticPatchesBundle\EventListener\SegmentFilterUiSubscriber;
use MauticPlugin\MauticPatchesBundle\EventListener\SegmentFilterDuplicateSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:segment')]
#[Group('risk:FLUXO')]
#[Group('risk:CRITICO')]
class SegmentFilterDuplicateSubscriberTest extends TestCase
{
    private function switch(bool $uiOn): CoreParametersHelper
    {
        $helper = $this->createMock(CoreParametersHelper::class);
        $helper->method('get')->with(SegmentFilterUiSubscriber::PARAMETER)->willReturn($uiOn);

        return $helper;
    }

    private function content(string $context, bool $uiOn = false): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new SegmentFilterDuplicateSubscriber($this->switch($uiOn)))->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testInjectsOnlyTheScriptOnPageHeaderLeft(): void
    {
        $js = $this->content('page.header.left');

        $this->assertSame('', $this->content('something.else'));
    }

    public function testTheOldScreenIsNotInjectedWhenTheNewFilterScreenIsOn(): void
    {
        $this->assertSame('', $this->content('page.header.left', true));
    }
}
