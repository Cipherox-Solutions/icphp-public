<?php

declare(strict_types=1);

namespace Icphp\Actions\Schema;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\Normalizer;

/** A JSON Schema (draft 2020-12) built from DTO types; REST uses it in OpenAPI, MCP as a tool's input schema. */
final readonly class JsonSchema implements \JsonSerializable
{
    private function __construct(private \stdClass $schema)
    {
    }

    /** The schema of an action's input DTO; an action without input takes an empty object. */
    public static function forInput(ActionDefinition $action): self
    {
        if ($action->inputClass === null) {
            $schema = new \stdClass();
            $schema->type = 'object';
            $schema->properties = new \stdClass();
            $schema->additionalProperties = false;

            return new self($schema);
        }

        return self::forClass($action->inputClass);
    }

    /** The schema of what an ok call returns: a Result's value, or the declared return type. */
    public static function forOutput(ActionDefinition $action): self
    {
        $type = TypeSchemas::outputType($action);

        return new self($type === null ? self::nullSchema() : new TypeSchemas()->ofType($type));
    }

    public static function forClass(string $class): self
    {
        return new self(new TypeSchemas()->ofClass($class));
    }

    /** Object properties of the schema, empty when it is not an object schema. */
    public function properties(): PropertySchemaMap
    {
        $map = new PropertySchemaMap();
        $properties = $this->schema->properties ?? null;
        if (!$properties instanceof \stdClass) {
            return $map;
        }
        $required = is_array($this->schema->required ?? null) ? $this->schema->required : [];
        foreach (get_object_vars($properties) as $key => $schema) {
            $name = (string) $key;
            if ($schema instanceof \stdClass) {
                $map = $map->with($name, new PropertySchema($name, new self($schema), in_array($name, $required, true)));
            }
        }

        return $map;
    }

    /** "integer", "string", "number", "boolean", "array" or "object"; empty for a union. */
    public function type(): string
    {
        $type = $this->schema->type ?? null;
        if (is_string($type)) {
            return $type;
        }
        if (is_array($type)) {
            $types = array_values(array_filter($type, static fn (mixed $one): bool => $one !== 'null'));

            return count($types) === 1 && is_string($types[0]) ? $types[0] : '';
        }

        return '';
    }

    public function description(): string
    {
        $description = $this->schema->description ?? null;

        return is_string($description) ? $description : '';
    }

    #[\Override]
    public function jsonSerialize(): mixed
    {
        return Normalizer::normalize($this->schema);
    }

    public function toJson(): string
    {
        return Normalizer::toJson($this->schema);
    }

    private static function nullSchema(): \stdClass
    {
        $schema = new \stdClass();
        $schema->type = 'null';

        return $schema;
    }
}
