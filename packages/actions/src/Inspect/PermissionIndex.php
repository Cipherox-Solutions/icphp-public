<?php

declare(strict_types=1);

namespace Icphp\Actions\Inspect;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\StringListMap;
use Icphp\Core\StringList;

/** Every permission with the ids of the actions that need it, then the ids of the #[PublicAccess] actions. Sorted. */
final readonly class PermissionIndex
{
    public function __construct(public StringListMap $permissions, public StringList $public)
    {
    }

    public static function of(ActionRegistry $registry): self
    {
        $byPermission = [];
        $public = [];
        foreach ($registry->all() as $action) {
            if ($action->isPublic) {
                $public[] = $action->name->id();
            }
            if ($action->permission !== null) {
                $byPermission[$action->permission][] = $action->name->id();
            }
        }
        ksort($byPermission);
        sort($public);
        $map = new StringListMap();
        foreach ($byPermission as $permission => $ids) {
            sort($ids);
            $map = $map->with($permission, new StringList(...$ids));
        }

        return new self($map, new StringList(...$public));
    }

    public function toObject(): \stdClass
    {
        $permissions = new \stdClass();
        foreach ($this->permissions as $permission => $ids) {
            $permissions->{$permission} = $ids;
        }
        $index = new \stdClass();
        $index->permissions = $permissions;
        $index->public = $this->public;

        return $index;
    }
}
