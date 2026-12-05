<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\CampaignBuilderWaitLabelSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:campaign')]
#[Group('risk:UI')]
#[Group('risk:DADOS')]
class CampaignBuilderWaitLabelSubscriberTest extends TestCase
{
    private function content(string $context = 'page.header.left'): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new CampaignBuilderWaitLabelSubscriber())->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testTurnsTheInactionTextBackToTheWaitTextAfterAConditionOnly(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $key): string => $key);
        $rewrites = (new CampaignBuilderWaitLabelSubscriber($translator))->rewrites();

        $this->assertSame('mautic.campaign.connection.trigger.interval.label_inaction', $rewrites[0]['from']);
        $this->assertSame('mautic.campaign.connection.trigger.interval.label', $rewrites[0]['to']);
        $this->assertSame('mautic.campaign.connection.trigger.date.label_inaction', $rewrites[1]['from']);
        $this->assertSame([], (new CampaignBuilderWaitLabelSubscriber())->rewrites());
    }

    public function testInjectsAScriptOnPageHeaderLeftOnly(): void
    {
        $this->assertSame('', $this->content('something.else'));
    }

    public function testTheRewritesKeepAccentsAndEscapeTagsAndAmpersands(): void
    {
        $js = CampaignBuilderWaitLabelSubscriber::script([['from' => 'Espera </script> & após', 'to' => 'ok']]);

        $this->assertStringContainsString('"from":"Espera \\u003C\\/script\\u003E \\u0026 após"', $js);
        $this->assertStringNotContainsString('</script> &', $js);
    }
}
