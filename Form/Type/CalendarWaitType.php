<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The settings of the campaign action "When" (patches.wait_calendar): the mode (a day of the month, weekdays or a fixed date) and the time.
 * Only the fields of the chosen mode are checked; the others are cleared by the widget (wait_calendar_widget.html.twig) and ignored by
 * CalendarWaitDateResolver.
 */
class CalendarWaitType extends AbstractType
{
    public function __construct(private TranslatorInterface $translator, private string $timezone = 'UTC')
    {
    }

    /**
     * @param mixed[] $options
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $data = (array) ($options['data'] ?? []);

        $builder->add('mode', ChoiceType::class, [
            'label'      => 'mautic.patches.wait_calendar.mode',
            'choices'    => [
                'mautic.patches.wait_calendar.mode.monthday' => 'monthday',
                'mautic.patches.wait_calendar.mode.weekday'  => 'weekday',
                'mautic.patches.wait_calendar.mode.date'     => 'date',
            ],
            'data'       => $data['mode'] ?? 'monthday',
            'attr'       => ['class' => 'form-control', 'data-wait-calendar-mode' => '1'],
        ]);

        $builder->add('day', IntegerType::class, [
            'label'       => 'mautic.patches.wait_calendar.day',
            'required'    => false,
            'data'        => isset($data['day']) ? (int) $data['day'] : 1,
            'attr'        => ['class' => 'form-control', 'min' => 1, 'max' => 31],
        ]);

        $builder->add('weekdays', ChoiceType::class, [
            'label'    => 'mautic.patches.wait_calendar.weekdays',
            'required' => false,
            'multiple' => true,
            'expanded' => true,
            'choices'  => [
                'mautic.patches.wait_calendar.weekday.1' => 1,
                'mautic.patches.wait_calendar.weekday.2' => 2,
                'mautic.patches.wait_calendar.weekday.3' => 3,
                'mautic.patches.wait_calendar.weekday.4' => 4,
                'mautic.patches.wait_calendar.weekday.5' => 5,
                'mautic.patches.wait_calendar.weekday.6' => 6,
                'mautic.patches.wait_calendar.weekday.0' => 0,
            ],
            'data'     => array_map('intval', (array) ($data['weekdays'] ?? [])),
        ]);

        $builder->add('date', DateType::class, [
            'label'    => 'mautic.patches.wait_calendar.date',
            'required' => false,
            'widget'   => 'single_text',
            'input'    => 'string',
            'html5'    => true,
            'attr'     => ['class' => 'form-control'],
        ]);

        $builder->add('time', TextType::class, [
            'label'       => 'mautic.patches.wait_calendar.time',
            'data'        => $data['time'] ?? '09:00',
            'constraints' => [
                new Assert\NotBlank(['message' => 'mautic.core.value.required']),
                new Assert\Regex(['pattern' => '/^([01]?\d|2[0-3]):[0-5]\d$/', 'message' => 'mautic.patches.wait_calendar.time.invalid']),
            ],
            'attr'        => ['class' => 'form-control', 'placeholder' => 'HH:MM', 'maxlength' => 5],
        ]);
        $builder->addEventListener(FormEvents::POST_SUBMIT, fn (FormEvent $event) => $this->validate($event->getForm()));
    }

    private function validate(FormInterface $form): void
    {
        $require = function (string $child, bool $missing, string $message) use ($form): void {
            if ($missing) {
                $form->get($child)->addError(new FormError($this->translator->trans($message)));
            }
        };

        switch ($form->get('mode')->getData()) {
            case 'monthday':
                $day = $form->get('day')->getData();
                $require('day', !is_numeric($day) || (int) $day < 1 || (int) $day > 31, 'mautic.patches.wait_calendar.day.invalid');
                break;
            case 'weekday':
                $require('weekdays', [] === (array) $form->get('weekdays')->getData(), 'mautic.patches.wait_calendar.weekdays.required');
                break;
            case 'date':
                $require('date', empty($form->get('date')->getData()), 'mautic.core.value.required');
                break;
        }
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['patches_timezone'] = $this->timezone;
    }

    public function getBlockPrefix(): string
    {
        return 'campaignevent_wait_calendar';
    }
}
