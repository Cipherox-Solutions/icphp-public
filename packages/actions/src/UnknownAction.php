<?php

declare(strict_types=1);

namespace Icphp\Actions;

/** An action id that is not in the registry: check has() first. */
final class UnknownAction extends \LogicException
{
}
