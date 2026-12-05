<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\RelativeWaitIconSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:campaign-wait')]
#[Group('area:campaign')]
#[Group('risk:UI')]
class RelativeWaitIconSubscriberTest extends TestCase
{
    private function content(string $context = 'page.header.left'): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new RelativeWaitIconSubscriber())->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testOnlyThePageHeaderGetsTheStyle(): void
    {
        $this->assertSame('', $this->content('somewhere.else'));
    }
}
