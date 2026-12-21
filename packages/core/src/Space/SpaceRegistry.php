<?php

declare(strict_types=1);

namespace Icphp\Core\Space;

use Icphp\Core\StringList;

/**
 * Every space of an app, checked at boot: each folder under `src/Spaces` has its manifest, every dependency exists
 * and is enabled, and there is no cycle. `ordered()` lists the enabled spaces dependencies first, ties by name,
 * which is the order migrations and seeds run in.
 */
final readonly class SpaceRegistry
{
    private function __construct(
        private SpaceDefinitionMap $spaces,
        private SpaceDefinitionList $ordered,
        private StringList $disabled,
    ) {
    }

    /** Finds `<directory>/<Folder>/<Folder>Space.php` for every folder; `$namespace` is the one of `<directory>`. */
    public static function discover(string $directory, string $namespace, StringList $disabled = new StringList()): self
    {
        $root = realpath($directory);
        if ($root === false || !is_dir($root)) {
            throw new InvalidSpaces(sprintf('Spaces directory "%s" does not exist.', $directory));
        }
        $folders = [];
        foreach (new \DirectoryIterator($root) as $entry) {
            if ($entry->isDir() && !$entry->isDot()) {
                $folders[] = $entry->getFilename();
            }
        }
        sort($folders);
        $spaces = [];
        foreach ($folders as $folder) {
            if (!is_file(sprintf('%s/%s/%sSpace.php', $root, $folder, $folder))) {
                throw new InvalidSpaces(sprintf(
                    'Space folder %s has no manifest: add %s/%sSpace.php with #[SpaceManifest(\'%s\')].',
                    $folder,
                    $folder,
                    $folder,
                    SpaceName::fromFolder($folder),
                ));
            }
            $spaces[] = SpaceDefinition::fromManifest(sprintf('%s\\%s\\%sSpace', trim($namespace, '\\'), $folder, $folder));
        }

        return self::of(new SpaceDefinitionList(...$spaces), $disabled);
    }

    /** Like discover(), with the disabled spaces read from a config file returning `['disabled' => ['name', ...]]`. */
    public static function fromConfig(string $directory, string $namespace, string $configFile): self
    {
        if (!is_file($configFile)) {
            throw new InvalidSpaces(sprintf('Spaces config "%s" does not exist.', $configFile));
        }
        $config = require $configFile;
        if (!is_array($config) || !array_key_exists('disabled', $config) || !is_array($config['disabled'])) {
            throw new InvalidSpaces(sprintf('%s must return an array with a "disabled" list of space names.', $configFile));
        }
        try {
            $disabled = StringList::fromIterable($config['disabled']);
        } catch (\TypeError $error) {
            throw new InvalidSpaces(sprintf('%s: "disabled" must list space names: %s', $configFile, $error->getMessage()), 0, $error);
        }

        return self::discover($directory, $namespace, $disabled);
    }

    public static function of(SpaceDefinitionList $spaces, StringList $disabled = new StringList()): self
    {
        $byName = new SpaceDefinitionMap();
        foreach ($spaces as $space) {
            if ($byName->has($space->name)) {
                throw new InvalidSpaces(sprintf('Space "%s" is declared twice: %s and %s.', $space->name, $byName->get($space->name)->manifest, $space->manifest));
            }
            $byName = $byName->with($space->name, $space);
        }
        foreach ($disabled as $name) {
            if (!$byName->has($name)) {
                throw new InvalidSpaces(sprintf('Cannot disable unknown space "%s"; the spaces are: %s.', $name, self::listNames($byName)));
            }
        }
        foreach ($byName as $space) {
            foreach ($space->dependsOn as $dependency) {
                if (!$byName->has($dependency)) {
                    throw new InvalidSpaces(sprintf('Space "%s" depends on unknown space "%s" (%s).', $space->name, $dependency, $space->manifest));
                }
                if (!$disabled->contains($space->name) && $disabled->contains($dependency)) {
                    throw new InvalidSpaces(sprintf('Space "%s" depends on "%s", which is disabled: enable it or disable "%s" too.', $space->name, $dependency, $space->name));
                }
            }
        }
        self::assertAcyclic($byName);

        return new self($byName, self::order($byName, $disabled), $disabled);
    }

    /** The enabled spaces, each after the spaces it depends on; independent spaces by name. */
    public function ordered(): SpaceDefinitionList
    {
        return $this->ordered;
    }

    /** The enabled space names in dependency order. */
    public function names(): StringList
    {
        $names = [];
        foreach ($this->ordered as $space) {
            $names[] = $space->name;
        }

        return new StringList(...$names);
    }

    public function has(string $name): bool
    {
        return $this->spaces->has($name);
    }

    public function isEnabled(string $name): bool
    {
        return $this->spaces->has($name) && !$this->disabled->contains($name);
    }

    public function get(string $name): SpaceDefinition
    {
        if (!$this->spaces->has($name)) {
            throw new InvalidSpaces(sprintf('Unknown space "%s"; the spaces are: %s.', $name, self::listNames($this->spaces)));
        }

        return $this->spaces->get($name);
    }

    private static function assertAcyclic(SpaceDefinitionMap $spaces): void
    {
        $done = new StringList();
        foreach ($spaces as $space) {
            $done = self::visit($spaces, $space->name, new StringList(), $done);
        }
    }

    /** Depth-first walk from `$name`; returns `$done` plus every space it finished, or throws on a cycle. */
    private static function visit(SpaceDefinitionMap $spaces, string $name, StringList $path, StringList $done): StringList
    {
        if ($done->contains($name)) {
            return $done;
        }
        if ($path->contains($name)) {
            $cycle = array_slice($path->toArray(), (int) array_search($name, $path->toArray(), true));
            throw new InvalidSpaces(sprintf('Spaces depend on each other in a cycle: %s.', implode(' -> ', [...$cycle, $name])));
        }
        foreach ($spaces->get($name)->dependsOn as $dependency) {
            $done = self::visit($spaces, $dependency, $path->with($name), $done);
        }

        return $done->with($name);
    }

    private static function order(SpaceDefinitionMap $spaces, StringList $disabled): SpaceDefinitionList
    {
        $remaining = [];
        foreach ($spaces as $space) {
            if (!$disabled->contains($space->name)) {
                $remaining[$space->name] = $space;
            }
        }
        ksort($remaining);
        $placed = [];
        $ordered = [];
        while ($remaining !== []) {
            foreach ($remaining as $name => $space) {
                if (array_diff($space->dependsOn->toArray(), $placed) === []) {
                    $ordered[] = $space;
                    $placed[] = $name;
                    unset($remaining[$name]);
                    continue 2;
                }
            }
            throw new \LogicException('Spaces passed the cycle check but cannot be ordered.');
        }

        return new SpaceDefinitionList(...$ordered);
    }

    private static function listNames(SpaceDefinitionMap $spaces): string
    {
        $names = $spaces->keys();
        sort($names);

        return implode(', ', $names);
    }
}
