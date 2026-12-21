<?php

declare(strict_types=1);

namespace Icphp\Core\Space;

/** A space's name is its folder in kebab-case: `Billing` is "billing", `OrderHistory` is "order-history". */
final readonly class SpaceName
{
    public const string PATTERN = '[a-z][a-z0-9]*(-[a-z0-9]+)*';

    public static function assertValid(string $name, string $where): void
    {
        if (preg_match('/^' . self::PATTERN . '$/', $name) !== 1) {
            throw new \InvalidArgumentException(sprintf('%s name "%s" must be lowercase kebab-case, for example "billing" or "order-history".', $where, $name));
        }
    }

    /** Every capital starts a word (`HTTPLog` is `h-t-t-p-log`), so toFolder() gives the folder back. */
    public static function fromFolder(string $folder): string
    {
        $words = preg_split('/(?<!^)(?=[A-Z])/', $folder);
        if ($words === false) {
            throw new \LogicException(sprintf('Cannot split the folder name "%s".', $folder));
        }

        return strtolower(implode('-', $words));
    }

    public static function toFolder(string $name): string
    {
        return str_replace('-', '', ucwords($name, '-'));
    }
}
