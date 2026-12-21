<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds\Console;

use Icphp\Infrastructure\Seeds\Seeds;
use Icphp\Infrastructure\Seeds\SeedingFailed;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** `seed:status`: every seeder of every context, in run order, and whether it ran. */
#[AsCommand('seed:status', 'List every seeder in run order and whether it ran')]
final class SeedStatusCommand extends Command
{
    public function __construct(private readonly Seeds $seeds)
    {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $plan = $this->seeds->plan($this->seeds->catalog()->contexts());
        } catch (SeedingFailed $error) {
            $output->writeln('<error>' . $error->getMessage() . '</error>');

            return self::FAILURE;
        }
        $table = new Table($output)->setHeaders(['Seeder', 'Space', 'Context', 'State']);
        foreach ($plan as $planned) {
            $table->addRow([$planned->definition->id, $planned->definition->space, $planned->definition->context, $planned->done ? 'ran' : 'pending']);
        }
        $table->render();

        return self::SUCCESS;
    }
}
