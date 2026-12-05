<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\CampaignNodeButtonBadgeSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:campaign')]
#[Group('risk:UI')]
class CampaignNodeButtonBadgeSubscriberTest extends TestCase
{
    private function content(string $context = 'page.header.left'): string
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id): string => '['.$id.']');
        $event = new CustomContentEvent('some_view', $context);
        (new CampaignNodeButtonBadgeSubscriber($translator))->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testInjectsOnPageHeaderLeftOnly(): void
    {
        $this->assertSame('', $this->content('something.else'));
    }
}
