<?php

declare(strict_types=1);

namespace Icphp\Actions\Attribute;

use Icphp\Core\StringList;

/** The surfaces that serve the action: Surface classes such as Rest::class, or All::class for every installed one. */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Expose
{
    public StringList $surfaces;

    public function __construct(string ...$surfaces)
    {
        if ($surfaces === []) {
            throw new \InvalidArgumentException('#[Expose] needs at least one surface, for example #[Expose(Rest::class)] or #[Expose(All::class)].');
        }
        foreach ($surfaces as $surface) {
            if (trim($surface) === '') {
                throw new \InvalidArgumentException('#[Expose] surface names must not be empty.');
            }
        }
        $this->surfaces = new StringList(...array_values($surfaces));
    }
}
