<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;

/**
 * Runs each seeder once. Base seeders always run; others only when their context is asked for
 * (`--context=sample`). Order: space order first, then base before other contexts, then id.
 */
final readonly class Seeds
{
    public function __construct(private SeedCatalog $catalog, private SpaceOrder $order, private SeedLedger $ledger) {}

    /** Every seeder the contexts select, in run order. Unknown contexts fail, so typos never seed nothing. */
    #[Throws(SeedingFailed::class)]
    public function plan(StringList $contexts): PlannedSeedList
    {
        $known = $this->catalog->contexts();
        foreach ($contexts as $context) {
            if (!$known->contains($context)) {
                throw new \InvalidArgumentException(sprintf('Unknown seed context "%s"; known: %s.', $context, implode(', ', $known->toArray())));
            }
        }
        $selected = $this->catalog->definitions->filter(
            fn(SeedDefinition $definition): bool => ($definition->isBase() || $contexts->contains($definition->context))
                && $this->order->includes($definition->space),
        )->toArray();
        // includes() runs for every selected seeder, so a space missing from the order fails even for one seeder.
        $ranked = array_map(
            fn(SeedDefinition $definition): array => [[$this->order->position($definition->space), (int) !$definition->isBase(), $definition->id], $definition],
            $selected,
        );
        usort($ranked, static fn(array $a, array $b): int => $a[0] <=> $b[0]);

        $ran = $this->ledger->ran();
        $plan = new PlannedSeedList();
        foreach ($ranked as [, $definition]) {
            $plan = $plan->with(new PlannedSeed($definition, $ran->contains($definition->id)));
        }

        return $plan;
    }

    /** Runs what the plan has not done yet, in order; stops at the first failure. */
    #[Throws(SeedingFailed::class)]
    public function run(StringList $contexts): SeedReport
    {
        $ran = new StringList();
        $skipped = new StringList();
        foreach ($this->plan($contexts) as $planned) {
            if ($planned->done) {
                $skipped = $skipped->with($planned->definition->id);
                continue;
            }
            $this->ledger->run($planned->definition);
            $ran = $ran->with($planned->definition->id);
        }

        return new SeedReport($ran, $skipped);
    }

    public function catalog(): SeedCatalog
    {
        return $this->catalog;
    }
}
