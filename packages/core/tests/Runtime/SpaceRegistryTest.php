<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Runtime;

use Icphp\Core\Attribute\DependsOn;
use Icphp\Core\Attribute\SpaceManifest;
use Icphp\Core\Space\InvalidSpaces;
use Icphp\Core\Space\SpaceDefinition;
use Icphp\Core\Space\SpaceDefinitionList;
use Icphp\Core\Space\SpaceName;
use Icphp\Core\Space\SpaceRegistry;
use Icphp\Core\StringList;
use PHPUnit\Framework\TestCase;

final class SpaceRegistryTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../Fixtures/Spaces';
    private const string NAMESPACE = 'Icphp\Core\Tests\Fixtures\Spaces';

    public function testDiscoversManifestsAndOrdersDependenciesFirstThenByName(): void
    {
        $registry = SpaceRegistry::discover(self::FIXTURES . '/Valid', self::NAMESPACE . '\Valid');

        self::assertSame(['accounts', 'billing', 'archive', 'catalog'], $registry->names()->toArray());
        self::assertSame(['accounts'], $registry->get('billing')->dependsOn->toArray());
        self::assertSame('Billing', $registry->get('billing')->folder);
        self::assertSame(self::NAMESPACE . '\Valid\Billing\BillingSpace', $registry->get('billing')->manifest);
        self::assertSame('accounts', $registry->ordered()->get(0)->name);
    }

    public function testDisabledSpacesAreKnownButLeftOutOfTheOrder(): void
    {
        $registry = SpaceRegistry::discover(self::FIXTURES . '/Valid', self::NAMESPACE . '\Valid', new StringList('catalog'));

        self::assertSame(['accounts', 'billing', 'archive'], $registry->names()->toArray());
        self::assertTrue($registry->has('catalog'));
        self::assertFalse($registry->isEnabled('catalog'));
        self::assertTrue($registry->isEnabled('billing'));
        self::assertFalse($registry->isEnabled('unknown'));
    }

    public function testReadsDisabledSpacesFromConfig(): void
    {
        $config = tempnam(sys_get_temp_dir(), 'spaces');
        self::assertIsString($config);
        file_put_contents($config, "<?php return ['disabled' => ['catalog']];");
        try {
            $registry = SpaceRegistry::fromConfig(self::FIXTURES . '/Valid', self::NAMESPACE . '\Valid', $config);
        } finally {
            unlink($config);
        }

        self::assertSame(['accounts', 'billing', 'archive'], $registry->names()->toArray());
    }

    public function testAConfigWithoutADisabledListFails(): void
    {
        $config = tempnam(sys_get_temp_dir(), 'spaces');
        self::assertIsString($config);
        file_put_contents($config, "<?php return ['enabled' => ['catalog']];");
        $this->expectException(InvalidSpaces::class);
        $this->expectExceptionMessage('must return an array with a "disabled" list of space names');
        try {
            SpaceRegistry::fromConfig(self::FIXTURES . '/Valid', self::NAMESPACE . '\Valid', $config);
        } finally {
            unlink($config);
        }
    }

    public function testAFolderWithoutAManifestFails(): void
    {
        $this->expectException(InvalidSpaces::class);
        $this->expectExceptionMessage("Space folder Reports has no manifest: add Reports/ReportsSpace.php with #[SpaceManifest('reports')].");

        SpaceRegistry::discover(self::FIXTURES . '/Orphan', self::NAMESPACE . '\Orphan');
    }

    public function testAManifestMustNameItsFolder(): void
    {
        $this->expectException(InvalidSpaces::class);
        $this->expectExceptionMessage('names its space "payments", but its folder Billing makes it "billing"');

        SpaceRegistry::discover(self::FIXTURES . '/Misnamed', self::NAMESPACE . '\Misnamed');
    }

    public function testAMissingDirectoryFails(): void
    {
        $this->expectException(InvalidSpaces::class);

        SpaceRegistry::discover(self::FIXTURES . '/Nowhere', self::NAMESPACE);
    }

    public function testUnknownDependencyFails(): void
    {
        $this->expectException(InvalidSpaces::class);
        $this->expectExceptionMessage('Space "billing" depends on unknown space "accounts"');

        SpaceRegistry::of(new SpaceDefinitionList(self::space('billing', 'accounts')));
    }

    public function testCycleFailsWithItsPath(): void
    {
        $this->expectException(InvalidSpaces::class);
        $this->expectExceptionMessage('Spaces depend on each other in a cycle: billing -> ledger -> orders -> billing.');

        SpaceRegistry::of(new SpaceDefinitionList(
            self::space('accounts'),
            self::space('billing', 'accounts', 'ledger'),
            self::space('ledger', 'orders'),
            self::space('orders', 'billing'),
        ));
    }

    public function testSelfDependencyIsACycle(): void
    {
        $this->expectException(InvalidSpaces::class);
        $this->expectExceptionMessage('cycle: billing -> billing.');

        SpaceRegistry::of(new SpaceDefinitionList(self::space('billing', 'billing')));
    }

    public function testDuplicateNameFails(): void
    {
        $this->expectException(InvalidSpaces::class);
        $this->expectExceptionMessage('Space "billing" is declared twice');

        SpaceRegistry::of(new SpaceDefinitionList(self::space('billing'), self::space('billing')));
    }

    public function testAnEnabledSpaceCannotDependOnADisabledOne(): void
    {
        $this->expectException(InvalidSpaces::class);
        $this->expectExceptionMessage('Space "billing" depends on "accounts", which is disabled');

        SpaceRegistry::of(new SpaceDefinitionList(self::space('accounts'), self::space('billing', 'accounts')), new StringList('accounts'));
    }

    public function testDisablingADependentTogetherWithItsDependencyIsFine(): void
    {
        $registry = SpaceRegistry::of(
            new SpaceDefinitionList(self::space('accounts'), self::space('billing', 'accounts'), self::space('catalog')),
            new StringList('accounts', 'billing'),
        );

        self::assertSame(['catalog'], $registry->names()->toArray());
    }

    public function testDisablingAnUnknownSpaceFails(): void
    {
        $this->expectException(InvalidSpaces::class);
        $this->expectExceptionMessage('Cannot disable unknown space "ghost"; the spaces are: billing.');

        SpaceRegistry::of(new SpaceDefinitionList(self::space('billing')), new StringList('ghost'));
    }

    public function testGetUnknownSpaceFails(): void
    {
        $this->expectException(InvalidSpaces::class);

        SpaceRegistry::of(new SpaceDefinitionList(self::space('billing')))->get('ghost');
    }

    public function testNamesMapToFoldersBothWays(): void
    {
        self::assertSame('order-history', SpaceName::fromFolder('OrderHistory'));
        self::assertSame('billing', SpaceName::fromFolder('Billing'));
        self::assertSame('v2-api', SpaceName::fromFolder('V2Api'));
        self::assertSame('OrderHistory', SpaceName::toFolder('order-history'));
        self::assertSame('h-t-t-p-log', SpaceName::fromFolder('HTTPLog'));
        self::assertSame('HTTPLog', SpaceName::toFolder(SpaceName::fromFolder('HTTPLog')));
    }

    public function testSpaceManifestRefusesNamesThatAreNotKebabCase(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SpaceManifest('Billing');
    }

    public function testDependsOnRefusesNamesThatAreNotKebabCase(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new DependsOn('order_history');
    }

    private static function space(string $name, string ...$dependsOn): SpaceDefinition
    {
        return new SpaceDefinition($name, 'Fixture\\' . SpaceName::toFolder($name) . 'Space', SpaceName::toFolder($name), new StringList(...$dependsOn));
    }
}
