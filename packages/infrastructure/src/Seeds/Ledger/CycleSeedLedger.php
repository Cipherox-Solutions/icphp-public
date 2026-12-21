<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Seeds\Ledger;

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Exception\DatabaseException;
use Cycle\Database\Table;
use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;
use Icphp\Infrastructure\Seeds\SeedDefinition;
use Icphp\Infrastructure\Seeds\SeedingFailed;
use Icphp\Infrastructure\Seeds\SeedLedger;

/**
 * The ledger in a SQL table through Cycle Database (pass `$orm->getFactory()->database()`). The seeder and its
 * row share one transaction; the ORM's own transactions nest in it as savepoints.
 */
final readonly class CycleSeedLedger implements SeedLedger
{
    public const string TABLE = 'icphp_seeds';

    public function __construct(private DatabaseInterface $database, private string $table = self::TABLE) {}

    #[\Override]
    #[Throws(SeedingFailed::class)]
    public function ran(): StringList
    {
        try {
            $this->ensureTable();
            $ids = $this->database->select('id')->from($this->table)->orderBy('id')->fetchAll();
        } catch (DatabaseException $error) {
            throw SeedingFailed::ledger('read ' . $this->table, $error);
        }

        $list = new StringList();
        foreach ($ids as $row) {
            if (!is_array($row) || !is_string($row['id'] ?? null)) {
                throw new \UnexpectedValueException(sprintf('The %s table holds a row without a string id.', $this->table));
            }
            $list = $list->with($row['id']);
        }

        return $list;
    }

    #[\Override]
    #[Throws(SeedingFailed::class)]
    public function run(SeedDefinition $seed): void
    {
        try {
            $this->ensureTable();
            $this->database->begin();
        } catch (DatabaseException $error) {
            throw SeedingFailed::ledger('start a transaction', $error);
        }
        try {
            $seed->seeder->run();
            $this->database->insert($this->table)->values(['id' => $seed->id, 'context' => $seed->context, 'ran_at' => new \DateTimeImmutable('now', new \DateTimeZone('UTC'))])->run();
            $this->database->commit();
        } catch (\Throwable $error) {
            $this->rollBack();
            throw SeedingFailed::seeder($seed->id, $error);
        }
    }

    #[Throws(DatabaseException::class)]
    private function ensureTable(): void
    {
        $name = $this->table;
        if ($name === '') {
            throw new \InvalidArgumentException('The seed ledger table needs a name.');
        }
        if ($this->database->hasTable($name)) {
            return;
        }
        $table = $this->database->table($name);
        if (!$table instanceof Table) {
            throw new \LogicException(sprintf('Cycle returned %s for a table; expected %s.', $table::class, Table::class));
        }
        $schema = $table->getSchema();
        $schema->string('id', 190)->nullable(false);
        $schema->string('context', 64)->nullable(false);
        $schema->datetime('ran_at')->nullable(false);
        $schema->setPrimaryKeys(['id']);
        $schema->save();
    }

    private function rollBack(): void
    {
        $this->database->rollback();
    }
}
