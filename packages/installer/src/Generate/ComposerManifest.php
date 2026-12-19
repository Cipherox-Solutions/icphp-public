<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

/** A composer.json under construction. */
final class ComposerManifest
{
    /** @var array<string, string> */
    private array $require = [];

    /** @var array<string, string> */
    private array $requireDev = [];

    /** @var array<string, bool> */
    private array $allowPlugins = [];

    /** @var array<string, string> */
    private array $autoload = [];

    /** @var array<string, string> */
    private array $autoloadDev = [];

    /** @var array<string, array{type: string, url: string, options?: array{symlink: bool}}> by URL */
    private array $repositories = [];

    private ?string $platformPhp = null;

    public function __construct(private readonly string $name, private readonly string $description) {}

    public function require(string $package, string $constraint): self
    {
        $this->require[$package] = $constraint;

        return $this;
    }

    public function requireDev(string $package, string $constraint): self
    {
        $this->requireDev[$package] = $constraint;

        return $this;
    }

    /** Resolve dependencies for this PHP version instead of the one running composer. */
    public function platformPhp(string $version): self
    {
        $this->platformPhp = $version;

        return $this;
    }

    public function allowPlugin(string $package): self
    {
        $this->allowPlugins[$package] = true;

        return $this;
    }

    public function autoload(string $namespace, string $directory): self
    {
        $this->autoload[$namespace . '\\'] = $directory;

        return $this;
    }

    public function autoloadDev(string $namespace, string $directory): self
    {
        $this->autoloadDev[$namespace . '\\'] = $directory;

        return $this;
    }

    public function pathRepository(string $url): self
    {
        $this->repositories[$url] = ['type' => 'path', 'url' => $url, 'options' => ['symlink' => true]];

        return $this;
    }

    public function vcsRepository(string $url): self
    {
        $this->repositories[$url] = ['type' => 'vcs', 'url' => $url];

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $require = $this->require;
        $requireDev = $this->requireDev;
        ksort($require);
        ksort($requireDev);
        ksort($this->allowPlugins);

        $data = [
            'name' => $this->name,
            'description' => $this->description,
            'type' => 'project',
            'license' => 'proprietary',
        ];
        if ($this->repositories !== []) {
            $data['repositories'] = array_values($this->repositories);
        }
        $data['require'] = $require;
        if ($requireDev !== []) {
            $data['require-dev'] = $requireDev;
        }
        $data['autoload'] = ['psr-4' => $this->autoload];
        if ($this->autoloadDev !== []) {
            $data['autoload-dev'] = ['psr-4' => $this->autoloadDev];
        }
        $config = ['optimize-autoloader' => true, 'sort-packages' => true];
        if ($this->allowPlugins !== []) {
            $config['allow-plugins'] = $this->allowPlugins;
        }
        if ($this->platformPhp !== null) {
            $config['platform'] = ['php' => $this->platformPhp];
        }
        $data['config'] = $config;
        $data['minimum-stability'] = 'stable';
        $data['prefer-stable'] = true;

        return $data;
    }

    public function toJson(): string
    {
        return json_encode($this->toArray(), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }
}
