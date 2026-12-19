<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

/** The class may be extended: it stays non-final and watch never makes it final. */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Open
{
}
