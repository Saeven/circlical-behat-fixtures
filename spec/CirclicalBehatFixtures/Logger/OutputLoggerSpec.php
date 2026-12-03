<?php

namespace Spec\CirclicalBehatFixtures\Logger;

use PhpSpec\ObjectBehavior;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Output\OutputInterface;

class OutputLoggerSpec extends ObjectBehavior
{
    public function let(OutputInterface $output)
    {
        $this->beConstructedWith($output);
    }

    public function it_is_a_psr_logger()
    {
        $this->shouldImplement(LoggerInterface::class);
    }

    public function it_writes_every_level_to_the_console(OutputInterface $output)
    {
        $output->writeln('  <comment>></comment> <info>purging database</info>')->shouldBeCalled();
        $output->writeln('  <comment>></comment> <info>loading things</info>')->shouldBeCalled();

        $this->debug('purging database');
        $this->error('loading things');
    }
}
