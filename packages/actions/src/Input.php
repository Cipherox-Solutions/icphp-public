<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringMap;

/** Raw input from a surface, before validation: decoded JSON, or text values from a command line or query string. */
final readonly class Input
{
    private function __construct(public mixed $values, public bool $isText)
    {
    }

    public static function none(): self
    {
        return new self(null, false);
    }

    /** Decoded JSON: objects as arrays, as json_decode(..., true) returns them. */
    public static function fromValues(mixed $values): self
    {
        return new self($values, false);
    }

    #[Throws(\JsonException::class)]
    public static function fromJson(string $json): self
    {
        return new self(trim($json) === '' ? null : json_decode($json, true, 512, \JSON_THROW_ON_ERROR), false);
    }

    /** Strings from a command line or a query string; "42" becomes 42 where the DTO wants an int. */
    public static function fromText(StringMap $values): self
    {
        return new self($values->toArray(), true);
    }

    public function isEmpty(): bool
    {
        return $this->values === null || $this->values === [];
    }
}
