<?php

declare(strict_types=1);

namespace Fixture\Finality;

use Icphp\Core\Attribute\Open;

final class Closed
{
}

abstract class Base
{
}

#[Open]
class Extendable
{
}

class Plain
{
}

interface Contract
{
}

trait Helper
{
}

enum Suit
{
    case Hearts;
}

function make(): object
{
    return new class () {
    };
}
