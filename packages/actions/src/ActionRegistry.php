<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\Space\SpaceName;
use Icphp\Core\Space\SpaceRegistry;
use Icphp\Core\StringList;

/** Every action in the app, by id. Built once per process; surfaces read it, never the attributes. */
final readonly class ActionRegistry
{
    private ActionDefinitionMap $actions;

    public function __construct(ActionDefinition ...$actions)
    {
        $map = new ActionDefinitionMap();
        foreach ($actions as $action) {
            $id = $action->name->id();
            if ($map->has($id)) {
                throw InvalidAction::because($action->class, sprintf('its name "%s" is already used by %s.', $id, $map->get($id)->class));
            }
            $map = $map->with($id, $action);
        }
        $this->actions = $map;
    }

    public static function fromClasses(StringList $classes): self
    {
        $actions = [];
        foreach ($classes as $class) {
            $actions[] = ActionReader::read($class);
        }

        return new self(...$actions);
    }

    /** Discovers the actions in a PSR-4 directory; reads the cache file when it exists and writes it when not. */
    #[Throws(ActionCacheError::class)]
    public static function discover(string $directory, string $namespace, ?string $cacheFile = null): self
    {
        if ($cacheFile !== null && is_file($cacheFile)) {
            return self::fromClasses(RegistryCache::read($cacheFile));
        }
        $classes = ActionDiscovery::scan($directory, $namespace);
        if ($cacheFile !== null) {
            RegistryCache::write($cacheFile, $classes);
        }

        return self::fromClasses($classes);
    }

    /** Keeps the actions of enabled spaces; an action in a space without a manifest fails. */
    public function forSpaces(SpaceRegistry $spaces): self
    {
        $kept = [];
        foreach ($this->actions as $action) {
            $space = $action->name->space;
            if (!$spaces->has($space)) {
                throw InvalidAction::because($action->class, sprintf(
                    'its space "%s" has no manifest: add Spaces/%2$s/%2$sSpace.php with #[SpaceManifest(\'%1$s\')].',
                    $space,
                    SpaceName::toFolder($space),
                ));
            }
            if ($spaces->isEnabled($space)) {
                $kept[] = $action;
            }
        }

        return new self(...$kept);
    }

    public function has(string $id): bool
    {
        return $this->actions->has($id);
    }

    public function get(string $id): ActionDefinition
    {
        if (!$this->actions->has($id)) {
            throw new UnknownAction(sprintf('No action "%s".', $id));
        }

        return $this->actions->get($id);
    }

    public function all(): ActionDefinitionList
    {
        return ActionDefinitionList::fromIterable($this->actions->values());
    }

    /** The actions a surface serves, for example exposedTo(Rest::class). */
    public function exposedTo(string $surfaceClass): ActionDefinitionList
    {
        if (!is_a($surfaceClass, Surface::class, true)) {
            throw new \InvalidArgumentException(sprintf('%s is not a Surface class.', $surfaceClass));
        }

        return $this->all()->filter(static fn (ActionDefinition $action): bool => $action->isExposedTo($surfaceClass));
    }

    public function permissions(): PermissionCatalog
    {
        return PermissionCatalog::of($this->all());
    }
}
