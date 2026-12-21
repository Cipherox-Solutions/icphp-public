<?php

declare(strict_types=1);

namespace Fixture\UnmappedInput;

interface Mapper
{
    public function map(string $signature, mixed $source): mixed;
}

final readonly class Order
{
    public function __construct(public int $id)
    {
    }
}

final readonly class Controller
{
    public function __construct(private Mapper $mapper)
    {
    }

    public function raw(string $body): mixed
    {
        $id = $_GET['id']; // error
        $data = json_decode($body, true); // error
        $flags = json_decode($body, flags: JSON_THROW_ON_ERROR | JSON_OBJECT_AS_ARRAY); // error

        return [$id, $data, $flags, $_POST]; // error
    }

    public function mapped(string $body): mixed
    {
        $order = $this->mapper->map(Order::class, json_decode($body, true, flags: JSON_THROW_ON_ERROR));
        $query = $this->mapper->map(Order::class, $_GET);
        $object = json_decode($body, false, 512, JSON_THROW_ON_ERROR);

        return [$order, $query, $object, $_SERVER['REQUEST_METHOD'] ?? 'GET'];
    }
}
