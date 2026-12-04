<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Form\Type;

use MauticPlugin\MauticPatchesBundle\Form\Type\CalendarWaitType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Forms;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:campaign-wait')]
#[Group('area:campaign')]
#[Group('risk:FLUXO')]
class CalendarWaitTypeTest extends TestCase
{
    /**
     * @param array<string, mixed> $submitted
     */
    private function submit(array $submitted): \Symfony\Component\Form\FormInterface
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        // the type is built by the container with its dependencies
        $form = Forms::createFormFactoryBuilder()->addType(new CalendarWaitType($translator, 'America/Sao_Paulo'))->getFormFactory()
            ->create(CalendarWaitType::class, null, ['data' => []]);
        $form->submit($submitted);

        return $form;
    }

    public function testADayOfTheMonthIsValid(): void
    {
        $form = $this->submit(['mode' => 'monthday', 'day' => '31']);
        $this->assertTrue($form->isValid());
    }

    public function testNoWeekdayChosenIsRefused(): void
    {
        $form = $this->submit(['mode' => 'weekday']);
        $this->assertFalse($form->isValid());
        $this->assertSame('mautic.patches.wait_calendar.weekdays.required', $form->get('weekdays')->getErrors()[0]->getMessage());
    }

    public function testWeekdaysChosenAreValid(): void
    {
        $this->assertTrue($this->submit(['mode' => 'weekday', 'weekdays' => ['1', '5']])->isValid());
        $this->assertTrue($this->submit(['mode' => 'weekday', 'weekdays' => ['-1']])->isValid());
    }

    public function testTheSystemTimeZoneIsHandedToTheView(): void
    {
        $view = $this->submit(['mode' => 'monthday', 'day' => '1'])->createView();
        $this->assertSame('America/Sao_Paulo', $view->vars['patches_timezone']);
    }
}
