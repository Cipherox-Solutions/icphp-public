<?php

declare(strict_types=1);

namespace Icphp\Actions\Attribute;

/** Marks a final class with one typed __invoke() as an action; the description shows on every surface. */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Action
{
    public function __construct(public string $description = '')
    {
    }
}
