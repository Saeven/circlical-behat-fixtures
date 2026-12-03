<?php

namespace Spec\CirclicalBehatFixtures\Resources;

use Doctrine\ORM\Mapping\ClassMetadata;

/**
 * Natural-key entity without an id generator.
 */
class Tag
{
    private $code;

    public static function loadMetadata(ClassMetadata $metadata): void
    {
        $metadata->setPrimaryTable(['name' => 'tags']);
        $metadata->mapField(['id' => true, 'fieldName' => 'code', 'type' => 'string']);
        $metadata->setIdGeneratorType(ClassMetadata::GENERATOR_TYPE_NONE);
    }
}
