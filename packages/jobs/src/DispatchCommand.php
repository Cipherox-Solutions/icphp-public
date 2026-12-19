<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\Caller;
use Icphp\Actions\Outcome;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/** `jobs:dispatch <action> --input=<json>`: queues a job as the console's caller and prints the envelope. */
final class DispatchCommand extends Command
{
    public function __construct(private readonly Job $job, private readonly Caller $caller)
    {
        parent::__construct('jobs:dispatch');
    }

    #[\Override]
    protected function configure(): void
    {
        $this->setDescription('Queues an action exposed to jobs and prints the envelope.')
            ->addArgument('action', InputArgument::REQUIRED, 'The action id, for example billing.refund-payment.')
            ->addOption('input', null, InputOption::VALUE_REQUIRED, 'The input as JSON.');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $action = $input->getArgument('action');
        $json = $input->getOption('input');
        if (!is_string($action)) {
            throw new \LogicException('The action argument is required.');
        }
        $outcome = $this->dispatch($action, is_string($json) ? $json : null);
        $output->writeln($outcome->toJson(pretty: true));

        return $outcome->isOk() ? self::SUCCESS : self::FAILURE;
    }

    private function dispatch(string $action, ?string $json): Outcome
    {
        if ($json === null) {
            return $this->job->dispatch($action, null, $this->caller);
        }
        try {
            $values = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            return Outcome::malformed(sprintf('--input is not valid JSON: %s', $error->getMessage()));
        }

        return $this->job->dispatch($action, $values, $this->caller);
    }
}
