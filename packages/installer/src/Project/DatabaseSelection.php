<?php

declare(strict_types=1);

namespace Icphp\Installer\Project;

/** Turns the three database answers (kind, orm, engine) into option overrides. Shared by `new` and `add`. */
final class DatabaseSelection
{
    private function __construct() {}

    public static function overrides(?string $kind, ?string $orm, ?string $engine): OptionOverrides
    {
        $parsedEngine = $engine === null ? null : Engine::parse($engine);
        $parsedOrm = $orm === null ? null : Database::parseOrm($orm);
        $parsedKind = $kind === null ? ($parsedOrm === null ? null : DatabaseKind::Relational) : DatabaseKind::parse($kind);

        if ($parsedKind === null) {
            return new OptionOverrides(engine: $parsedEngine);
        }
        if (!$parsedKind->isRelational() && ($parsedOrm !== null || $parsedEngine !== null)) {
            throw new \InvalidArgumentException(sprintf('--orm and --engine apply to a relational database, not "%s". Use --database=relational or both.', $parsedKind->value));
        }

        return new OptionOverrides(
            database: $parsedKind->isRelational() ? ($parsedOrm ?? Database::Doctrine) : Database::None,
            document: $parsedKind->isDocument(),
            engine: $parsedEngine,
        );
    }
}
