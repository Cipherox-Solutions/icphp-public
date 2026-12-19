<?php

declare(strict_types=1);

namespace Icphp\Actions\Effect;

final readonly class Reload implements Effect
{
    #[\Override]
    public function type(): string
    {
        return 'reload';
    }

    #[\Override]
    public function jsonSerialize(): mixed
    {
        return ['type' => $this->type()];
    }
}
