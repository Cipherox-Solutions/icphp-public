<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

/** Everything `icphp add` must know about an existing project; stored as `.icphp.json` at its root. */
final readonly class ProjectState
{
    public const string FILE = '.icphp.json';

    public function __construct(
        public ProjectIdentity $identity,
        public ProjectOptions $options,
        public ?string $corePath,
        public ManagedHashes $hashes,
    ) {}

    public function withOptions(ProjectOptions $options): self
    {
        return new self($this->identity, $options, $this->corePath, $this->hashes);
    }

    public function withHashes(ManagedHashes $hashes): self
    {
        return new self($this->identity, $this->options, $this->corePath, $hashes);
    }

    public static function read(string $directory): self
    {
        $path = $directory . '/' . self::FILE;
        $json = is_file($path) ? file_get_contents($path) : false;
        if ($json === false) {
            throw new \RuntimeException(sprintf('%s not found in %s. Run this inside a project made by `icphp new`.', self::FILE, $directory));
        }

        $root = JsonObject::parse($json, self::FILE);
        $modules = $root->object('modules');

        return new self(
            new ProjectIdentity($root->string('name'), $root->string('vendor'), $root->string('namespace')),
            new ProjectOptions(
                $modules->bool('formatter'),
                TestFramework::parse($modules->string('tests')),
                $modules->bool('validation'),
                Runtime::parse($modules->string('runtime')),
                $modules->bool('async'),
                Database::parse($modules->string('database')),
                $modules->has('document') && $modules->bool('document'),
                $modules->has('engine') ? Engine::parse($modules->string('engine')) : Engine::Postgres,
                Jobs::parse($modules->string('jobs')),
                $modules->bool('docker'),
                $modules->bool('appCli'),
                $modules->bool('actions'),
                $modules->has('mcp') && $modules->bool('mcp'),
                $modules->has('ui') && $modules->bool('ui'),
            ),
            $root->optionalString('corePath'),
            ManagedHashes::fromJson($root->object('managed')),
        );
    }

    public function toJson(): string
    {
        $options = $this->options;
        $data = [
            'name' => $this->identity->name,
            'vendor' => $this->identity->vendor,
            'namespace' => $this->identity->namespace,
            'corePath' => $this->corePath,
            'modules' => [
                'formatter' => $options->formatter,
                'tests' => $options->tests->value,
                'validation' => $options->validation,
                'runtime' => $options->runtime->value,
                'async' => $options->async,
                'database' => $options->database->value,
                'document' => $options->document,
                'engine' => $options->engine->value,
                'jobs' => $options->jobs->value,
                'docker' => $options->docker,
                'appCli' => $options->appCli,
                'actions' => $options->actions,
                'mcp' => $options->mcp,
                'ui' => $options->ui,
            ],
            'managed' => (object) $this->hashes->all(),
        ];

        return json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }
}
