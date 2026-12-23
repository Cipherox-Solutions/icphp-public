<?php

declare(strict_types=1);

namespace Icphp\RunFile;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\ActionDefinitionList;
use Icphp\Actions\Normalizer;
use Icphp\Actions\Schema\JsonSchema;

/**
 * The JSON Schema (draft 2020-12) of a run file, for editors: each step's `input` is the action's input schema
 * (JsonSchema::forInput, the one REST and MCP use), dispatched on `action`. Two relaxations, both re-checked by the
 * Pipeline when the file runs: a `${var}` may stand for any non-string value, and top-level input fields are not
 * required, since `defaults` may supply them.
 */
final readonly class RunFileSchema implements \JsonSerializable
{
    private const string VARIABLE = '#/$defs/variable';

    private function __construct(private \stdClass $schema)
    {
    }

    public static function of(ActionDefinitionList $actions): self
    {
        $definitions = new \stdClass();
        $definitions->variable = self::object(...[
            'type' => 'string',
            'pattern' => '^\$\{' . RunFileReader::NAME_PATTERN . '\}$',
            'description' => 'A variable from vars; it keeps the variable\'s type.',
        ]);
        $ids = [];
        $dispatch = [];
        $defaults = new \stdClass();
        foreach ($actions as $action) {
            $id = $action->name->id();
            $ids[] = $id;
            $definitions->{$id} = self::input($action);
            $defaults->{$id} = self::object(...['$ref' => self::reference($id)]);
            $dispatch[] = self::object(...[
                'if' => self::object(...['properties' => self::object(...['action' => self::object(...['const' => $id])]), 'required' => ['action']]),
                'then' => self::object(...['properties' => self::object(...['input' => self::object(...['$ref' => self::reference($id)])])]),
            ]);
        }
        $definitions->step = self::object(...[
            'type' => 'object',
            'required' => ['action'],
            'additionalProperties' => false,
            'properties' => self::object(...[
                'action' => self::object(...['enum' => $ids, 'description' => 'The action id, <space>.<name>.']),
                'name' => self::object(...['type' => 'string', 'description' => 'A label for the report.']),
                'input' => self::object(...['type' => 'object']),
            ]),
            'allOf' => $dispatch,
        ]);

        return new self(self::object(...[
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'title' => 'icphp run file',
            'type' => 'object',
            'required' => ['steps'],
            'additionalProperties' => false,
            'properties' => self::object(...[
                'version' => self::object(...['const' => RunFileReader::VERSION]),
                'vars' => self::object(...[
                    'type' => 'object',
                    'propertyNames' => self::object(...['pattern' => '^' . RunFileReader::NAME_PATTERN . '$']),
                    'description' => 'Variables for ${name} placeholders; bin/console run --var name=value overrides one.',
                ]),
                'defaults' => self::object(...[
                    'type' => 'object',
                    'additionalProperties' => false,
                    'properties' => $defaults,
                    'description' => 'Input fields merged under every step of that action.',
                ]),
                'steps' => self::object(...['type' => 'array', 'minItems' => 1, 'items' => self::object(...['$ref' => '#/$defs/step'])]),
            ]),
            '$defs' => $definitions,
        ]));
    }

    #[\Override]
    public function jsonSerialize(): mixed
    {
        return Normalizer::normalize($this->schema);
    }

    public function toJson(): string
    {
        return Normalizer::toJson($this->schema, pretty: true);
    }

    private static function input(ActionDefinition $action): \stdClass
    {
        try {
            $schema = json_decode(JsonSchema::forInput($action)->toJson(), false, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new \LogicException(sprintf('The input schema of %s is not valid JSON.', $action->name->id()), 0, $error);
        }
        if (!$schema instanceof \stdClass) {
            throw new \LogicException(sprintf('The input schema of %s is not an object.', $action->name->id()));
        }
        $schema = self::object(...array_diff_key(get_object_vars($schema), ['required' => true]));
        if ($action->description !== '') {
            $schema->description = $action->description;
        }

        return self::allowVariables($schema, wrap: false);
    }

    /** Lets a `${var}` stand for every value that is not already free text. */
    private static function allowVariables(\stdClass $schema, bool $wrap): \stdClass
    {
        $properties = $schema->properties ?? null;
        if ($properties instanceof \stdClass) {
            foreach (get_object_vars($properties) as $name => $property) {
                if ($property instanceof \stdClass) {
                    $properties->{$name} = self::allowVariables($property, wrap: true);
                }
            }
        }
        foreach (['items', 'additionalProperties'] as $keyword) {
            $inner = $schema->{$keyword} ?? null;
            if ($inner instanceof \stdClass) {
                $schema->{$keyword} = self::allowVariables($inner, wrap: true);
            }
        }
        $anyOf = $schema->anyOf ?? null;
        if (is_array($anyOf)) {
            $schema->anyOf = [...array_map(static fn (mixed $one): mixed => $one instanceof \stdClass ? self::allowVariables($one, wrap: false) : $one, $anyOf), self::object(...['$ref' => self::VARIABLE])];

            return $schema;
        }
        if (!$wrap || (($schema->type ?? null) === 'string' && !property_exists($schema, 'enum'))) {
            return $schema;
        }

        return self::object(...['anyOf' => [$schema, self::object(...['$ref' => self::VARIABLE])]]);
    }

    private static function reference(string $id): string
    {
        return '#/$defs/' . $id;
    }

    /**
     * A JSON object from named members; schema keywords are not data, so this stays local.
     */
    private static function object(mixed ...$members): \stdClass
    {
        $object = new \stdClass();
        foreach ($members as $key => $value) {
            $object->{$key} = $value;
        }

        return $object;
    }
}
