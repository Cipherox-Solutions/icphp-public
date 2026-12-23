<?php

declare(strict_types=1);

namespace Icphp\RunFile\Target;

/** A step got no outcome: the target could not be reached or did not answer with an envelope. */
final class TargetFailed extends \RuntimeException
{
}
