<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\MenuDeleteHoverSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:users-roles')]
#[Group('risk:UI')]
class MenuDeleteHoverSubscriberTest extends TestCase
{
    private function content(string $context = 'page.header.left'): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new MenuDeleteHoverSubscriber())->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testInjectsAStyleOnPageHeaderLeftOnly(): void
    {
        $this->assertNotSame('', $this->content());
        $this->assertSame('', $this->content('something.else'));
    }
}
