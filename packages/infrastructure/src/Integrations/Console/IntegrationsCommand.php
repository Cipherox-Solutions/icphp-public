<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Integrations\Console;

use Icphp\Infrastructure\Integrations\IntegrationState;
use Icphp\Infrastructure\Integrations\Integrations;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** `integrations:list`: each integration and its state. Fails when one is invalid, so deploys catch it. */
#[AsCommand('integrations:list', 'List the integrations and whether each is configured')]
final class IntegrationsCommand extends Command
{
    public function __construct(private readonly Integrations $integrations)
    {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $table = new Table($output)->setHeaders(['Integration', 'Env prefix', 'State', 'Problems']);
        $invalid = false;
        foreach ($this->integrations->all as $integration) {
            $status = $integration->status();
            $invalid = $invalid || $status->state === IntegrationState::Invalid;
            $table->addRow([$integration->name, $integration->prefix, $status->state->value, implode("\n", $status->problems->toArray())]);
        }
        $table->render();
        if ($invalid) {
            $output->writeln('<error>An integration has invalid settings; fix its env variables.</error>');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
