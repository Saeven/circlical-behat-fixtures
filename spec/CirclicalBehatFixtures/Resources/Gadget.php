<?php

namespace Spec\CirclicalBehatFixtures\Resources;

use Doctrine\ORM\Mapping\ClassMetadata;

/**
 * Auto-increment entity; `name` deliberately has no setter so the reflection fallback is exercised.
 */
class Gadget
{
    private $id;

    private $name;

    private $color;

    public static function loadMetadata(ClassMetadata $metadata): void
    {
        $metadata->setPrimaryTable(['name' => 'gadgets']);
        $metadata->mapField(['id' => true, 'fieldName' => 'id', 'type' => 'integer']);
        $metadata->setIdGeneratorType(ClassMetadata::GENERATOR_TYPE_AUTO);
        $metadata->mapField(['fieldName' => 'name', 'type' => 'string']);
        $metadata->mapField(['fieldName' => 'color', 'type' => 'string']);
    }

    public function setColor(string $color): void
    {
        $this->color = $color;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }
}
