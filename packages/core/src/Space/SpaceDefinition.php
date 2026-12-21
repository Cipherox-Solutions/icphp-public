<?php

declare(strict_types=1);

namespace Icphp\Core\Space;

use Icphp\Core\Attribute\DependsOn;
use Icphp\Core\Attribute\SpaceManifest;
use Icphp\Core\StringList;

/** One space: its name, its manifest class, its folder under `src/Spaces` and the spaces it depends on. */
final readonly class SpaceDefinition
{
    public function __construct(
        public string $name,
        public string $manifest,
        public string $folder,
        public StringList $dependsOn,
    ) {
        SpaceName::assertValid($name, 'Space');
    }

    /** Reads the #[SpaceManifest] and #[DependsOn] attributes of a manifest class. */
    public static function fromManifest(string $class): self
    {
        if (!class_exists($class)) {
            throw new InvalidSpaces(sprintf('Space manifest %s does not exist.', $class));
        }
        $reflection = new \ReflectionClass($class);
        $manifest = ($reflection->getAttributes(SpaceManifest::class)[0] ?? null)?->newInstance();
        if (!$manifest instanceof SpaceManifest) {
            throw new InvalidSpaces(sprintf('%s needs #[SpaceManifest(\'name\')].', $class));
        }
        $folder = $reflection->getShortName();
        if (!str_ends_with($folder, 'Space') || $folder === 'Space') {
            throw new InvalidSpaces(sprintf('Space manifest %s must be named <Folder>Space.', $class));
        }
        $folder = substr($folder, 0, -strlen('Space'));
        if (SpaceName::fromFolder($folder) !== $manifest->name) {
            throw new InvalidSpaces(sprintf('%s names its space "%s", but its folder %s makes it "%s".', $class, $manifest->name, $folder, SpaceName::fromFolder($folder)));
        }
        $dependsOn = [];
        foreach ($reflection->getAttributes(DependsOn::class) as $attribute) {
            $dependsOn[] = $attribute->newInstance()->space;
        }

        return new self($manifest->name, $class, $folder, new StringList(...$dependsOn));
    }
}
