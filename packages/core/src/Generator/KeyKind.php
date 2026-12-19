<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

enum KeyKind
{
    case String;
    case Int;
    case BackedEnum;
    case Stringable;
}
