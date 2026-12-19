<?php

declare(strict_types=1);

namespace Fixture\Throws;

use Icphp\Core\Attribute\Throws;

final class Boom extends \Icphp\Core\IcphpException
{
}

final class Service
{
    #[Throws(Boom::class)]
    public function __construct(bool $fail)
    {
        if ($fail) {
            throw new Boom();
        }
    }

    #[Throws(Boom::class)]
    public function risky(): void
    {
        throw new Boom();
    }

    #[Throws(Boom::class)]
    public static function riskyStatic(): void
    {
        throw new Boom();
    }

    public function undeclared(): void
    {
        throw new Boom();
    }

    public function callsRisky(): void
    {
        $this->risky();
    }

    public function callsRiskyStatic(): void
    {
        self::riskyStatic();
    }

    public function constructs(): self
    {
        return new self(true);
    }

    #[Throws(Boom::class)]
    public function declares(): void
    {
        $this->risky();
    }

    public function catches(): void
    {
        try {
            $this->risky();
        } catch (Boom) {
        }
    }

    public function unchecked(): void
    {
        throw new \LogicException('not checked');
    }
}

#[Throws(Boom::class)]
function riskyFunction(): void
{
    throw new Boom();
}

function callsRiskyFunction(): void
{
    riskyFunction();
}
