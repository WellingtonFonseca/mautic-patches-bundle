<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CampaignBundle\Entity\Campaign;
use Mautic\CampaignBundle\Entity\Event;
use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\CampaignBuilderOverlaySubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:campaign')]
#[Group('risk:UI')]
class CampaignBuilderOverlaySubscriberTest extends TestCase
{
    private function subscriber(): CampaignBuilderOverlaySubscriber
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id): string => 'mautic.patches.campaign.jump_close' === $id ? 'Fechar' : ' Localizar '
        );

        return new CampaignBuilderOverlaySubscriber($translator);
    }

    private function headerScript(): string
    {
        $event = new CustomContentEvent('some_view', 'page.header.left');
        $this->subscriber()->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testSubscribesToCustomContentEvent(): void
    {
        $this->assertArrayHasKey(
            CoreEvents::VIEW_INJECT_CUSTOM_CONTENT,
            CampaignBuilderOverlaySubscriber::getSubscribedEvents()
        );
    }

    public function testCloseButtonIsTheOnlyWayToDismissOverlay(): void
    {
        $content = $this->headerScript();

        $this->assertStringContainsString('mautic-patches-jump-close', $content);
        $this->assertStringContainsString('"Fechar"', $content);
        $this->assertStringContainsString('badge-red', $content);
        $this->assertStringContainsString('ri-close-line', $content);
        // hide happens only inside the button click handler, never on a click of the overlay itself
        $this->assertStringContainsString('button.addEventListener("click"', $content);
        $this->assertStringNotContainsString('on("click", "#EventJumpOverlay"', $content);
    }

    public function testOverlayIsMovedInsideCanvasSoTargetNodeStaysAbove(): void
    {
        $content = $this->headerScript();

        $this->assertStringContainsString('canvas.appendChild(overlay)', $content);
        $this->assertStringContainsString('getElementById("CampaignCanvas")', $content);
    }

    public function testLocateLabelIsTranslatedAndTrimmed(): void
    {
        $this->assertStringContainsString('var locateLabel = "Localizar";', $this->headerScript());
    }

    public function testPreviewTabReceivesJumpTargets(): void
    {
        $campaign = new Campaign();
        $jump = $this->getMockBuilder(Event::class)->onlyMethods(['getId', 'getType', 'getProperties'])->getMock();
        $jump->method('getId')->willReturn(7);
        $jump->method('getType')->willReturn('campaign.jump_to_event');
        $jump->method('getProperties')->willReturn(['jumpToEvent' => 12]);
        $other = $this->getMockBuilder(Event::class)->onlyMethods(['getId', 'getType', 'getProperties'])->getMock();
        $other->method('getId')->willReturn(8);
        $other->method('getType')->willReturn('email.send');
        $other->method('getProperties')->willReturn([]);
        $campaign->addEvent(1, $jump);
        $campaign->addEvent(2, $other);

        $event = new CustomContentEvent('some_view', 'tabs.content', ['campaign' => $campaign]);
        $this->subscriber()->injectViewCustomContent($event);

        $this->assertSame('<script>window.mauticPatchesJumps={"CampaignEvent_7":"12"};</script>', implode('', $event->getContent()));
    }

    public function testPreviewWithoutCampaignInjectsNothing(): void
    {
        $event = new CustomContentEvent('some_view', 'tabs.content', []);
        $this->subscriber()->injectViewCustomContent($event);

        $this->assertSame([], $event->getContent());
    }

    public function testDoesNothingOnOtherContexts(): void
    {
        $event = new CustomContentEvent('some_view', 'some.other.context');
        $this->subscriber()->injectViewCustomContent($event);

        $this->assertSame([], $event->getContent());
    }
}
