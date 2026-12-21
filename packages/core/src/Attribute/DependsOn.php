<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

use Icphp\Core\Space\SpaceName;

/** On a space manifest: this space uses the named space, which therefore boots, migrates and seeds first. */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class DependsOn
{
    public function __construct(public string $space)
    {
        SpaceName::assertValid($space, '#[DependsOn]');
    }
}
