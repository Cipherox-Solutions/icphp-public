<?php

declare(strict_types=1);

namespace Icphp\Installer\Console;

use Icphp\Installer\Project\DatabaseSelection;
use Icphp\Installer\Project\Jobs;
use Icphp\Installer\Project\OptionOverrides;
use Icphp\Installer\Project\Runtime;
use Icphp\Installer\Project\TestFramework;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/** The one-flag-per-module options of `icphp new`, so agents and CI can skip every question. */
final class ModuleFlags
{
    private function __construct() {}

    public static function define(Command $command): void
    {
        $command
            ->addOption('formatter', null, InputOption::VALUE_NEGATABLE, 'Pint formatter')
            ->addOption('tests', null, InputOption::VALUE_REQUIRED, 'Test framework: pest, phpunit or none')
            ->addOption('validation', null, InputOption::VALUE_NEGATABLE, 'Valinor boundary validation')
            ->addOption('runtime', null, InputOption::VALUE_REQUIRED, 'Runtime: fpm, worker (FrankenPHP worker mode) or none')
            ->addOption('async', null, InputOption::VALUE_NEGATABLE, 'AMPHP')
            ->addOption('database', null, InputOption::VALUE_REQUIRED, 'Database kind: relational, document, both or none')
            ->addOption('orm', null, InputOption::VALUE_REQUIRED, 'Relational layer: doctrine (default), cycle or dbal')
            ->addOption('engine', null, InputOption::VALUE_REQUIRED, 'SQL engine: postgres (default), mysql, mariadb or sqlite')
            ->addOption('jobs', null, InputOption::VALUE_REQUIRED, 'Jobs transport: redis, database or none')
            ->addOption('docker', null, InputOption::VALUE_NEGATABLE, 'compose.yaml and docker/')
            ->addOption('app-cli', null, InputOption::VALUE_NEGATABLE, 'bin/console, the running app\'s own commands')
            ->addOption('actions', null, InputOption::VALUE_NEGATABLE, 'icphp/actions (REST, CLI and jobs follow runtime, app-cli and jobs)')
            ->addOption('mcp', null, InputOption::VALUE_NEGATABLE, 'icphp/mcp: actions as MCP tools over stdio (needs actions)')
            ->addOption('ui', null, InputOption::VALUE_NEGATABLE, 'frontend/: Astro + Vue with a generated typed client (needs actions, a runtime and app-cli)');
    }

    public static function read(InputInterface $input): OptionOverrides
    {
        $database = DatabaseSelection::overrides(self::string($input, 'database'), self::string($input, 'orm'), self::string($input, 'engine'));

        return new OptionOverrides(
            formatter: self::bool($input, 'formatter'),
            tests: self::choice($input, 'tests', TestFramework::parse(...)),
            validation: self::bool($input, 'validation'),
            runtime: self::choice($input, 'runtime', Runtime::parse(...)),
            async: self::bool($input, 'async'),
            database: $database->database,
            document: $database->document,
            engine: $database->engine,
            jobs: self::choice($input, 'jobs', Jobs::parse(...)),
            docker: self::bool($input, 'docker'),
            appCli: self::bool($input, 'app-cli'),
            actions: self::bool($input, 'actions'),
            mcp: self::bool($input, 'mcp'),
            ui: self::bool($input, 'ui'),
        );
    }

    private static function string(InputInterface $input, string $name): ?string
    {
        $value = $input->getOption($name);
        if ($value !== null && !is_string($value)) {
            throw new \InvalidArgumentException(sprintf('--%s needs one value.', $name));
        }

        return $value;
    }

    private static function bool(InputInterface $input, string $name): ?bool
    {
        $value = $input->getOption($name);
        if ($value !== null && !is_bool($value)) {
            throw new \InvalidArgumentException(sprintf('--%s takes no value; use --%s or --no-%s.', $name, $name, $name));
        }

        return $value;
    }

    /**
     * @template T of \BackedEnum
     * @param \Closure(string): T $parse
     * @return T|null
     */
    private static function choice(InputInterface $input, string $name, \Closure $parse): ?\BackedEnum
    {
        $value = $input->getOption($name);
        if ($value === null) {
            return null;
        }
        if (!is_string($value)) {
            throw new \InvalidArgumentException(sprintf('--%s needs one value.', $name));
        }

        return $parse($value);
    }
}
