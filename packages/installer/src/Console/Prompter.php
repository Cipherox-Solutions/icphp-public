<?php

declare(strict_types=1);

namespace Icphp\Installer\Console;

use Icphp\Installer\Project\DatabaseKind;
use Icphp\Installer\Project\DatabaseSelection;
use Icphp\Installer\Project\Jobs;
use Icphp\Installer\Project\Kit;
use Icphp\Installer\Project\Module;
use Icphp\Installer\Project\OptionOverrides;
use Icphp\Installer\Project\ProjectOptions;
use Icphp\Installer\Project\Runtime;
use Icphp\Installer\Project\TestFramework;
use Symfony\Component\Console\Style\SymfonyStyle;

/** The questions of `icphp new`: the kit first, then (custom only) one question per module. */
final readonly class Prompter
{
    public function __construct(private SymfonyStyle $io) {}

    public function kit(): Kit
    {
        $labels = [];
        foreach (Kit::cases() as $kit) {
            $labels[$kit->value] = sprintf('%s: %s', $kit->value, $kit->description());
        }
        $answer = $this->io->choice('Kit?', $labels, Kit::Standard->value);

        return Kit::parse($this->kitKey(is_string($answer) ? $answer : '', $labels));
    }

    /**
     * Asks about every module the flags did not already settle. Defaults mirror the standard kit,
     * so pressing Enter all the way down gives a sensible project.
     */
    public function modules(ProjectOptions $base, OptionOverrides $given): ProjectOptions
    {
        $defaults = ProjectOptions::forKit(Kit::Standard);
        $options = $base;

        foreach (Module::cases() as $module) {
            if ($given->says($module)) {
                continue;
            }
            $options = $options->apply($this->ask($module, $defaults, $options, $given));
        }

        return $options;
    }

    private function ask(Module $module, ProjectOptions $defaults, ProjectOptions $current, OptionOverrides $given): OptionOverrides
    {
        return match ($module) {
            Module::Formatter => new OptionOverrides(formatter: $this->io->confirm('Formatter (Pint)?', $defaults->formatter)),
            Module::Tests => new OptionOverrides(tests: TestFramework::parse($this->pick('Tests?', ['pest', 'phpunit', 'none'], $defaults->tests->value))),
            Module::Validation => new OptionOverrides(validation: $this->io->confirm('Validation (Valinor)?', $defaults->validation)),
            Module::Runtime => new OptionOverrides(runtime: Runtime::parse($this->pick('Runtime? (fpm = classic requests, worker = FrankenPHP worker mode)', ['fpm', 'worker', 'none'], $defaults->runtime->value))),
            Module::Async => new OptionOverrides(async: $this->io->confirm('Async (AMPHP)?', $defaults->async)),
            Module::Database => $this->askDatabase($given),
            Module::Jobs => new OptionOverrides(jobs: Jobs::parse($this->pick('Jobs? (background work and schedules)', ['redis', 'database', 'none'], 'none'))),
            Module::Docker => new OptionOverrides(docker: $this->io->confirm('Docker (compose.yaml + docker/)?', $defaults->docker && $current->runtime !== Runtime::None)),
            Module::AppCli => new OptionOverrides(appCli: $this->io->confirm('App CLI (bin/console, the running app\'s own commands)?', $defaults->appCli || $current->jobs !== Jobs::None || $current->usesDatabase())),
            Module::Actions => new OptionOverrides(actions: $this->io->confirm('Actions (one function, many interfaces)?', $defaults->actions || $current->jobs !== Jobs::None)),
            Module::Mcp => new OptionOverrides(mcp: $current->actions && $this->io->confirm('MCP (actions as tools for agents)?', false)),
            Module::Ui => new OptionOverrides(ui: $current->actions && $current->runtime !== Runtime::None && $current->appCli && $this->io->confirm('UI (Astro + Vue front end with a typed client)?', false)),
        };
    }

    private function askDatabase(OptionOverrides $given): OptionOverrides
    {
        $kind = DatabaseKind::parse($this->pick('Database? (relational = SQL, document = MongoDB, both)', ['relational', 'document', 'both', 'none'], 'relational'));
        $orm = null;
        $engine = $given->engine?->value;
        if ($kind->isRelational()) {
            $orm = $this->pick('Relational layer? (doctrine = Doctrine ORM, cycle = Cycle ORM, dbal = Doctrine DBAL with Valinor)', ['doctrine', 'cycle', 'dbal'], 'doctrine');
            $engine ??= $this->pick('SQL engine?', ['postgres', 'mysql', 'mariadb', 'sqlite'], 'postgres');
        }

        return DatabaseSelection::overrides($kind->value, $orm, $engine);
    }

    /** @param list<string> $choices */
    private function pick(string $question, array $choices, string $default): string
    {
        $answer = $this->io->choice($question, $choices, $default);
        if (!is_string($answer)) {
            throw new \UnexpectedValueException(sprintf('Question "%s" got a non-text answer.', $question));
        }

        return $answer;
    }

    /** @param array<string, string> $labels */
    private function kitKey(string $answer, array $labels): string
    {
        // `choice` returns the key when keys are strings, but the label when the user typed it whole.
        if (isset($labels[$answer])) {
            return $answer;
        }
        $key = array_search($answer, $labels, true);
        if ($key === false) {
            throw new \InvalidArgumentException(sprintf('Unknown kit answer "%s".', $answer));
        }

        return (string) $key;
    }
}
