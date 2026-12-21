<?php

declare(strict_types=1);

namespace Fixture\Pure;

use Icphp\Core\Attribute\Pure;

final readonly class Vector
{
    #[Pure]
    public function __construct(public int $x, public int $y)
    {
    }

    #[Pure]
    public function plus(self $other): self
    {
        return new self($this->x + $other->x, $this->y + $other->y);
    }

    #[Pure]
    public function length(): float
    {
        return sqrt($this->x ** 2 + $this->y ** 2) + $this->scale();
    }

    #[Pure]
    public function logged(): int
    {
        echo 'x'; // error

        return $this->x + $this->unknown(); // error
    }

    #[Pure]
    public function written(): int
    {
        file_put_contents('/tmp/x', 'y'); // error

        return $this->x;
    }

    public function unmarked(): int
    {
        echo 'fine';

        return $this->x;
    }

    #[Pure]
    private function scale(): float
    {
        return 1.0;
    }

    private function unknown(): int
    {
        echo 'side';

        return 1;
    }
}

final class Point
{
    public function __construct(public int $x)
    {
    }
}

#[Pure]
function doubled(int $value): int
{
    return $value * 2;
}

#[Pure]
function moved(Point $point): Point
{
    $point->x = 3; // error

    return new Point(4); // error
}
