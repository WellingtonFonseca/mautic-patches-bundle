<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\CampaignPageHeaderColumnsSubscriber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

#[Group('area:campaign')]
#[Group('risk:UI')]
class CampaignPageHeaderColumnsSubscriberTest extends TestCase
{
    private function content(string $route, string $context = 'page.header.left', ?string $objectAction = null): string
    {
        $stack = new RequestStack();
        $attributes = ['_route' => $route];
        if (null !== $objectAction) {
            $attributes['objectAction'] = $objectAction;
        }
        $stack->push(new Request([], [], $attributes));
        $event = new CustomContentEvent('some_view', $context);
        (new CampaignPageHeaderColumnsSubscriber($stack))->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    #[DataProvider('detailPages')]
    public function testIsDetailPage(string $route, string $objectAction, bool $expected): void
    {
        $this->assertSame($expected, CampaignPageHeaderColumnsSubscriber::isDetailPage($route, $objectAction));
    }

    public static function detailPages(): iterable
    {
        yield 'custom object view' => ['mautic_custom_object_view', '', true];
        yield 'custom item view' => ['mautic_custom_item_view', '', true];
        foreach (['campaign', 'segment', 'contact', 'email'] as $name) {
            yield $name.' view' => ['mautic_'.$name.'_action', 'view', true];
            yield $name.' edit' => ['mautic_'.$name.'_action', 'edit', true];
            yield $name.' new' => ['mautic_'.$name.'_action', 'new', true];
            yield $name.' clone' => ['mautic_'.$name.'_action', 'clone', true];
            yield $name.' no action' => ['mautic_'.$name.'_action', '', false];
        }
        yield 'campaign list' => ['mautic_campaign_index', '', false];
        yield 'segment list' => ['mautic_segment_index', '', false];
        yield 'contact list' => ['mautic_contact_index', '', false];
        yield 'email list' => ['mautic_email_index', '', false];
        yield 'custom object list' => ['mautic_custom_object_list', '', false];
        yield 'custom item list' => ['mautic_custom_item_list', '', false];
        yield 'unrelated view' => ['mautic_user_action', 'view', false];
    }

    public function testOtherRoutesAndContextsAreUntouched(): void
    {
        $this->assertSame('', $this->content('mautic_contact_action'));
        $this->assertSame('', $this->content('mautic_campaign_action', 'somewhere.else'));
    }
}
