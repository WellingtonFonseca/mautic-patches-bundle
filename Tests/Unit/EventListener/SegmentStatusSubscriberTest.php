<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomButtonEvent;
use Mautic\CoreBundle\Event\CustomContentEvent;
use Mautic\CoreBundle\Security\Permissions\CorePermissions;
use Mautic\CoreBundle\Twig\Helper\ButtonHelper;
use Mautic\LeadBundle\Entity\LeadList;
use MauticPlugin\MauticPatchesBundle\EventListener\SegmentStatusSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:segment')]
#[Group('risk:FLUXO')]
#[Group('risk:UI')]
class SegmentStatusSubscriberTest extends TestCase
{
    private function subscriber(bool $canEdit = true): SegmentStatusSubscriber
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $security = $this->createMock(CorePermissions::class);
        $security->method('hasEntityAccess')->willReturn($canEdit);

        return new SegmentStatusSubscriber($translator, $security);
    }

    private function segment(bool $published): LeadList
    {
        $segment = new LeadList();
        $segment->setIsPublished($published);
        $segment->setAlias('seg-7');
        (new \ReflectionProperty($segment, 'id'))->setValue($segment, 7);

        return $segment;
    }

    private function buttons(SegmentStatusSubscriber $subscriber, LeadList $segment, string $route = 'mautic_segment_index', string $location = ButtonHelper::LOCATION_LIST_ACTIONS): array
    {
        $request = new Request();
        $request->attributes->set('_route', $route);
        $event = new CustomButtonEvent($location, $request, [], $segment);
        $subscriber->injectViewButtons($event);

        return array_values($event->getButtons());
    }

    public function testTheLabelTellsTheStatusAndIsNotALink(): void
    {
        foreach ([[true, 'badge-green', 'published', 'mautic.core.form.active'], [false, 'badge-red', 'unpublished', 'mautic.core.form.inactive']] as [$published, $class, $status, $text]) {
            $event = new CustomContentEvent('some_view', 'segment.name', ['item' => $this->segment($published)]);
            $this->subscriber()->injectViewCustomContent($event);
            $html = implode('', $event->getContent());

            $this->assertStringContainsString('data-status="'.$status.'"', $html);
            $this->assertStringContainsString('data-segment-id="7"', $html);
            // the alias goes with the label: the script takes "(alias)" off the name
            $this->assertStringContainsString('data-alias="seg-7"', $html);
            $this->assertStringContainsString('>'.$text.'<', $html);
            $this->assertStringStartsWith('<span', $html);
            $this->assertStringNotContainsString('<a', $html);
        }
    }

    public function testTheScriptAndTheStyleAreOnPageHeaderLeftOnly(): void
    {
        $event = new CustomContentEvent('some_view', 'page.header.left');
        $this->subscriber()->injectViewCustomContent($event);

        $other = new CustomContentEvent('some_view', 'something.else');
        $this->subscriber()->injectViewCustomContent($other);
        $this->assertSame([], $other->getContent());
    }

    public function testTheMenuOffersToDeactivateAnActiveSegmentAndToActivateAnInactiveOne(): void
    {
        $active = $this->buttons($this->subscriber(), $this->segment(true));
        $this->assertSame('deactivate', $active[0]['attr']['data-segment-status-action']);

        $inactive = $this->buttons($this->subscriber(), $this->segment(false));
        $this->assertSame('activate', $inactive[0]['attr']['data-segment-status-action']);
    }

    public function testTheItemIsFirstInTheMenuAndCoreDoesNotMakeItANavigationLink(): void
    {
        $button = $this->buttons($this->subscriber(), $this->segment(true))[0];

        // core adds data-toggle="ajax" when it is missing: the script sends the request itself
        $this->assertSame('segment-status', $button['attr']['data-toggle']);
        $this->assertSame(7, $button['attr']['data-segment-id']);
    }

    public function testNoItemWithoutTheEditPermissionOrOnAnotherRouteOrLocation(): void
    {
        $this->assertSame([], $this->buttons($this->subscriber(false), $this->segment(true)));
        $this->assertSame([], $this->buttons($this->subscriber(), $this->segment(true), 'mautic_campaign_index'));
        $this->assertSame([], $this->buttons($this->subscriber(), $this->segment(true), 'mautic_segment_index', ButtonHelper::LOCATION_PAGE_ACTIONS));
    }

    public function testThePermissionAskedIsTheSegmentsEditOwnOrOther(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $security = $this->createMock(CorePermissions::class);
        $security->expects($this->once())->method('hasEntityAccess')->with('lead:lists:editown', 'lead:lists:editother', $this->anything())->willReturn(true);
        $request = new Request();
        $request->attributes->set('_route', 'mautic_segment_index');
        $event = new CustomButtonEvent(ButtonHelper::LOCATION_LIST_ACTIONS, $request, [], $this->segment(true));

        (new SegmentStatusSubscriber($translator, $security))->injectViewButtons($event);

        $this->assertCount(1, $event->getButtons());
    }

    public function testAnItemThatIsNotASegmentGetsNoLabelAndNoMenuItem(): void
    {
        $request = new Request();
        $request->attributes->set('_route', 'mautic_segment_index');
        $buttons = new CustomButtonEvent(ButtonHelper::LOCATION_LIST_ACTIONS, $request, [], new \Mautic\CampaignBundle\Entity\Campaign());
        $this->subscriber()->injectViewButtons($buttons);
        $this->assertSame([], $buttons->getButtons());

        $content = new CustomContentEvent('some_view', 'segment.name', ['item' => new \Mautic\CampaignBundle\Entity\Campaign()]);
        $this->subscriber()->injectViewCustomContent($content);
        $this->assertSame([], $content->getContent());
    }
}
