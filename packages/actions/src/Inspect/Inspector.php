<?php

declare(strict_types=1);

namespace Icphp\Actions\Inspect;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Normalizer;
use Icphp\Actions\Schema\JsonSchema;
use Icphp\Core\Space\SpaceRegistry;

/**
 * What an app is made of, as JSON: its actions, permissions and spaces. One typed source for every adapter that
 * lets a person or an agent look at the app (the `permissions:list` command, the MCP dev tools).
 */
final readonly class Inspector
{
    public function __construct(private ActionRegistry $actions, private SpaceRegistry $spaces)
    {
    }

    public function actionsJson(): string
    {
        $byId = [];
        foreach ($this->actions->all() as $action) {
            $byId[$action->name->id()] = $this->describe($action);
        }
        ksort($byId);
        $actions = array_values($byId);
        $report = new \stdClass();
        $report->actions = $actions;

        return Normalizer::toJson($report, true);
    }

    public function permissionsJson(): string
    {
        return Normalizer::toJson(PermissionIndex::of($this->actions)->toObject(), true);
    }

    /** Enabled spaces in dependency order, each with the spaces it depends on and its actions. */
    public function spacesJson(): string
    {
        $spaces = [];
        foreach ($this->spaces->ordered() as $space) {
            $ids = [];
            foreach ($this->actions->all() as $action) {
                if ($action->name->space === $space->name) {
                    $ids[] = $action->name->id();
                }
            }
            sort($ids);
            $entry = new \stdClass();
            $entry->name = $space->name;
            $entry->dependsOn = $space->dependsOn;
            $entry->actions = $ids;
            $spaces[] = $entry;
        }
        $report = new \stdClass();
        $report->spaces = $spaces;

        return Normalizer::toJson($report, true);
    }

    private function describe(ActionDefinition $action): \stdClass
    {
        $input = new \stdClass();
        if ($action->inputClass !== null) {
            foreach (JsonSchema::forInput($action)->properties() as $property) {
                $input->{$property->name} = $property->schema->jsonSerialize();
            }
        }
        $entry = new \stdClass();
        $entry->id = $action->name->id();
        $entry->space = $action->name->space;
        $entry->description = $action->description;
        $entry->permission = $action->permission;
        $entry->public = $action->isPublic;
        $entry->reads = $action->reads;
        $entry->surfaces = $action->surfaces;
        $entry->input = $input;

        return $entry;
    }
}
