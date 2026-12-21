<?php

declare(strict_types=1);

namespace Icphp\Cli;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Inspect\PermissionIndex;
use Icphp\Actions\Normalizer;
use Icphp\Core\Attribute\Throws;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * "permissions:list": every permission with the actions that need it, then the #[PublicAccess] actions.
 * --format=json prints the same as one JSON object, for tooling.
 */
final class PermissionsCommand extends Command
{
    private const string FORMAT = 'format';

    public function __construct(private readonly ActionRegistry $registry)
    {
        parent::__construct('permissions:list');
    }

    #[\Override]
    protected function configure(): void
    {
        $this->setDescription('List every permission, the actions that need it, and the public actions.');
        $this->addOption(self::FORMAT, null, InputOption::VALUE_REQUIRED, 'Output format: text or json.', 'text');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = $input->getOption(self::FORMAT);
        if ($format !== 'text' && $format !== 'json') {
            $output->writeln('<error>--format must be "text" or "json".</error>');

            return Command::INVALID;
        }

        $index = PermissionIndex::of($this->registry);
        if ($format === 'json') {
            $output->writeln(Normalizer::toJson($index->toObject(), true));

            return Command::SUCCESS;
        }
        $output->writeln('Permissions');
        foreach ($index->permissions as $permission => $actions) {
            $output->writeln(sprintf('  %s: %s', $permission, implode(', ', $actions->toArray())));
        }
        $output->writeln('Public actions');
        foreach ($index->public as $id) {
            $output->writeln('  ' . $id);
        }

        return Command::SUCCESS;
    }
}
