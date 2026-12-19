<?php

declare(strict_types=1);

namespace Icphp\Core;

final class ResultNotChecked extends \LogicException
{
    public static function valueBeforeCheck(string $resultClass): self
    {
        return new self(sprintf('%s::value() was read before isOk() or isErr(): handle the error first.', $resultClass));
    }

    public static function valueOfErr(string $resultClass): self
    {
        return new self(sprintf('%s::value() was read on an err result: read error() instead.', $resultClass));
    }

    public static function errorBeforeCheck(string $resultClass): self
    {
        return new self(sprintf('%s::error() was read before isOk() or isErr().', $resultClass));
    }

    public static function errorOfOk(string $resultClass): self
    {
        return new self(sprintf('%s::error() was read on an ok result: read value() instead.', $resultClass));
    }
}
