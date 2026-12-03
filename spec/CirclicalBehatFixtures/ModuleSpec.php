<?php

namespace Spec\CirclicalBehatFixtures;

use CirclicalBehatFixtures\Command\FixturesLoadCommand;
use CirclicalBehatFixtures\Factory\FixturesLoadCommandFactory;
use CirclicalBehatFixtures\Module;
use Interop\Container\ContainerInterface;
use Laminas\EventManager\EventInterface;
use Laminas\EventManager\EventManagerInterface;
use Laminas\EventManager\SharedEventManagerInterface;
use Laminas\Loader\StandardAutoloader;
use Laminas\ModuleManager\ModuleManager;
use PhpSpec\ObjectBehavior;
use Symfony\Component\Console\Application;

class ModuleSpec extends ObjectBehavior
{
    public function it_autoloads_its_own_namespace()
    {
        $config = $this->getAutoloaderConfig();
        $config[StandardAutoloader::class]['namespaces']['CirclicalBehatFixtures']->shouldBe(realpath(__DIR__ . '/../../src/CirclicalBehatFixtures'));
    }

    public function it_registers_the_command_factory()
    {
        $config = $this->getConfig();
        $config['service_manager']['factories'][FixturesLoadCommand::class]->shouldBe(FixturesLoadCommandFactory::class);
        $config['circlical-fixtures']['excluded-tables']->shouldBe([]);
    }

    public function it_hooks_into_the_doctrine_cli(ModuleManager $moduleManager, EventManagerInterface $events, SharedEventManagerInterface $sharedEvents)
    {
        $moduleManager->getEventManager()->willReturn($events);
        $events->getSharedManager()->willReturn($sharedEvents);

        $sharedEvents->attach('doctrine', 'loadCli.post', [$this->getWrappedObject(), 'addFixturesLoadCommand'])->shouldBeCalled();

        $this->init($moduleManager);
    }

    public function it_skips_the_hook_without_a_shared_event_manager(ModuleManager $moduleManager, EventManagerInterface $events)
    {
        $moduleManager->getEventManager()->willReturn($events);
        $events->getSharedManager()->willReturn(null);

        $this->init($moduleManager);
    }

    public function it_adds_the_fixtures_command_to_the_cli_application(
        EventInterface $event,
        Application $application,
        ContainerInterface $container,
        FixturesLoadCommand $command
    ) {
        $event->getTarget()->willReturn($application);
        $event->getParam('ServiceManager')->willReturn($container);
        $container->get(FixturesLoadCommand::class)->willReturn($command);

        $application->add($command)->shouldBeCalled();

        $this->addFixturesLoadCommand($event);
    }
}
