<?php

declare(strict_types=1);

namespace Icphp\Core\Check;

use Icphp\Core\IcphpException;

/** PHPStan could not run or printed something unreadable. */
final class PhpstanFailed extends IcphpException
{
}
