<?php

declare(strict_types=1);

namespace Icphp\Actions\Schema;

final readonly class PropertySchema
{
    public function __construct(public string $name, public JsonSchema $schema, public bool $required)
    {
    }
}
