<?php

declare(strict_types=1);

namespace Icphp\Actions\Effect;

use Icphp\Actions\Normalizer;

/** A named client event, for example "cart.updated", with an optional DTO as its detail. */
final readonly class Emit implements Effect
{
    public function __construct(public string $event, public ?object $detail = null)
    {
        if (preg_match('/^[a-z][a-z0-9]*([.:-][a-z0-9]+)*$/', $event) !== 1) {
            throw new \InvalidArgumentException(sprintf('Event name "%s" must be lowercase, for example "cart.updated".', $event));
        }
    }

    #[\Override]
    public function type(): string
    {
        return 'emit';
    }

    #[\Override]
    public function jsonSerialize(): mixed
    {
        return ['type' => $this->type(), 'event' => $this->event, 'detail' => Normalizer::normalize($this->detail)];
    }
}
