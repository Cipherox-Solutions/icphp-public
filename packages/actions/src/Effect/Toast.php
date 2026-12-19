<?php

declare(strict_types=1);

namespace Icphp\Actions\Effect;

final readonly class Toast implements Effect
{
    public function __construct(public string $message, public ToastLevel $level = ToastLevel::Info)
    {
        if ($message === '') {
            throw new \InvalidArgumentException('A toast needs a message.');
        }
    }

    #[\Override]
    public function type(): string
    {
        return 'toast';
    }

    #[\Override]
    public function jsonSerialize(): mixed
    {
        return ['type' => $this->type(), 'message' => $this->message, 'level' => $this->level->value];
    }
}
