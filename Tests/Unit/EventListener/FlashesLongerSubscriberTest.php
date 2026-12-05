<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\FlashesLongerSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:appearance')]
#[Group('risk:UI')]
#[Group('risk:FLUXO')]
class FlashesLongerSubscriberTest extends TestCase
{
    private function content(string $context = 'page.header.left'): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new FlashesLongerSubscriber())->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testInjectsTheScriptOnPageHeaderLeftOnly(): void
    {
        $this->assertNotSame('', $this->content());
        $this->assertSame('', $this->content('something.else'));
    }
}
