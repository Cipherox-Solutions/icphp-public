<?php

declare(strict_types=1);

namespace Icphp\Rest;

use Icphp\Core\StringList;
use Icphp\Core\StringMap;

/** Error codes grouped by status, for the responses of one OpenAPI operation. */
final readonly class ErrorCodes
{
    public function __construct(private StringMap $byCode = new StringMap())
    {
    }

    public function with(int $status, string $code): self
    {
        return new self($this->byCode->with($code, (string) $status));
    }

    public function statuses(): StringList
    {
        $statuses = array_values(array_unique($this->byCode->values()));
        sort($statuses);

        return new StringList(...$statuses);
    }

    public function codes(string $status): StringList
    {
        $codes = [];
        foreach ($this->byCode as $code => $codeStatus) {
            if ($codeStatus === $status) {
                $codes[] = $code;
            }
        }

        return new StringList(...$codes);
    }
}
