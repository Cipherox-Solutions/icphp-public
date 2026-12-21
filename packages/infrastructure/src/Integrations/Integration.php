<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Integrations;

/**
 * A third-party service whose typed settings come from the env variables under one prefix, mapped onto a
 * settings class (MAIL_API_KEY → $apiKey). Every use goes through configured(), which throws
 * IntegrationNotConfigured while the settings are missing or invalid.
 */
abstract readonly class Integration
{
    private IntegrationStatus $status;
    private ?object $settings;

    public function __construct(public string $name, public string $prefix, string $settingsClass, Env $env)
    {
        if (preg_match('/^[a-z][a-z0-9-]*$/', $name) !== 1) {
            throw new \InvalidArgumentException(sprintf('Integration name "%s" must be kebab-case.', $name));
        }
        if (preg_match('/^[A-Z][A-Z0-9_]*_$/', $prefix) !== 1) {
            throw new \InvalidArgumentException(sprintf('Integration prefix "%s" must be UPPER_SNAKE and end with "_".', $prefix));
        }
        $parsed = new SettingsParser()->parse($env, $prefix, $settingsClass);
        $this->status = $parsed->status;
        $this->settings = $parsed->settings;
    }

    final public function status(): IntegrationStatus
    {
        return $this->status;
    }

    final public function isConfigured(): bool
    {
        return $this->status->isConfigured();
    }

    /** The parsed settings object; a subclass narrows it to its settings class. */
    final protected function configured(): object
    {
        return $this->settings ?? throw IntegrationNotConfigured::of($this->name, $this->status);
    }
}
