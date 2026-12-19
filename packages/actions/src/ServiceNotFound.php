<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Psr\Container\NotFoundExceptionInterface;

final class ServiceNotFound extends \LogicException implements NotFoundExceptionInterface
{
}
