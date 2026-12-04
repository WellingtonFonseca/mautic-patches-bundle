<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Service\CalendarWait;

use MauticPlugin\MauticPatchesBundle\Service\CalendarWait\CalendarWaitNameFormatter;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\IniFileLoader;
use Symfony\Component\Translation\Translator;

#[Group('area:campaign-wait')]
#[Group('area:campaign')]
#[Group('risk:FLUXO')]
class CalendarWaitNameFormatterTest extends TestCase
{
    private function formatter(string $locale): CalendarWaitNameFormatter
    {
        $translator = new Translator($locale);
        $translator->addLoader('ini', new IniFileLoader());
        foreach (['pt_BR', 'en_US'] as $l) {
            $translator->addResource('ini', __DIR__.'/../../../../Translations/'.$l.'/messages.ini', $l);
        }

        return new CalendarWaitNameFormatter($translator);
    }

    public function testMonthDayName(): void
    {
        $this->assertSame('Every day 10', $this->formatter('en_US')->fromProperties(['mode' => 'monthday', 'day' => 10]));
    }

    public function testWeekdaysAreListedInOrder(): void
    {
        $this->assertSame('Every week: Monday, Friday', $this->formatter('en_US')->fromProperties(['mode' => 'weekday', 'weekdays' => [5, 1]]));
    }

    public function testBusinessDaysNameMondayToFriday(): void
    {
        $this->assertSame('Every week: Monday, Tuesday, Wednesday, Thursday, Friday', $this->formatter('en_US')->fromProperties(['mode' => 'weekday', 'weekdays' => [-1]]));
    }

    public function testBrokenOrMissingPropertiesGiveTheIncompleteName(): void
    {
        $this->assertSame('(incomplete rule)', $this->formatter('en_US')->fromProperties(null));
        $this->assertSame('(incomplete rule)', $this->formatter('en_US')->fromProperties(['mode' => 'date']));
    }

    public function testNameIsTranslated(): void
    {
        $this->assertNotSame('Every day 10', $this->formatter('pt_BR')->fromProperties(['mode' => 'monthday', 'day' => 10]));
    }
}
