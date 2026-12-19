<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Psr\Container\ContainerExceptionInterface;

final class ServiceNotBuilt extends \LogicException implements ContainerExceptionInterface
{
}
