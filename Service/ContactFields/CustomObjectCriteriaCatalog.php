<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service\ContactFields;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The labels the node of a Custom Objects field-value condition (custom_item.<id>.fieldvalue) needs to show its criteria: the name of the
 * object and, by field id (or `name`, the name of the item), the label of the field and the labels of its options. Custom Objects is
 * optional: without it there are none. Read from the entities only, so the plugin boots without Custom Objects.
 */
class CustomObjectCriteriaCatalog
{
    public const TYPE_PATTERN = '/^custom_item\.(\d+)\.fieldvalue$/';
    public const ITEM_NAME    = 'name';

    private const OBJECT = 'MauticPlugin\\CustomObjectsBundle\\Entity\\CustomObject';

    public function __construct(private EntityManagerInterface $em, private TranslatorInterface $translator)
    {
    }

    /**
     * @return array<int, array{name: string, fields: array<string, array{label: string, options: array<string, string>}>}> by object id
     */
    public function objects(): array
    {
        if (!class_exists(self::OBJECT)) {
            return [];
        }

        $objects = [];
        foreach ($this->em->getRepository(self::OBJECT)->findAll() as $object) {
            $fields = [self::ITEM_NAME => ['label' => $this->translator->trans('custom.item.criterion.name'), 'options' => []]];
            foreach ($object->getCustomFields() as $field) {
                $fields[(string) $field->getId()] = ['label' => (string) $field->getLabel(), 'options' => $this->options($field)];
            }
            $objects[(int) $object->getId()] = ['name' => (string) $object->getNameSingular(), 'fields' => $fields];
        }

        return $objects;
    }

    /**
     * @return array<string, string> value => label (the field's own choices are label => value)
     */
    private function options(object $field): array
    {
        try {
            $choices = $field->getChoices();
        } catch (\Throwable) {
            return [];
        }

        $options = [];
        foreach ($choices as $label => $value) {
            $options[(string) $value] = (string) $label;
        }

        return $options;
    }
}
