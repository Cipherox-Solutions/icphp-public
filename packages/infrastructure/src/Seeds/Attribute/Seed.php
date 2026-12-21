<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds\Attribute;

/**
 * Marks a seeder. `space` orders it among the spaces, `name` makes its id `<space>.<name>` (recorded once it ran,
 * so keep it stable), and `context` decides when it runs: `base` always, any other only when asked for.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Seed
{
    public const string BASE = 'base';
    public const string PATTERN = '[a-z][a-z0-9]*(-[a-z0-9]+)*';

    public function __construct(public string $space, public string $name, public string $context = self::BASE)
    {
        foreach (['space' => $space, 'name' => $name, 'context' => $context] as $field => $value) {
            if (!self::isName($value)) {
                throw new \InvalidArgumentException(sprintf('#[Seed] %s "%s" must be lowercase kebab-case, for example "billing" or "sample-data".', $field, $value));
            }
        }
    }

    public static function isName(string $value): bool
    {
        return preg_match('/^' . self::PATTERN . '$/', $value) === 1;
    }

    public function id(): string
    {
        return $this->space . '.' . $this->name;
    }
}
