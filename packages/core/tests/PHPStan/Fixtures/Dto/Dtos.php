<?php

declare(strict_types=1);

namespace Fixture\Billing\Dto;

final readonly class Good
{
    public function __construct(public int $amount)
    {
    }
}

final class NotReadonly
{
}

readonly class NotFinal
{
}

interface Marker
{
}

enum Kind
{
    case A;
}
