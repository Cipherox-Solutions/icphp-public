<?php

declare(strict_types=1);

namespace Icphp\Core;

/** Base of the checked exceptions icphp/core throws: callers declare them in #[Throws]. */
abstract class IcphpException extends \RuntimeException
{
}
