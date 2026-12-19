<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

/** The module choices of one project. The rules and the repo CLI are not options: every project has both. */
final readonly class ProjectOptions
{
    public function __construct(
        public bool $formatter,
        public TestFramework $tests,
        public bool $validation,
        public Runtime $runtime,
        public bool $async,
        public Database $database,
        public bool $document,
        public Engine $engine,
        public Jobs $jobs,
        public bool $docker,
        public bool $appCli,
        public bool $actions,
        public bool $mcp,
        public bool $ui,
    ) {}

    public static function forKit(Kit $kit): self
    {
        return match ($kit) {
            Kit::Light, Kit::Custom => new self(false, TestFramework::None, false, Runtime::None, false, Database::None, false, Engine::Postgres, Jobs::None, false, false, false, false, false),
            Kit::Standard => new self(true, TestFramework::Pest, true, Runtime::Fpm, false, Database::None, false, Engine::Postgres, Jobs::None, true, true, false, false, false),
            Kit::Full => new self(true, TestFramework::Pest, true, Runtime::Worker, true, Database::Doctrine, false, Engine::Postgres, Jobs::Redis, true, true, true, true, false),
        };
    }

    public function has(Module $module): bool
    {
        return match ($module) {
            Module::Formatter => $this->formatter,
            Module::Tests => $this->tests !== TestFramework::None,
            Module::Validation => $this->validation,
            Module::Runtime => $this->runtime !== Runtime::None,
            Module::Async => $this->async,
            Module::Database => $this->database !== Database::None || $this->document,
            Module::Jobs => $this->jobs !== Jobs::None,
            Module::Docker => $this->docker,
            Module::AppCli => $this->appCli,
            Module::Actions => $this->actions,
            Module::Mcp => $this->mcp,
            Module::Ui => $this->ui,
        };
    }

    public function apply(OptionOverrides $overrides): self
    {
        return new self(
            $overrides->formatter ?? $this->formatter,
            $overrides->tests ?? $this->tests,
            $overrides->validation ?? $this->validation,
            $overrides->runtime ?? $this->runtime,
            $overrides->async ?? $this->async,
            $overrides->database ?? $this->database,
            $overrides->document ?? $this->document,
            $overrides->engine ?? $this->engine,
            $overrides->jobs ?? $this->jobs,
            $overrides->docker ?? $this->docker,
            $overrides->appCli ?? $this->appCli,
            $overrides->actions ?? $this->actions,
            $overrides->mcp ?? $this->mcp,
            $overrides->ui ?? $this->ui,
        );
    }

    /** Turns one module on. `$choice` picks the implementation for modules that have several. */
    public function enable(Module $module, ?string $choice): self
    {
        if ($choice !== null && !$module->hasChoice()) {
            throw new \InvalidArgumentException(sprintf('Module "%s" has no choices; remove "%s".', $module->value, $choice));
        }

        return $this->apply(match ($module) {
            Module::Formatter => new OptionOverrides(formatter: true),
            Module::Tests => new OptionOverrides(tests: TestFramework::parse($choice ?? 'pest')),
            Module::Validation => new OptionOverrides(validation: true),
            Module::Runtime => new OptionOverrides(runtime: Runtime::parse($choice ?? 'fpm')),
            Module::Async => new OptionOverrides(async: true),
            Module::Database => DatabaseSelection::overrides($choice ?? 'relational', null, null),
            Module::Jobs => new OptionOverrides(jobs: Jobs::parse($choice ?? 'redis')),
            Module::Docker => new OptionOverrides(docker: true),
            Module::AppCli => new OptionOverrides(appCli: true),
            Module::Actions => new OptionOverrides(actions: true),
            Module::Mcp => new OptionOverrides(mcp: true),
            Module::Ui => new OptionOverrides(ui: true),
        });
    }

    /**
     * Combinations that cannot work, in plain words.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];
        if ($this->jobs !== Jobs::None && !$this->appCli) {
            $problems[] = 'Jobs need the app CLI (bin/console runs the worker). Enable app-cli or drop jobs.';
        }
        if ($this->usesDatabase() && !$this->appCli) {
            $problems[] = 'Database needs the app CLI (bin/console runs migrations). Enable app-cli or drop database.';
        }
        if ($this->jobs !== Jobs::None && !$this->actions) {
            $problems[] = 'Jobs run actions (icphp/jobs). Enable actions or drop jobs.';
        }
        if ($this->mcp && !$this->actions) {
            $problems[] = 'MCP exposes actions (icphp/mcp). Enable actions or drop mcp.';
        }
        if ($this->ui && (!$this->actions || $this->runtime === Runtime::None || !$this->appCli)) {
            $problems[] = 'The UI calls actions over REST and generates its client with bin/console. Enable actions, a runtime and app-cli, or drop ui.';
        }
        if ($this->docker && $this->runtime === Runtime::None) {
            $problems[] = 'Docker needs a runtime to serve (fpm or worker). Pick one or drop docker.';
        }

        return $problems;
    }

    public function usesDatabase(): bool
    {
        return $this->database !== Database::None || $this->document;
    }

    public function assertValid(): void
    {
        $problems = $this->problems();
        if ($problems !== []) {
            throw new \InvalidArgumentException(implode("\n", $problems));
        }
    }

    /** Adds the modules this one cannot run without. Used by `icphp add`, where the user named only one module. */
    public function withDependencies(): self
    {
        $options = $this;
        if (($options->jobs !== Jobs::None || $options->usesDatabase()) && !$options->appCli) {
            $options = $options->enable(Module::AppCli, null);
        }
        if ($options->docker && $options->runtime === Runtime::None) {
            $options = $options->enable(Module::Runtime, null);
        }
        if (($options->jobs !== Jobs::None || $options->mcp || $options->ui) && !$options->actions) {
            $options = $options->enable(Module::Actions, null);
        }

        if ($options->ui && $options->runtime === Runtime::None) {
            $options = $options->enable(Module::Runtime, null);
        }
        if ($options->ui && !$options->appCli) {
            $options = $options->enable(Module::AppCli, null);
        }

        return $options;
    }

    /**
     * Modules that are on here and off in `$before`.
     *
     * @return list<Module>
     */
    public function addedSince(self $before): array
    {
        return array_values(array_filter(
            Module::cases(),
            fn (Module $module): bool => $this->has($module) && !$before->has($module),
        ));
    }
}
