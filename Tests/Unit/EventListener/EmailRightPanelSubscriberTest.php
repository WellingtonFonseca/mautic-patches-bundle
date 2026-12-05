<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\EmailRightPanelSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:email')]
#[Group('risk:UI')]
class EmailRightPanelSubscriberTest extends TestCase
{
    private function content(string $context): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new EmailRightPanelSubscriber())->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testInjectsTheScriptOnPageHeaderLeftOnly(): void
    {
        $this->assertNotSame('', $this->content('page.header.left'));
        $this->assertSame('', $this->content('something.else'));
    }
}
