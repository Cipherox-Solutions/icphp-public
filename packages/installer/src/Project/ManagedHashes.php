<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

/** SHA-256 of every generated file as last written, to tell untouched files from hand-edited ones. */
final readonly class ManagedHashes
{
    /** @param array<string, string> $hashes */
    private function __construct(private array $hashes) {}

    public static function empty(): self
    {
        return new self([]);
    }

    public static function fromJson(JsonObject $json): self
    {
        $hashes = [];
        foreach ($json->keys() as $path) {
            $hashes[$path] = $json->string($path);
        }

        return new self($hashes);
    }

    public function get(string $path): ?string
    {
        return $this->hashes[$path] ?? null;
    }

    public function with(string $path, string $content): self
    {
        return new self([...$this->hashes, $path => self::hash($content)]);
    }

    public static function hash(string $content): string
    {
        return hash('sha256', $content);
    }

    /** @return array<string, string> */
    public function all(): array
    {
        $sorted = $this->hashes;
        ksort($sorted);

        return $sorted;
    }
}
