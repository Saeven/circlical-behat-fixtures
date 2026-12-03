<?php

namespace CirclicalBehatFixtures\Logger;

use Psr\Log\AbstractLogger;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Relays fixture executor messages to the console, regardless of level.
 */
class OutputLogger extends AbstractLogger
{
    public const FORMAT = '  <comment>></comment> <info>%s</info>';

    private OutputInterface $output;

    public function __construct(OutputInterface $output)
    {
        $this->output = $output;
    }

    /**
     * @param mixed  $level
     * @param string $message
     */
    public function log($level, $message, array $context = []): void
    {
        $this->output->writeln(sprintf(self::FORMAT, $message));
    }
}
