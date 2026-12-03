<?php

namespace Spec\CirclicalBehatFixtures\Factory;

use CirclicalBehatFixtures\Command\FixturesLoadCommand;
use Doctrine\ORM\EntityManager;
use Interop\Container\ContainerInterface;
use PhpSpec\ObjectBehavior;

class FixturesLoadCommandFactorySpec extends ObjectBehavior
{
    public function it_builds_the_command_with_configured_exclusions(ContainerInterface $container, EntityManager $entityManager)
    {
        $container->get('config')->willReturn(['circlical-fixtures' => ['excluded-tables' => ['migrations']]]);
        $container->get(EntityManager::class)->willReturn($entityManager);

        $this->__invoke($container, FixturesLoadCommand::class)->shouldBeAnInstanceOf(FixturesLoadCommand::class);
    }

    public function it_tolerates_missing_configuration(ContainerInterface $container, EntityManager $entityManager)
    {
        $container->get('config')->willReturn([]);
        $container->get(EntityManager::class)->willReturn($entityManager);

        $this->__invoke($container, FixturesLoadCommand::class)->shouldBeAnInstanceOf(FixturesLoadCommand::class);
    }
}
