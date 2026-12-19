<?php

declare(strict_types=1);

namespace Icphp\Core;

use Icphp\Core\Attribute\Throws;

/**
 * Base of every generated <X>Result: either ok with a value or err with an error.
 *
 * The value and the error are unreachable until the caller has asked isOk() or isErr(),
 * so a failure can never be ignored by accident.
 */
abstract class Result
{
    private bool $checked = false;

    protected function __construct(private readonly bool $ok)
    {
    }

    #[\NoDiscard]
    final public function isOk(): bool
    {
        $this->checked = true;

        return $this->ok;
    }

    #[\NoDiscard]
    final public function isErr(): bool
    {
        $this->checked = true;

        return !$this->ok;
    }

    #[Throws(ResultNotChecked::class)]
    final protected function assertValueReachable(): void
    {
        if (!$this->checked) {
            throw ResultNotChecked::valueBeforeCheck(static::class);
        }
        if (!$this->ok) {
            throw ResultNotChecked::valueOfErr(static::class);
        }
    }

    #[Throws(ResultNotChecked::class)]
    final protected function assertErrorReachable(): void
    {
        if (!$this->checked) {
            throw ResultNotChecked::errorBeforeCheck(static::class);
        }
        if ($this->ok) {
            throw ResultNotChecked::errorOfOk(static::class);
        }
    }
}
