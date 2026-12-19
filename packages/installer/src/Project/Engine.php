<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

/** The SQL engine behind a relational layer. */
enum Engine: string
{
    case Postgres = 'postgres';
    case Mysql = 'mysql';
    case Mariadb = 'mariadb';
    case Sqlite = 'sqlite';

    public static function parse(string $value): self
    {
        return self::tryFrom($value)
            ?? throw new \InvalidArgumentException(sprintf('Unknown engine "%s". Use postgres, mysql, mariadb or sqlite.', $value));
    }

    /** True when Docker runs the engine as its own service. */
    public function hasService(): bool
    {
        return $this !== self::Sqlite;
    }
}
