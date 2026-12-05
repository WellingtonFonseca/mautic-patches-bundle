<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomAssetsEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\ContactTimelineFailedBadgeSubscriber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

#[Group('area:contacts')]
#[Group('risk:UI')]
class ContactTimelineFailedBadgeSubscriberTest extends TestCase
{
    private const ICON = '#contact-timeline .timeline-name i.ri-alert-line.text-danger';

    private function subscriberAt(?string $path): ContactTimelineFailedBadgeSubscriber
    {
        $stack = new RequestStack();
        if (null !== $path) {
            $stack->push(Request::create($path));
        }

        return new ContactTimelineFailedBadgeSubscriber($stack);
    }

    public function testTheStyleGoesInTheHeadOfTheAdmin(): void
    {
        $this->assertSame('injectAssets', ContactTimelineFailedBadgeSubscriber::getSubscribedEvents()[CoreEvents::VIEW_INJECT_CUSTOM_ASSETS]);

        $event = $this->createMock(CustomAssetsEvent::class);
        $event->expects($this->once())->method('addStyleDeclaration')->with(ContactTimelineFailedBadgeSubscriber::style());

        $this->subscriberAt('/s/contacts/view/1')->injectAssets($event);
    }

    /**
     * @return iterable<string, array{0: ?string}>
     */
    public static function notAdminProvider(): iterable
    {
        yield 'api' => ['/api/contacts'];
        yield 'landing page' => ['/my-landing-page'];
        yield 'no request (command)' => [null];
    }

    #[DataProvider('notAdminProvider')]
    public function testNothingOutsideTheAdmin(?string $path): void
    {
        $event = $this->createMock(CustomAssetsEvent::class);
        $event->expects($this->never())->method('addStyleDeclaration');

        $this->subscriberAt($path)->injectAssets($event);
    }
}
