<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service\FieldDefinition;

use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * The description of a contact or company field, kept by the MCP plugin (Glossary). This plugin does not depend on it: the store is
 * looked up only when the class and its service exist, and without it every call does nothing (the JSON has no description and the
 * import ignores it).
 */
class FieldDescriptions
{
    private const STORE = 'MauticPlugin\\MauticMcpBundle\\Service\\Glossary\\FieldDescriptionStore';

    private ?object $store = null;

    private bool $looked = false;

    /** @var array<string, array<string, string>> the texts read so far, by object (the plan asks once per field) */
    private array $read = [];

    public function __construct(private ContainerInterface $container)
    {
    }

    public function isAvailable(): bool
    {
        return null !== $this->store();
    }

    /**
     * @return array<string, string> alias => description of one object
     */
    public function forObject(string $object): array
    {
        return $this->read[$object] ??= $this->store()?->getMany($object, '') ?? [];
    }

    /** Saves the text of a field that exists now. */
    public function save(string $object, string $alias, string $description): void
    {
        $this->store()?->upsert($object, '', $alias, $description);
        unset($this->read[$object]);
    }

    /** Keeps the text until the new field is saved: the MCP plugin writes it on the field's post-save. */
    public function stage(string $object, string $alias, string $description): void
    {
        $this->store()?->stage($object, '', $alias, $description);
    }

    private function store(): ?object
    {
        if (!$this->looked) {
            $this->looked = true;
            if (class_exists(self::STORE) && $this->container->has(self::STORE)) {
                $this->store = $this->container->get(self::STORE);
            }
        }

        return $this->store;
    }
}
