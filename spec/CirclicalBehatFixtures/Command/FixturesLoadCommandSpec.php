<?php

namespace Spec\CirclicalBehatFixtures\Command;

use CirclicalBehatFixtures\Command\FixturesLoadCommand;
use Doctrine\ORM\EntityManager;
use PhpSpec\ObjectBehavior;
use RuntimeException;
use Spec\CirclicalBehatFixtures\Resources\SqliteEntityManager;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class FixturesLoadCommandSpec extends ObjectBehavior
{
    private const FIXTURE = <<<'YAML'
Spec\CirclicalBehatFixtures\Resources\Gadget:
  gadget_auto:
    name: Automatic
    color: red
  gadget_fixed:
    id: 42
    name: Fixed
    color: blue

Spec\CirclicalBehatFixtures\Resources\Tag:
  tag_one:
    code: alpha
YAML;

    private EntityManager $entityManager;

    private string $workingDirectory;

    private string $originalDirectory;

    public function let()
    {
        $this->entityManager = SqliteEntityManager::create();
        $this->beConstructedWith($this->entityManager, ['excluded_table']);

        $this->originalDirectory = getcwd();
        $this->workingDirectory = sys_get_temp_dir() . '/circlical-fixtures-' . uniqid();
        mkdir($this->workingDirectory . '/module/Demo/fixtures', 0777, true);
        file_put_contents($this->workingDirectory . '/module/Demo/fixtures/gadgets.yml', self::FIXTURE);
        chdir($this->workingDirectory);
    }

    public function letGo()
    {
        chdir($this->originalDirectory);
        unlink($this->workingDirectory . '/module/Demo/fixtures/gadgets.yml');
        rmdir($this->workingDirectory . '/module/Demo/fixtures');
        rmdir($this->workingDirectory . '/module/Demo');
        rmdir($this->workingDirectory . '/module');
        rmdir($this->workingDirectory);
    }

    private function tester(): CommandTester
    {
        $application = new Application();
        $application->add($this->getWrappedObject());

        return new CommandTester($application->find('orm:fixtures:load'));
    }

    public function it_is_a_console_command()
    {
        $this->shouldHaveType(FixturesLoadCommand::class);
        $this->shouldBeAnInstanceOf(Command::class);
    }

    public function it_registers_its_name_and_options()
    {
        $this->getName()->shouldBe('orm:fixtures:load');
        $this->getDescription()->shouldBe('Load data fixtures to your database.');
        $this->getHelp()->shouldContain('--purge-with-truncate');

        $definition = $this->getDefinition();
        $definition->hasOption('fixtures')->shouldBe(true);
        $definition->hasOption('append')->shouldBe(true);
        $definition->hasOption('purge-with-truncate')->shouldBe(true);
        $definition->hasOption('auto')->shouldBe(true);
    }

    public function it_does_nothing_when_the_purge_is_declined()
    {
        $tester = $this->tester();
        $tester->setInputs(['n']);
        $status = $tester->execute(['--fixtures' => 'Demo/gadgets'], ['interactive' => true]);

        if ($status !== 0 || strpos($tester->getDisplay(), 'Careful, database will be purged') === false) {
            throw new RuntimeException('Expected the confirmation prompt and a clean exit.');
        }

        if ((int) $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM gadgets') !== 0) {
            throw new RuntimeException('Nothing should have been loaded.');
        }
    }

    public function it_loads_alice_fixtures_and_honors_explicit_identifiers()
    {
        $tester = $this->tester();
        $status = $tester->execute(['--fixtures' => 'Demo/gadgets', '--auto' => true, '--purge-with-truncate' => true]);

        $connection = $this->entityManager->getConnection();
        $gadgets = $connection->fetchAllAssociative('SELECT id, name, color FROM gadgets ORDER BY name');
        $tags = $connection->fetchFirstColumn('SELECT code FROM tags');
        $display = $tester->getDisplay();

        if ($status !== 0) {
            throw new RuntimeException('Command failed: ' . $display);
        }

        if (count($gadgets) !== 2 || $gadgets[1]['name'] !== 'Fixed' || (int) $gadgets[1]['id'] !== 42 || $gadgets[1]['color'] !== 'blue') {
            throw new RuntimeException('Unexpected gadgets: ' . json_encode($gadgets));
        }

        if ($gadgets[0]['name'] !== 'Automatic' || (int) $gadgets[0]['id'] === 42) {
            throw new RuntimeException('The auto-increment gadget should get a generated id: ' . json_encode($gadgets));
        }

        if ($tags !== ['alpha']) {
            throw new RuntimeException('Unexpected tags: ' . json_encode($tags));
        }

        foreach (['Processing fixture file Demo/gadgets', 'loading file', 'disabling autogen for object', 'purging database'] as $expected) {
            if (strpos($display, $expected) === false) {
                throw new RuntimeException(sprintf('Missing "%s" in output: %s', $expected, $display));
            }
        }

        $metadata = $this->entityManager->getClassMetadata(\Spec\CirclicalBehatFixtures\Resources\Gadget::class);
        if (!$metadata->usesIdGenerator()) {
            throw new RuntimeException('The original id generator must be restored after loading.');
        }
    }
}
