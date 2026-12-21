<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds;

use Icphp\Core\StringList;
use Icphp\Infrastructure\Seeds\Attribute\Seed;

/** Every seeder of the app, read from their #[Seed] attributes. Ids must be unique. */
final readonly class SeedCatalog
{
    private function __construct(public SeedDefinitionList $definitions) {}

    public static function of(Seeder ...$seeders): self
    {
        $definitions = new SeedDefinitionList();
        $ids = new StringList();
        foreach ($seeders as $seeder) {
            $definition = self::read($seeder);
            if ($ids->contains($definition->id)) {
                throw new \InvalidArgumentException(sprintf('Two seeders share the id "%s"; give one another #[Seed] name.', $definition->id));
            }
            $ids = $ids->with($definition->id);
            $definitions = $definitions->with($definition);
        }

        return new self($definitions);
    }

    /** `base` plus every context a seeder declares, sorted. */
    public function contexts(): StringList
    {
        $contexts = [Seed::BASE];
        foreach ($this->definitions as $definition) {
            $contexts[] = $definition->context;
        }
        $contexts = array_values(array_unique($contexts));
        sort($contexts);

        return new StringList(...$contexts);
    }

    private static function read(Seeder $seeder): SeedDefinition
    {
        $attributes = new \ReflectionObject($seeder)->getAttributes(Seed::class);
        if ($attributes === []) {
            throw new \InvalidArgumentException(sprintf('%s implements Seeder but has no #[Seed] attribute.', $seeder::class));
        }
        $seed = $attributes[0]->newInstance();

        return new SeedDefinition($seed->id(), $seed->space, $seed->context, $seeder);
    }
}
