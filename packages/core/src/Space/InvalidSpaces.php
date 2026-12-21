<?php

declare(strict_types=1);

namespace Icphp\Core\Space;

/** The spaces do not fit together: a missing manifest, an unknown or disabled dependency, or a cycle. */
final class InvalidSpaces extends \LogicException
{
}
