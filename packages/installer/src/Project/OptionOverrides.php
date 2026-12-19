<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

/** Choices given by flag. `null` means "not said", so the kit or a question decides. */
final readonly class OptionOverrides
{
    public function __construct(
        public ?bool $formatter = null,
        public ?TestFramework $tests = null,
        public ?bool $validation = null,
        public ?Runtime $runtime = null,
        public ?bool $async = null,
        public ?Database $database = null,
        public ?bool $document = null,
        public ?Engine $engine = null,
        public ?Jobs $jobs = null,
        public ?bool $docker = null,
        public ?bool $appCli = null,
        public ?bool $actions = null,
        public ?bool $mcp = null,
        public ?bool $ui = null,
    ) {}

    public function isEmpty(): bool
    {
        return $this->formatter === null
            && $this->tests === null
            && $this->validation === null
            && $this->runtime === null
            && $this->async === null
            && $this->database === null
            && $this->document === null
            && $this->engine === null
            && $this->jobs === null
            && $this->docker === null
            && $this->appCli === null
            && $this->actions === null
            && $this->mcp === null
            && $this->ui === null;
    }

    public function says(Module $module): bool
    {
        return match ($module) {
            Module::Formatter => $this->formatter !== null,
            Module::Tests => $this->tests !== null,
            Module::Validation => $this->validation !== null,
            Module::Runtime => $this->runtime !== null,
            Module::Async => $this->async !== null,
            Module::Database => $this->database !== null || $this->document !== null,
            Module::Jobs => $this->jobs !== null,
            Module::Docker => $this->docker !== null,
            Module::AppCli => $this->appCli !== null,
            Module::Actions => $this->actions !== null,
            Module::Mcp => $this->mcp !== null,
            Module::Ui => $this->ui !== null,
        };
    }
}
