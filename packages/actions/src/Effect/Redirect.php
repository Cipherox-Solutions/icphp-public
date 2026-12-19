<?php

declare(strict_types=1);

namespace Icphp\Actions\Effect;

final readonly class Redirect implements Effect
{
    public function __construct(public string $url)
    {
        if ($url === '') {
            throw new \InvalidArgumentException('A redirect needs a URL.');
        }
    }

    #[\Override]
    public function type(): string
    {
        return 'redirect';
    }

    #[\Override]
    public function jsonSerialize(): mixed
    {
        return ['type' => $this->type(), 'url' => $this->url];
    }
}
