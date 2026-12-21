<?php

declare(strict_types=1);

namespace Fixture\TupleReturns;

final class ParseError
{
}

final class Parser
{
    public function parse(string $input): array
    {
        if ($input === '') {
            return [null, new ParseError()]; // error
        }
        try {
            return [(int) $input, null]; // error
        } catch (\Throwable $e) {
            return [null, $e]; // error
        }
    }

    public function pair(): array
    {
        return [1, 2];
    }

    public function range(int $from, int $to): array
    {
        return [$from, $to];
    }

    public function keyed(): array
    {
        return ['value' => 1, 'error' => null];
    }
}
