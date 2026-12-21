<?php

declare(strict_types=1);

namespace Icphp\Core\Attribute;

use Icphp\Core\Space\SpaceName;

/**
 * Marks a space's manifest: one class per space, `src/Spaces/<Folder>/<Folder>Space.php`, named after its folder
 * (`OrderHistory` is "order-history"). Its #[DependsOn] attributes list the spaces its code may use.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class SpaceManifest
{
    public function __construct(public string $name)
    {
        SpaceName::assertValid($name, '#[SpaceManifest]');
    }
}
