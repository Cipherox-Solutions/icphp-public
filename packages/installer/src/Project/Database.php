<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

enum Database: string
{
    case None = 'none';
    case Doctrine = 'doctrine';
    case Cycle = 'cycle';
    case Dbal = 'dbal';

    /** Reads a stored value, which may be `none`. */
    public static function parse(string $value): self
    {
        return self::tryFrom($value)
            ?? throw new \InvalidArgumentException(sprintf('Unknown ORM "%s". Use doctrine, cycle or dbal.', $value));
    }

    /** Reads `--orm`: a real choice, never `none`. */
    public static function parseOrm(string $value): self
    {
        if (strtolower($value) === 'eloquent') {
            DatabaseKind::parse('eloquent');
        }
        $orm = self::parse($value);
        if ($orm === self::None) {
            throw new \InvalidArgumentException('Use --database=none for no database; --orm takes doctrine, cycle or dbal.');
        }

        return $orm;
    }

    /** True for the layers that map rows to entities. */
    public function isOrm(): bool
    {
        return $this === self::Doctrine || $this === self::Cycle;
    }
}
