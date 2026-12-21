<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds\Ledger;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;
use Icphp\Infrastructure\Seeds\SeedDefinition;
use Icphp\Infrastructure\Seeds\SeedingFailed;
use Icphp\Infrastructure\Seeds\SeedLedger;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use MongoDB\Driver\Exception\Exception as MongoException;

/**
 * The ledger in a MongoDB collection, one document per seeder with the id as `_id` (unique by nature).
 * A standalone server has no transactions: the record is written right after the seeder succeeds, so a seeder
 * that fails half-way runs again next time and should write idempotently (upserts).
 */
final readonly class MongoSeedLedger implements SeedLedger
{
    public const string COLLECTION = 'icphp_seeds';

    public function __construct(private Collection $collection) {}

    #[\Override]
    #[Throws(SeedingFailed::class)]
    public function ran(): StringList
    {
        try {
            $ids = new StringList();
            foreach ($this->collection->find([], ['projection' => ['_id' => 1], 'sort' => ['_id' => 1]]) as $document) {
                $id = self::field($document, '_id');
                if (is_string($id)) {
                    $ids = $ids->with($id);
                }
            }

            return $ids;
        } catch (MongoException $error) {
            throw SeedingFailed::ledger('read ' . $this->collection->getCollectionName(), $error);
        }
    }

    #[\Override]
    #[Throws(SeedingFailed::class)]
    public function run(SeedDefinition $seed): void
    {
        try {
            $seed->seeder->run();
        } catch (\Throwable $error) {
            throw SeedingFailed::seeder($seed->id, $error);
        }
        try {
            $this->collection->insertOne(['_id' => $seed->id, 'context' => $seed->context, 'ranAt' => new UTCDateTime()]);
        } catch (MongoException $error) {
            throw SeedingFailed::ledger('record ' . $seed->id, $error);
        }
    }

    private static function field(mixed $document, string $name): mixed
    {
        if (is_array($document)) {
            return $document[$name] ?? null;
        }
        if ($document instanceof \ArrayAccess) {
            return $document[$name] ?? null;
        }

        return null;
    }
}
