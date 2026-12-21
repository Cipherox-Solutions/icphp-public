<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Integrations;

use Icphp\Core\StringMap;

/** Environment variables. Empty values count as unset, so `MAIL_HOST=` in a .env leaves it off. */
final readonly class Env
{
    private function __construct(private StringMap $variables) {}

    public static function fromProcess(): self
    {
        return self::of(StringMap::fromIterable(getenv()));
    }

    public static function of(StringMap $variables): self
    {
        $set = new StringMap();
        foreach ($variables as $key => $value) {
            if ($value !== '') {
                $set = $set->with($key, $value);
            }
        }

        return new self($set);
    }

    /** The variables under a prefix, keyed by the rest of the name in camelCase: MAIL_FROM_ADDRESS → fromAddress. */
    public function section(string $prefix): StringMap
    {
        $section = new StringMap();
        foreach ($this->variables as $key => $value) {
            if ($key !== $prefix && str_starts_with($key, $prefix)) {
                $section = $section->with(self::camel(substr($key, strlen($prefix))), $value);
            }
        }

        return $section;
    }

    public static function camel(string $upperSnake): string
    {
        return lcfirst(str_replace('_', '', ucwords(strtolower($upperSnake), '_')));
    }

    public static function upperSnake(string $camel): string
    {
        return strtoupper((string) preg_replace('/(?<=[a-z0-9])([A-Z])/', '_$1', $camel));
    }
}
