<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Controller;

use Mautic\LeadBundle\Controller\ListController;
use MauticPlugin\MauticPatchesBundle\Controller\SegmentContactsController;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The controller takes over the contacts tab route of core's segment page (the campaign page has no contacts tab). Building them is
 * heavy (core controllers), so this pins the contract the tabs rely on; the rendered table is checked live by
 * scripts/test-contacts-tables.sh.
 */
#[Group('area:contacts')]
#[Group('risk:FLUXO')]
class ContactsTabControllersTest extends TestCase
{
    /**
     * @dataProvider controllers
     */
    public function testContactsActionKeepsCoresSignature(string $controller, string $core): void
    {
        $plugin = new \ReflectionMethod($controller, 'contactsAction');
        $parent = new \ReflectionMethod($core, 'contactsAction');

        $this->assertSame(
            array_map(static fn (\ReflectionParameter $p): string => $p->getName(), $parent->getParameters()),
            array_map(static fn (\ReflectionParameter $p): string => $p->getName(), $plugin->getParameters())
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function controllers(): iterable
    {
        yield 'segment' => [SegmentContactsController::class, ListController::class];
    }

}
