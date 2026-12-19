<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

/** Who the project is: its kebab-case name, Composer vendor and root PHP namespace. */
final readonly class ProjectIdentity
{
    public function __construct(
        public string $name,
        public string $vendor,
        public string $namespace,
    ) {
        if (preg_match('/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/', $name) !== 1) {
            throw new \InvalidArgumentException(sprintf(
                'Project name "%s" must be lowercase kebab-case, for example "my-app".',
                $name,
            ));
        }
        if (preg_match('/^[a-z][a-z0-9_.-]*$/', $vendor) !== 1) {
            throw new \InvalidArgumentException(sprintf('Composer vendor "%s" must be lowercase letters, digits, "-", "_" or ".".', $vendor));
        }
        if (preg_match('/^[A-Z][A-Za-z0-9]*(\\\\[A-Z][A-Za-z0-9]*)*$/', $namespace) !== 1) {
            throw new \InvalidArgumentException(sprintf('Namespace "%s" must be StudlyCase segments such as "App" or "Acme\\Shop".', $namespace));
        }
    }

    public static function fromName(string $name, ?string $vendor, ?string $namespace): self
    {
        return new self($name, $vendor ?? 'app', $namespace ?? 'App');
    }

    public function packageName(): string
    {
        return $this->vendor . '/' . $this->name;
    }

    /** Words joined with underscores: safe for database and volume names. */
    public function snake(): string
    {
        return str_replace('-', '_', $this->name);
    }

    public function studly(): string
    {
        return implode('', array_map(ucfirst(...), explode('-', $this->name)));
    }
}
