<?php

declare(strict_types=1);

namespace Fixture\ConstantSets;

final class Order
{
    public const string STATUS_OPEN = 'open'; // error
    public const string STATUS_PAID = 'paid';
    public const int PRIORITY_LOW = 1; // error
    public const int PRIORITY_HIGH = 2;
    public const int MAX_ITEMS = 50;
    public const int MAX_LINES = 20;
    public const string HEADER_CSRF = 'X-CSRF-Token';
    public const string HEADER_TRACE = 'X-Trace-Id';
    public const string VERSION_ORM = '^3.3';
    public const string VERSION_DBAL = '^4.2';
    public const int SIZE_ONE = 1;
    public const string NAME = 'order';

    public function label(string $status): string
    {
        return match ($status) { // error
            self::STATUS_OPEN => 'Open',
            self::STATUS_PAID => 'Paid',
            default => 'Unknown',
        };
    }

    public function weight(int $value): int
    {
        return match ($value) {
            self::MAX_ITEMS => 1,
            default => 0,
        };
    }

    public function compare(int $flags): int
    {
        return match ($flags) {
            JSON_THROW_ON_ERROR, JSON_PRETTY_PRINT => 1,
            \PHP_INT_MAX => 2,
            default => 0,
        };
    }
}

enum Status: string
{
    case Open = 'open';
    case Paid = 'paid';
    public const self DEFAULT = self::Open;

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Paid => 'Paid',
        };
    }
}

final class Switcher
{
    public function label(int $priority): string
    {
        switch ($priority) { // error
            case Order::PRIORITY_LOW:
                return 'low';
            case Order::PRIORITY_HIGH:
                return 'high';
            default:
                return 'other';
        }
    }
}
