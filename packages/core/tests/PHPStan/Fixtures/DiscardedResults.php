<?php

declare(strict_types=1);

namespace Fixture\DiscardedResults;

final class SaveResult extends \Icphp\Core\Result
{
    public static function ok(): self
    {
        return new self(true);
    }
}

final class Repository
{
    public function save(): SaveResult
    {
        return SaveResult::ok();
    }

    public static function saveAll(): SaveResult
    {
        return SaveResult::ok();
    }

    public function touch(): int
    {
        return 1;
    }
}

function save(): SaveResult
{
    return SaveResult::ok();
}

function consume(Repository $repository, ?Repository $maybe): bool
{
    $repository->save();
    Repository::saveAll();
    save();
    $maybe?->save();
    $repository->touch();
    $kept = $repository->save();

    return $kept->isOk();
}
