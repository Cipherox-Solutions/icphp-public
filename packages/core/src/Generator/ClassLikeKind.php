<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

enum ClassLikeKind
{
    case ClassKind;
    case InterfaceKind;
    case TraitKind;
    case EnumKind;
}
