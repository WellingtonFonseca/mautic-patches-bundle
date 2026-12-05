<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\PublishToggleLoadingSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:appearance')]
#[Group('risk:UI')]
class PublishToggleLoadingSubscriberTest extends TestCase
{
    private function content(string $context = 'page.header.left'): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new PublishToggleLoadingSubscriber())->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testInjectsAStyleOnPageHeaderLeftOnly(): void
    {
        $this->assertSame('', $this->content('something.else'));
    }
}
