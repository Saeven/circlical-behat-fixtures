<?php

namespace Spec\CirclicalBehatFixtures\Instantiator;

use Nelmio\Alice\Definition\Object\SimpleObject;
use Nelmio\Alice\Definition\Property;
use Nelmio\Alice\Generator\GenerationContext;
use Nelmio\Alice\Generator\Hydrator\PropertyHydratorInterface;
use PhpSpec\ObjectBehavior;
use RuntimeException;
use Spec\CirclicalBehatFixtures\Resources\Gadget;

class PrivacySwitchInstantiatorSpec extends ObjectBehavior
{
    public function let(PropertyHydratorInterface $defaultHydrator)
    {
        $this->beConstructedWith($defaultHydrator);
    }

    public function it_delegates_to_the_default_hydrator_when_a_setter_exists(PropertyHydratorInterface $defaultHydrator)
    {
        $object = new SimpleObject('gadget', new Gadget());
        $property = new Property('color', 'green');
        $context = new GenerationContext();
        $hydrated = new SimpleObject('gadget', new Gadget());

        $defaultHydrator->hydrate($object, $property, $context)->shouldBeCalled()->willReturn($hydrated);

        $this->hydrate($object, $property, $context)->shouldBe($hydrated);
    }

    public function it_camelizes_snake_case_property_names_when_looking_for_setters(PropertyHydratorInterface $defaultHydrator)
    {
        $object = new SimpleObject('gadget', new class {
            public $favorite_color;

            public function setFavoriteColor($value): void
            {
                $this->favorite_color = $value;
            }
        });
        $property = new Property('favorite_color', 'teal');
        $context = new GenerationContext();

        $defaultHydrator->hydrate($object, $property, $context)->shouldBeCalled()->willReturn($object);

        $this->hydrate($object, $property, $context)->shouldBe($object);
    }

    public function it_writes_private_properties_without_setters_by_reflection(PropertyHydratorInterface $defaultHydrator)
    {
        $gadget = new Gadget();
        $object = new SimpleObject('gadget', $gadget);

        $defaultHydrator->hydrate()->shouldNotBeCalled();

        $this->hydrate($object, new Property('name', 'Sprocket'), new GenerationContext())->shouldBe($object);

        $reader = function () {
            return $this->name;
        };
        if (\Closure::bind($reader, $gadget, Gadget::class)() !== 'Sprocket') {
            throw new RuntimeException('The private property should have been written.');
        }
    }
}
