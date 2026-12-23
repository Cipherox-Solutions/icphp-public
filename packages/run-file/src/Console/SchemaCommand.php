<?php

declare(strict_types=1);

namespace Icphp\RunFile\Console;

use Icphp\Actions\ActionDefinitionList;
use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Schema\JsonSchema;
use Icphp\RunFile\RunFileSchema;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/** `file:schema [action] [--out=FILE]`: the run file's JSON Schema, or one action's input schema. */
final class SchemaCommand extends Command
{
    public function __construct(private readonly ActionRegistry $registry, private readonly ActionDefinitionList $actions)
    {
        parent::__construct('file:schema');
    }

    #[\Override]
    protected function configure(): void
    {
        $this->setDescription('Print the JSON Schema of run files, or of one action\'s input, for editors and validators.');
        $this->addArgument('action', InputArgument::OPTIONAL, 'An action id, for example billing.refund-payment; without it, the run file schema.');
        $this->addOption('out', null, InputOption::VALUE_REQUIRED, 'Write the schema to this file instead of printing it.');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $id = $input->getArgument('action');
        if (is_string($id)) {
            if (!$this->registry->has($id)) {
                $output->writeln(sprintf('<error>No action "%s".</error>', $id));

                return Command::FAILURE;
            }
            $json = JsonSchema::forInput($this->registry->get($id))->toJson();
        } else {
            $json = RunFileSchema::of($this->actions)->toJson();
        }
        $out = $input->getOption('out');
        if (!is_string($out)) {
            $output->writeln($json);

            return Command::SUCCESS;
        }
        if (file_put_contents($out, $json . "\n") === false) {
            $output->writeln(sprintf('<error>Cannot write %s.</error>', $out));

            return Command::FAILURE;
        }
        $output->writeln(sprintf('Wrote %s.', $out));

        return Command::SUCCESS;
    }
}
