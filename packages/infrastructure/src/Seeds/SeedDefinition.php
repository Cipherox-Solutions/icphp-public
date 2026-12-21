<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds;

/** One seeder with the metadata read from its #[Seed] attribute. */
final readonly class SeedDefinition
{
    public function __construct(
        public string $id,
        public string $space,
        public string $context,
        public Seeder $seeder,
    ) {}

    public function isBase(): bool
    {
        return $this->context === Attribute\Seed::BASE;
    }
}
