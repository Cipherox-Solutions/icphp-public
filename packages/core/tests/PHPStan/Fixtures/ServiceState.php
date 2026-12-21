<?php

declare(strict_types=1);

namespace Fixture\ServiceState;

interface OrderRepository
{
    public function find(int $id): ?string;
}

final class OrderService
{
    private ?string $current = null;
    private array $seen = [];
    private int $count = 0;

    public function __construct(private OrderRepository $orders)
    {
        $this->count = 0;
    }

    public function load(int $id): ?string
    {
        $this->current = $this->orders->find($id); // error
        $this->seen[] = $id; // error
        $this->count++; // error
        $this->count += 2;

        return $this->current;
    }
}

final readonly class ReadonlyService
{
    public function __construct(private OrderRepository $orders)
    {
    }

    public function load(int $id): ?string
    {
        return $this->orders->find($id);
    }
}

final class Basket
{
    private int $total = 0;

    public function __construct(int $start)
    {
        $this->total = $start;
    }

    public function add(int $amount): void
    {
        $this->total += $amount;
    }
}

#[\Icphp\Core\Attribute\Mutable]
final class Collector
{
    private array $items = [];

    public function __construct(private OrderRepository $orders)
    {
    }

    public function add(int $id): void
    {
        $this->items[] = $this->orders->find($id);
    }
}
