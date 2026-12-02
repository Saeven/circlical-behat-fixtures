<?php

namespace Spec\CirclicalBehatFixtures\Behat;

use Behat\Behat\Context\Context;
use PhpSpec\ObjectBehavior;
use RuntimeException;

class DatabaseContextSpec extends ObjectBehavior
{
    private string $workingDirectory;

    private string $originalDirectory;

    public function let()
    {
        $this->originalDirectory = getcwd();
        $this->workingDirectory = sys_get_temp_dir() . '/circlical-context-' . uniqid();
        mkdir($this->workingDirectory);
        // The prefix turns every fixture command into a call that records its arguments instead of running Doctrine.
        file_put_contents($this->workingDirectory . '/record.sh', 'echo "$@" >> "' . $this->workingDirectory . '/calls.log"' . "\n");
        file_put_contents($this->workingDirectory . '/circlical-fixtures-cmd-prefix', 'sh ' . $this->workingDirectory . "/record.sh\n");
        chdir($this->workingDirectory);
    }

    public function letGo()
    {
        chdir($this->originalDirectory);
        foreach (['record.sh', 'circlical-fixtures-cmd-prefix', 'calls.log'] as $file) {
            if (is_file($this->workingDirectory . '/' . $file)) {
                unlink($this->workingDirectory . '/' . $file);
            }
        }
        rmdir($this->workingDirectory);
    }

    private function calls(): array
    {
        return file($this->workingDirectory . '/calls.log', FILE_IGNORE_NEW_LINES);
    }

    public function it_is_a_behat_context()
    {
        $this->shouldImplement(Context::class);
    }

    public function it_purges_on_the_first_fixture_and_appends_afterwards()
    {
        $this->loadDoctrineFixture('Application/user');
        $this->loadDoctrineFixture('Billing/invoices');

        $expected = [
            'php vendor/bin/doctrine-module orm:fixtures:load --auto --fixtures=Application/user',
            'php vendor/bin/doctrine-module orm:fixtures:load --auto --fixtures=Billing/invoices --append',
        ];
        if ($this->calls() !== $expected) {
            throw new RuntimeException('Unexpected commands: ' . json_encode($this->calls()));
        }
    }

    public function it_strips_spaces_from_fixture_batches_and_honors_a_custom_doctrine_script()
    {
        $this->beConstructedWith('bin/custom-doctrine');
        $this->loadDoctrineFixtureBatch('Application/user, Billing/invoices');
        $this->loadDoctrineFixtureBatch('Application/other');

        $expected = [
            'php bin/custom-doctrine orm:fixtures:load --auto --fixtures=Application/user,Billing/invoices',
            'php bin/custom-doctrine orm:fixtures:load --auto --fixtures=Application/other --append',
        ];
        if ($this->calls() !== $expected) {
            throw new RuntimeException('Unexpected commands: ' . json_encode($this->calls()));
        }
    }
}
