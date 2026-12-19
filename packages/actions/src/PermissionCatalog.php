<?php

declare(strict_types=1);

namespace Icphp\Actions;

use Icphp\Core\StringList;

/** Every permission the actions use, grouped by space, ready to assign to roles. */
final readonly class PermissionCatalog
{
    private function __construct(private StringListMap $bySpace)
    {
    }

    public static function of(ActionDefinitionList $actions): self
    {
        $bySpace = [];
        foreach ($actions as $action) {
            if ($action->permission !== null) {
                $bySpace[$action->name->space][$action->permission] = true;
            }
        }
        ksort($bySpace);
        $map = new StringListMap();
        foreach ($bySpace as $space => $permissions) {
            $names = array_keys($permissions);
            sort($names);
            $map = $map->with($space, new StringList(...$names));
        }

        return new self($map);
    }

    public function spaces(): StringList
    {
        return new StringList(...$this->bySpace->keys());
    }

    public function forSpace(string $space): StringList
    {
        return $this->bySpace->get($space, new StringList());
    }

    public function all(): StringList
    {
        $all = new StringList();
        foreach ($this->bySpace as $permissions) {
            $all = $all->withAll($permissions);
        }

        return $all;
    }
}
