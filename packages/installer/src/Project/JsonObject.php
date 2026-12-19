<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

/** A decoded JSON object read through typed accessors; any missing or mistyped key is an error. */
final readonly class JsonObject
{
    /** @param array<array-key, mixed> $data */
    private function __construct(private array $data, private string $label) {}

    public static function parse(string $json, string $label): self
    {
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException(sprintf('%s is not valid JSON: %s', $label, $e->getMessage()), 0, $e);
        }

        if (!is_array($decoded)) {
            throw new \RuntimeException(sprintf('%s must hold a JSON object.', $label));
        }

        return new self($decoded, $label);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    public function string(string $key): string
    {
        $value = $this->data[$key] ?? null;
        if (!is_string($value)) {
            throw new \RuntimeException(sprintf('%s: "%s" must be a string.', $this->label, $key));
        }

        return $value;
    }

    public function optionalString(string $key): ?string
    {
        if (!array_key_exists($key, $this->data) || $this->data[$key] === null) {
            return null;
        }

        return $this->string($key);
    }

    public function bool(string $key): bool
    {
        $value = $this->data[$key] ?? null;
        if (!is_bool($value)) {
            throw new \RuntimeException(sprintf('%s: "%s" must be true or false.', $this->label, $key));
        }

        return $value;
    }

    public function object(string $key): self
    {
        $value = $this->data[$key] ?? null;
        if (!is_array($value)) {
            throw new \RuntimeException(sprintf('%s: "%s" must be an object.', $this->label, $key));
        }

        return new self($value, $this->label . '.' . $key);
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_map(strval(...), array_keys($this->data));
    }
}
