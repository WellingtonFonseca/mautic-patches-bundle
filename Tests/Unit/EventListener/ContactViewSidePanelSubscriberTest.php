<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use Mautic\CoreBundle\Translation\Translator;
use MauticPlugin\MauticPatchesBundle\EventListener\ContactViewSidePanelSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:contacts')]
#[Group('risk:FLUXO')]
#[Group('risk:UI')]
class ContactViewSidePanelSubscriberTest extends TestCase
{
    private function content(string $context = 'page.header.left'): string
    {
        $translator = $this->createMock(Translator::class);
        $translator->method('trans')->willReturnCallback(fn (string $key): string => 'T:'.$key);

        $event = new CustomContentEvent('some_view', $context);
        (new ContactViewSidePanelSubscriber($translator))->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testInjectsAScriptOnPageHeaderLeftOnly(): void
    {
        $this->assertNotSame('', $this->content());
        $this->assertSame('', $this->content('something.else'));
    }
}
