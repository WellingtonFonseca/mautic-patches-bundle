<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Service;

use MauticPlugin\MauticPatchesBundle\Service\RelativeDateKeywords;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:campaign')]
#[Group('area:contacts')]
#[Group('risk:FLUXO')]
class RelativeDateKeywordsTest extends TestCase
{
    public function testEveryKeyIsTranslatedWithTheCoreListKey(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id): string => 'pt:'.$id);

        $all = RelativeDateKeywords::all($translator);

        $this->assertSame(RelativeDateKeywords::KEYS, array_keys($all));
        $this->assertSame('pt:mautic.lead.list.week_this', $all['week_this']);
        $this->assertSame('pt:mautic.lead.list.anniversary', $all['anniversary']);
    }

    public function testWithoutTranslatorTheKeyItselfIsUsed(): void
    {
        $all = RelativeDateKeywords::all(null);

        $this->assertSame('today', $all['today']);
        $this->assertCount(count(RelativeDateKeywords::KEYS), $all);
    }

    public function testJsonKeepsAccentsAndEscapesTagsSoItCanSitInsideAScript(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturn('mês </script>&');

        $json = RelativeDateKeywords::json($translator);

        $this->assertStringContainsString('mês', $json);
        $this->assertStringNotContainsString('</script>', $json);
        $this->assertStringNotContainsString('<', $json);
        $this->assertSame('mês </script>&', json_decode($json, true)['today']);
    }
}
