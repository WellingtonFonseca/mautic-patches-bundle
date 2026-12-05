<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\ContactFieldsConditionScriptSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:campaign')]
#[Group('area:contacts')]
#[Group('risk:FLUXO')]
class ContactFieldsConditionScriptSubscriberTest extends TestCase
{
    private function content(string $context, ?TranslatorInterface $translator = null): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new ContactFieldsConditionScriptSubscriber($translator))->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testNothingIsInjectedOutsidePageHeaderLeft(): void
    {
        $this->assertSame('', $this->content('page.header.right'));
    }

    public function testTheDateBuilderComesBeforeTheConditionScriptAndReceivesTheServerKeywords(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id): string => 'pt:'.$id);

        $html = $this->content('page.header.left', $translator);

        $this->assertStringContainsString('"week_this":"pt:mautic.lead.list.week_this"', $html);
    }

    public function testWorksWithoutATranslator(): void
    {
        $this->assertStringContainsString('"today":"today"', $this->content('page.header.left'));
    }
}
