<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

use Icphp\Installer\Project\JsonObject;

/** Adds packages from a generated composer.json to an existing one without touching anything else. */
final class ComposerMerger
{
    public function merge(string $existingJson, string $generatedJson): string
    {
        JsonObject::parse($existingJson, 'composer.json');
        $existing = json_decode($existingJson, true, 512, JSON_THROW_ON_ERROR);
        $generated = json_decode($generatedJson, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($existing) || !is_array($generated)) {
            throw new \RuntimeException('composer.json must hold a JSON object.');
        }

        foreach (['require', 'require-dev'] as $section) {
            $existing[$section] = $this->addMissing($existing[$section] ?? [], $generated[$section] ?? []);
        }
        $config = $existing['config'] ?? [];
        $generatedConfig = $generated['config'] ?? [];
        if (is_array($config) && is_array($generatedConfig)) {
            $config['allow-plugins'] = $this->addMissing($config['allow-plugins'] ?? [], $generatedConfig['allow-plugins'] ?? []);
            $config['platform'] = $this->addMissing($config['platform'] ?? [], $generatedConfig['platform'] ?? []);
            $existing['config'] = $config;
        }
        $existing['repositories'] = $this->mergeRepositories($existing['repositories'] ?? [], $generated['repositories'] ?? []);

        foreach (['require', 'require-dev', 'repositories'] as $section) {
            if ($existing[$section] === []) {
                unset($existing[$section]);
            }
        }
        foreach (['allow-plugins', 'platform'] as $key) {
            if (is_array($existing['config'] ?? null) && ($existing['config'][$key] ?? null) === []) {
                unset($existing['config'][$key]);
            }
        }
        if (isset($existing['require']) && is_array($existing['require'])) {
            ksort($existing['require']);
        }
        if (isset($existing['require-dev']) && is_array($existing['require-dev'])) {
            ksort($existing['require-dev']);
        }

        return json_encode($existing, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }

    /** @return array<array-key, mixed> */
    private function addMissing(mixed $current, mixed $wanted): array
    {
        $current = is_array($current) ? $current : [];
        if (is_array($wanted)) {
            foreach ($wanted as $key => $value) {
                if (!array_key_exists($key, $current)) {
                    $current[$key] = $value;
                }
            }
        }

        return $current;
    }

    /** @return array<array-key, mixed> */
    private function mergeRepositories(mixed $current, mixed $wanted): array
    {
        $current = is_array($current) ? array_values($current) : [];
        $known = [];
        foreach ($current as $repository) {
            if (is_array($repository) && isset($repository['url']) && is_string($repository['url'])) {
                $known[$repository['url']] = true;
            }
        }
        if (is_array($wanted)) {
            foreach ($wanted as $repository) {
                if (is_array($repository) && isset($repository['url']) && is_string($repository['url']) && !isset($known[$repository['url']])) {
                    $current[] = $repository;
                }
            }
        }

        return $current;
    }
}
