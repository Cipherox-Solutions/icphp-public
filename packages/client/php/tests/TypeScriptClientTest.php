<?php

declare(strict_types=1);

namespace Icphp\Client\Tests;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\AutowireContainer;
use Icphp\Actions\Pipeline;
use Icphp\Client\GenerateCommand;
use Icphp\Client\Tests\Fixture\Other\Product as OtherProduct;
use Icphp\Client\Tests\Fixture\Shop\ListProducts;
use Icphp\Client\Tests\Fixture\Shop\Ping;
use Icphp\Client\Tests\Fixture\Shop\PlaceOrder;
use Icphp\Client\Tests\Fixture\Shop\Restock;
use Icphp\Client\TypeScriptClient;
use Icphp\Client\TypeScriptTypes;
use Icphp\Core\StringList;
use Icphp\Rest\Rest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class TypeScriptClientTest extends TestCase
{
    private const string SNAPSHOT = __DIR__ . '/snapshots/client.ts';

    private TypeScriptClient $client;

    #[\Override]
    protected function setUp(): void
    {
        $registry = ActionRegistry::fromClasses(new StringList(PlaceOrder::class, ListProducts::class, Ping::class, Restock::class));
        $this->client = new TypeScriptClient($registry, new Rest($registry, new Pipeline(new AutowireContainer()), '/rest'));
    }

    public function testGeneratesTheSnapshot(): void
    {
        $code = $this->client->generate();
        if (getenv('UPDATE_SNAPSHOTS') === '1') {
            file_put_contents(self::SNAPSHOT, $code);
        }

        self::assertStringEqualsFile(self::SNAPSHOT, $code, 'Run UPDATE_SNAPSHOTS=1 composer phpunit to accept the change.');
    }

    public function testRefusesTwoClassesWithOneShortName(): void
    {
        $types = new TypeScriptTypes();
        $types->ofClass(ListProducts::class);
        $types->ofClass(\Icphp\Client\Tests\Fixture\Shop\Product::class);

        $this->expectExceptionMessage('would both be the TypeScript type Product');
        $types->ofClass(OtherProduct::class);
    }

    public function testCommandWritesThenChecks(): void
    {
        $file = sys_get_temp_dir() . '/icphp-client-' . bin2hex(random_bytes(4)) . '/client.ts';
        $command = new CommandTester(new GenerateCommand($this->client));

        self::assertSame(1, $command->execute(['file' => $file, '--check' => true]));
        self::assertStringContainsString('is missing', $command->getDisplay());

        self::assertSame(0, $command->execute(['file' => $file]));
        self::assertStringEqualsFile($file, $this->client->generate());
        self::assertSame(0, $command->execute(['file' => $file, '--check' => true]));

        file_put_contents($file, '// edited');
        self::assertSame(1, $command->execute(['file' => $file, '--check' => true]));
        self::assertStringContainsString('is stale', $command->getDisplay());

        unlink($file);
        rmdir(dirname($file));
    }
}
