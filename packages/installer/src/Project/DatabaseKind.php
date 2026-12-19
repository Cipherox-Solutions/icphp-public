<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

/** The first database question: what kind of data store the app uses. */
enum DatabaseKind: string
{
    case None = 'none';
    case Relational = 'relational';
    case Document = 'document';
    case Both = 'both';

    public static function parse(string $value): self
    {
        if (strtolower($value) === 'eloquent') {
            throw new \InvalidArgumentException('Eloquent is not offered: magic properties, __call and array attributes break the strict rules. Use --database=relational (with --orm=doctrine|cycle|dbal), document, both or none.');
        }

        return self::tryFrom($value)
            ?? throw new \InvalidArgumentException(sprintf('Unknown database "%s". Use relational, document, both or none.', $value));
    }

    public function isRelational(): bool
    {
        return $this === self::Relational || $this === self::Both;
    }

    public function isDocument(): bool
    {
        return $this === self::Document || $this === self::Both;
    }
}
