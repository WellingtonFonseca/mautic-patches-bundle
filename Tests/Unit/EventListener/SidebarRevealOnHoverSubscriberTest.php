<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomAssetsEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\SidebarRevealOnHoverSubscriber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

#[Group('area:appearance')]
#[Group('risk:UI')]
class SidebarRevealOnHoverSubscriberTest extends TestCase
{
    private function subscriberAt(?string $path): SidebarRevealOnHoverSubscriber
    {
        $stack = new RequestStack();
        if (null !== $path) {
            $stack->push(Request::create($path));
        }

        return new SidebarRevealOnHoverSubscriber($stack);
    }

    /**
     * @return iterable<string, array{0: ?string}>
     */
    public static function notAdminProvider(): iterable
    {
        yield 'api' => ['/api/contacts'];
        yield 'tracking pixel' => ['/mtracking.gif'];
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
