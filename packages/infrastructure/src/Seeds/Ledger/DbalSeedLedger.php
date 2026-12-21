<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds\Ledger;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;
use Icphp\Infrastructure\Seeds\SeedDefinition;
use Icphp\Infrastructure\Seeds\SeedingFailed;
use Icphp\Infrastructure\Seeds\SeedLedger;

/**
 * The ledger in a SQL table through Doctrine DBAL (Doctrine ORM projects pass the EntityManager's connection).
 * The seeder and its row share one transaction; the table is created outside it, because MySQL commits on DDL.
 */
final readonly class DbalSeedLedger implements SeedLedger
{
    public const string TABLE = 'icphp_seeds';

    public function __construct(private Connection $connection, private string $table = self::TABLE) {}

    #[\Override]
    #[Throws(SeedingFailed::class)]
    public function ran(): StringList
    {
        try {
            $this->ensureTable();
            $ids = $this->connection->fetchFirstColumn(sprintf('SELECT id FROM %s ORDER BY id', $this->connection->quoteSingleIdentifier($this->table)));
        } catch (DbalException $error) {
            throw SeedingFailed::ledger('read ' . $this->table, $error);
        }

        return new StringList(...array_map(strval(...), array_filter($ids, is_scalar(...))));
    }

    #[\Override]
    #[Throws(SeedingFailed::class)]
    public function run(SeedDefinition $seed): void
    {
        try {
            $this->ensureTable();
            $this->connection->beginTransaction();
        } catch (DbalException $error) {
            throw SeedingFailed::ledger('start a transaction', $error);
        }
        try {
            $seed->seeder->run();
            $this->connection->insert($this->table, ['id' => $seed->id, 'context' => $seed->context, 'ran_at' => gmdate('Y-m-d H:i:s')]);
            $this->connection->commit();
        } catch (\Throwable $error) {
            $this->rollBack();
            throw SeedingFailed::seeder($seed->id, $error);
        }
    }

    #[Throws(DbalException::class)]
    private function ensureTable(): void
    {
        $schema = $this->connection->createSchemaManager();
        // Apps hide the ledger from migrations with a schema assets filter, which would hide it here too.
        $configuration = $this->connection->getConfiguration();
        $filter = $configuration->getSchemaAssetsFilter();
        $configuration->setSchemaAssetsFilter(static fn(): bool => true);
        try {
            $exists = $schema->tablesExist([$this->table]);
        } finally {
            $configuration->setSchemaAssetsFilter($filter);
        }
        if ($exists) {
            return;
        }
        $table = new Table($this->table);
        $table->addColumn('id', Types::STRING, ['length' => 190]);
        $table->addColumn('context', Types::STRING, ['length' => 64]);
        $table->addColumn('ran_at', Types::DATETIME_IMMUTABLE);
        $table->setPrimaryKey(['id']);
        $schema->createTable($table);
    }

    private function rollBack(): void
    {
        try {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }
        } catch (DbalException) {
            // The seeder's own error is the one worth reporting; a failed rollback ends with the connection anyway.
        }
    }
}
