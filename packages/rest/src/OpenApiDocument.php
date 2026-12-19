<?php

declare(strict_types=1);

namespace Icphp\Rest;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\ActionDefinitionList;
use Icphp\Actions\ErrorCase;
use Icphp\Actions\Normalizer;
use Icphp\Actions\Schema\JsonSchema;
use Icphp\Actions\Schema\TypeSchemas;
use Icphp\Core\StringList;

/** OpenAPI 3.1 for the REST surface, built from the same types the pipeline validates against. */
final readonly class OpenApiDocument implements \JsonSerializable
{
    private function __construct(private \stdClass $document)
    {
    }

    public static function of(Rest $rest, ActionDefinitionList $actions, string $title, string $version): self
    {
        $document = new \stdClass();
        $document->openapi = '3.1.0';
        $document->info = (object) ['title' => $title, 'version' => $version];
        $document->paths = new \stdClass();
        foreach ($actions as $action) {
            $item = new \stdClass();
            $item->{strtolower($rest->method($action))} = self::operation($action);
            $document->paths->{$rest->path($action)} = $item;
        }
        $document->components = (object) ['schemas' => (object) ['Effect' => self::effectSchema()]];

        return new self($document);
    }

    #[\Override]
    public function jsonSerialize(): mixed
    {
        return Normalizer::normalize($this->document);
    }

    public function toJson(): string
    {
        return Normalizer::toJson($this->document, pretty: true);
    }

    private static function operation(ActionDefinition $action): \stdClass
    {
        $operation = new \stdClass();
        $operation->operationId = $action->name->camel();
        $operation->tags = [$action->name->space];
        if ($action->description !== '') {
            $operation->summary = $action->description;
        }
        $operation->{'x-icphp-action'} = $action->name->id();
        $operation->{'x-icphp-access'} = $action->isPublic ? 'public' : ($action->permission ?? 'none');
        $input = JsonSchema::forInput($action);
        if ($action->reads) {
            $parameters = [];
            foreach ($input->properties() as $name => $property) {
                $parameters[] = (object) ['name' => $name, 'in' => 'query', 'required' => $property->required, 'schema' => $property->schema];
            }
            $operation->parameters = $parameters;
        } elseif ($action->inputClass !== null) {
            $operation->requestBody = (object) [
                'required' => true,
                'content' => (object) ['application/json' => (object) ['schema' => $input]],
            ];
        }
        $responses = new \stdClass();
        $responses->{'200'} = self::response('Ok.', self::okEnvelope(JsonSchema::forOutput($action)));
        $errors = new ErrorCodes();
        $errorClass = TypeSchemas::errorClass($action);
        if ($errorClass !== '') {
            foreach (ErrorCase::allOf($errorClass) as $case) {
                $errors = $errors->with($case->status, $case->code);
            }
        }
        $errors = $errors->with(422, 'invalid_input');
        if (!$action->isPublic) {
            $errors = $errors->with(401, 'unauthenticated')->with(403, 'forbidden');
        }
        if (!$action->reads) {
            $errors = $errors->with(400, 'malformed_request');
        }
        foreach ($errors->statuses() as $status) {
            $codes = $errors->codes($status);
            $responses->{$status} = self::response(implode(', ', $codes->toArray()), self::errorEnvelope($codes));
        }
        $operation->responses = $responses;

        return $operation;
    }

    private static function response(string $description, \stdClass $schema): \stdClass
    {
        return (object) ['description' => $description, 'content' => (object) ['application/json' => (object) ['schema' => $schema]]];
    }

    private static function okEnvelope(JsonSchema $value): \stdClass
    {
        return (object) [
            'type' => 'object',
            'required' => ['ok', 'status', 'value', 'effects'],
            'properties' => (object) [
                'ok' => (object) ['const' => true],
                'status' => (object) ['type' => 'integer'],
                'value' => $value,
                'effects' => (object) ['type' => 'array', 'items' => (object) ['$ref' => '#/components/schemas/Effect']],
            ],
        ];
    }

    private static function errorEnvelope(StringList $codes): \stdClass
    {
        return (object) [
            'type' => 'object',
            'required' => ['ok', 'status', 'error', 'effects'],
            'properties' => (object) [
                'ok' => (object) ['const' => false],
                'status' => (object) ['type' => 'integer'],
                'error' => (object) [
                    'type' => 'object',
                    'required' => ['code'],
                    'properties' => (object) ['code' => (object) ['enum' => $codes], 'details' => new \stdClass()],
                ],
                'errors' => (object) ['type' => 'object', 'additionalProperties' => (object) ['type' => 'array', 'items' => (object) ['type' => 'string']]],
                'effects' => (object) ['type' => 'array', 'items' => (object) ['$ref' => '#/components/schemas/Effect']],
            ],
        ];
    }

    private static function effectSchema(): \stdClass
    {
        return (object) [
            'type' => 'object',
            'required' => ['type'],
            'properties' => (object) ['type' => (object) ['enum' => ['redirect', 'toast', 'reload', 'emit']]],
        ];
    }
}
