<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds\Console;

use Icphp\Infrastructure\Seeds\Seeds;
use Icphp\Infrastructure\Seeds\SeedingFailed;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/** `seed [--context=sample]... [--dry-run]`: runs the seeders that have not run yet. */
#[AsCommand('seed', 'Run the seeders that have not run yet: base data, plus each --context asked for')]
final class SeedCommand extends Command
{
    public function __construct(private readonly Seeds $seeds)
    {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addOption('context', 'c', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Also run the seeders of this context, e.g. sample')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would run without running it');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $contexts = Contexts::from($input);
        try {
            if ($input->getOption('dry-run') === true) {
                foreach ($this->seeds->plan($contexts) as $planned) {
                    $output->writeln(sprintf('%s %s (%s)', $planned->done ? 'done' : 'would run', $planned->definition->id, $planned->definition->context));
                }

                return self::SUCCESS;
            }
            $report = $this->seeds->run($contexts);
        } catch (SeedingFailed|\InvalidArgumentException $error) {
            $output->writeln('<error>' . $error->getMessage() . '</error>');

            return self::FAILURE;
        }
        foreach ($report->ran as $id) {
            $output->writeln('ran ' . $id);
        }
        $output->writeln(sprintf('%d ran, %d had run before.', $report->ran->count(), $report->skipped->count()));

        return self::SUCCESS;
    }
}
