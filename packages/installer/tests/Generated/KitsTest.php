<?php

declare(strict_types=1);

namespace Icphp\Installer\Tests\Generated;

use Icphp\Installer\Tests\Support\Workspace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class KitsTest extends TestCase
{
    private Workspace $workspace;

    protected function setUp(): void
    {
        $this->workspace = Workspace::create();
    }

    protected function tearDown(): void
    {
        $this->workspace->remove();
    }


    #[Test]
    public function everyKitHasTheRepoCliAndTheExampleSpace(): void
    {
        foreach (['light', 'standard', 'full'] as $kit) {
            $workspace = Workspace::create();
            [$exit] = $workspace->newProject(['kit' => $kit]);
            self::assertSame(0, $exit, $kit);
            foreach ([
                '.cli/console',
                '.cli/composer.json',
                '.cli/src/CoreBridge.php',
                '.cli/src/Command/CheckCommand.php',
                '.cli/src/Command/FixCommand.php',
                '.cli/src/Command/GenerateCommand.php',
                '.cli/src/Command/WatchCommand.php',
                '.cli/src/Command/MakeDtoCommand.php',
                '.cli/src/Command/MakeCommandCommand.php',
                'my-app',
                'my-app.bat',
                'phpstan.neon',
                'composer.json',
                'infra/README.md',
                'src/Surfaces',
                'src/Infrastructure/Billing/FixturePayments.php',
                'src/Spaces/Billing/Actions/RefundPayment.php',
                '.icphp.json',
            ] as $path) {
                self::assertTrue($workspace->has($path), $kit . ': ' . $path);
            }
            self::assertStringContainsString('vendor/icphp/framework/packages/core/preset.neon', $workspace->read('phpstan.neon'));
            $workspace->remove();
        }
    }

    /** Composer on a newer PHP (composer:2 runs 8.6) must still resolve for the image's PHP. */
    #[Test]
    public function composerResolvesForTheDockerImagePhp(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'full']);

        self::assertSame(0, $exit);
        if (preg_match('/^FROM dunglas\/frankenphp:1-php(\d+\.\d+) AS base$/m', $this->workspace->read('docker/app/Dockerfile'), $image) !== 1) {
            self::fail('The Dockerfile has no frankenphp base image.');
        }
        foreach (['composer.json', '.cli/composer.json'] as $manifest) {
            $platform = $this->workspace->json($manifest)->object('config')->object('platform')->string('php');
            self::assertStringStartsWith($image[1] . '.', $platform, $manifest);
        }
    }

    #[Test]
    public function lightKitHasNoOptionalModules(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'light']);

        self::assertSame(0, $exit);
        foreach (['compose.yaml', 'docker', 'bin/console', 'public/index.php', 'phpunit.xml.dist', 'pint.json', 'config/doctrine.php', '.cli/src/Command/TestCommand.php', '.cli/src/Command/MakeActionCommand.php'] as $path) {
            self::assertFalse($this->workspace->has($path), $path);
        }
        $require = $this->workspace->json('composer.json')->object('require');
        self::assertEqualsCanonicalizing(['php', 'icphp/framework'], $require->keys());
        self::assertStringContainsString('"url": "https://github.com/Cipherox-Solutions/icphp-public"', $this->workspace->read('composer.json'));
    }

    #[Test]
    public function standardKitAddsFormatterTestsValidationDockerAndAppCli(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'standard']);

        self::assertSame(0, $exit);
        foreach (['pint.json', 'phpunit.xml.dist', 'tests/Pest.php', 'tests/Billing/RefundPaymentTest.php', 'compose.yaml', 'compose.override.yaml', 'docker/app/Dockerfile', 'docker/app/Caddyfile', 'docker/app/php.ini', 'docker/app/entrypoint.sh', 'bin/console', 'public/index.php', 'src/Infrastructure/Http/Kernel.php'] as $path) {
            self::assertTrue($this->workspace->has($path), $path);
        }
        foreach (['config/doctrine.php', 'bin/mcp', 'src/Infrastructure/App.php', 'src/Infrastructure/Jobs/DoctrineQueues.php'] as $path) {
            self::assertFalse($this->workspace->has($path), $path);
        }
        $composer = $this->workspace->json('composer.json');
        self::assertTrue($composer->object('require')->has('cuyz/valinor'));
        self::assertTrue($composer->object('require-dev')->has('pestphp/pest'));
        self::assertFalse($composer->object('require')->has('amphp/amp'));
        self::assertStringNotContainsString('frankenphp_handle_request', $this->workspace->read('public/index.php'));
    }

    #[Test]
    public function fullKitAddsEverything(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'full']);

        self::assertSame(0, $exit);
        foreach (['config/doctrine.php', 'config/migrations.php', 'migrations/.gitkeep', 'bin/mcp', 'src/Infrastructure/App.php', '.cli/src/Command/MakeActionCommand.php', '.cli/src/Command/TestCommand.php', 'docker/postgres/init/01-init.sql'] as $path) {
            self::assertTrue($this->workspace->has($path), $path);
        }
        $require = $this->workspace->json('composer.json')->object('require');
        foreach (['amphp/amp', 'doctrine/orm', 'icphp/framework', 'ext-pcntl'] as $package) {
            self::assertTrue($require->has($package), $package);
        }
        self::assertStringContainsString('frankenphp_handle_request', $this->workspace->read('public/index.php'));
        self::assertStringContainsString('#[Expose(All::class)]', $this->workspace->read('src/Spaces/Billing/Actions/RefundPayment.php'));
        self::assertStringContainsString('worker)', $this->workspace->read('docker/app/entrypoint.sh'));
    }

    #[Test]
    public function uiAddsTheFrontEndAndItsWiring(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'full', 'ui' => true, 'core-path' => '/pk/core']);

        self::assertSame(0, $exit);
        foreach (['frontend/package.json', 'frontend/astro.config.mjs', 'frontend/src/client.ts', 'frontend/src/components/RefundForm.vue', 'frontend/.gitignore'] as $path) {
            self::assertTrue($this->workspace->has($path), $path);
        }
        self::assertTrue($this->workspace->json('composer.json')->object('require')->has('icphp/client'));
        self::assertStringContainsString('"@icphp/client": "file:/pk/client"', $this->workspace->read('frontend/package.json'));
        self::assertStringContainsString('{{ errors.paymentId }}', $this->workspace->read('frontend/src/components/RefundForm.vue'));
        self::assertStringContainsString('GenerateCommand', $this->workspace->read('bin/console'));
        self::assertStringContainsString("'/rest'", $this->workspace->read('src/Infrastructure/App.php'));
        self::assertStringContainsString('X-CSRF-Token', $this->workspace->read('src/Infrastructure/Http/Kernel.php'));
        self::assertStringContainsString('AS frontend', $this->workspace->read('docker/app/Dockerfile'));
        self::assertStringContainsString('client:generate', $this->workspace->read('.github/workflows/ci.yml'));
        self::assertStringContainsString('!/public/index.php', $this->workspace->read('.gitignore'));
    }

    #[Test]
    public function withoutUiThereIsNoFrontEnd(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'full']);

        self::assertSame(0, $exit);
        self::assertFalse($this->workspace->has('frontend/package.json'));
        self::assertStringNotContainsString('client:generate', $this->workspace->read('.github/workflows/ci.yml'));
        self::assertStringNotContainsString('AS frontend', $this->workspace->read('docker/app/Dockerfile'));
    }

    /** @return iterable<string, array{array<string, string|bool>, list<string>, list<string>}> */
    public static function databases(): iterable
    {
        yield 'doctrine' => [['database' => 'relational', 'orm' => 'doctrine'], ['src/Infrastructure/Database/EntityManagerFactory.php', 'config/phpstan-doctrine.php', 'config/migrations.php'], ['doctrine/orm', 'doctrine/migrations']];
        yield 'cycle' => [['database' => 'relational', 'orm' => 'cycle'], ['src/Infrastructure/Database/OrmFactory.php', 'config/cycle.php'], ['cycle/orm', 'cycle/migrations', 'cycle/annotated']];
        yield 'dbal' => [['database' => 'relational', 'orm' => 'dbal'], ['src/Infrastructure/Billing/DbalPayments.php', 'src/Infrastructure/Billing/PaymentRow.php', 'config/migrations.php'], ['doctrine/dbal', 'doctrine/migrations', 'cuyz/valinor']];
        yield 'relational defaults to doctrine' => [['database' => 'relational'], ['src/Infrastructure/Database/EntityManagerFactory.php'], ['doctrine/orm']];
        yield 'document' => [['database' => 'document'], ['src/Infrastructure/Database/DocumentManagerFactory.php', 'config/phpstan-odm.php', 'config/mongodb.php', 'src/Infrastructure/Billing/MongoPayments.php', 'tests/Billing/DocumentPaymentsTest.php'], ['doctrine/mongodb-odm', 'ext-mongodb']];
        yield 'both' => [['database' => 'both', 'orm' => 'cycle'], ['src/Infrastructure/Database/OrmFactory.php', 'src/Infrastructure/Database/DocumentManagerFactory.php'], ['cycle/orm', 'doctrine/mongodb-odm']];
    }

    /**
     * @param array<string, string|bool> $flags
     * @param list<string> $files
     * @param list<string> $packages
     */
    #[Test]
    #[DataProvider('databases')]
    public function eachDatabaseChoiceGeneratesItsWiring(array $flags, array $files, array $packages): void
    {
        [$exit, $output] = $this->workspace->newProject(['kit' => 'light', 'app-cli' => true, 'tests' => 'pest'] + $flags);

        self::assertSame(0, $exit, $output);
        foreach ($files as $file) {
            self::assertTrue($this->workspace->has($file), $file);
        }
        $require = $this->workspace->json('composer.json')->object('require');
        foreach ($packages as $package) {
            self::assertTrue($require->has($package), $package);
        }
    }

    #[Test]
    public function theRepoCliCarriesCoreAndItsPreset(): void
    {
        $this->workspace->newProject(['kit' => 'standard']);

        $require = $this->workspace->json('.cli/composer.json')->object('require');
        foreach (['icphp/framework', 'nikic/php-parser', 'phpstan/extension-installer', 'phpstan/phpstan-strict-rules', 'ergebnis/phpstan-rules', 'shipmonk/phpstan-rules'] as $package) {
            self::assertTrue($require->has($package), $package);
        }
        self::assertStringContainsString('.cli/vendor/bin/icphp-core', $this->workspace->read('.cli/src/CoreBridge.php'));
        self::assertStringContainsString("'check'", $this->workspace->read('.cli/src/Command/CheckCommand.php'));
        self::assertTrue($this->workspace->has('icphp.php'));
    }

    #[Test]
    public function doctrineWiresPhpstanDoctrineAndNativeLazyObjects(): void
    {
        $this->workspace->newProject(['kit' => 'light', 'app-cli' => true, 'database' => 'relational']);

        $neon = $this->workspace->read('phpstan.neon');
        self::assertStringContainsString('phpstan-doctrine/extension.neon', $neon);
        self::assertStringContainsString('objectManagerLoader', $neon);
        self::assertStringNotContainsString('documentManagerLoader', $neon);
        self::assertStringContainsString('enableNativeLazyObjects(true)', $this->workspace->read('src/Infrastructure/Database/EntityManagerFactory.php'));
        self::assertTrue($this->workspace->json('composer.json')->object('require-dev')->has('phpstan/phpstan-doctrine'));
    }

    #[Test]
    public function documentsWirePhpstanDoctrineToo(): void
    {
        $this->workspace->newProject(['kit' => 'light', 'app-cli' => true, 'database' => 'document']);

        $neon = $this->workspace->read('phpstan.neon');
        self::assertStringContainsString('objectManagerLoader: config/phpstan-odm.php', $neon);
    }

    #[Test]
    public function dbalAndCycleDoNotWirePhpstanDoctrine(): void
    {
        $this->workspace->newProject(['kit' => 'light', 'app-cli' => true, 'database' => 'relational', 'orm' => 'dbal']);

        self::assertStringNotContainsString('phpstan-doctrine', $this->workspace->read('phpstan.neon'));
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function engines(): iterable
    {
        yield 'postgres' => ['postgres', 'postgres:17-alpine', 'pdo_pgsql', 'postgresql://'];
        yield 'mysql' => ['mysql', 'mysql:8.4', 'pdo_mysql', 'mysql://my_app:'];
        yield 'mariadb' => ['mariadb', 'mariadb:11.4', 'pdo_mysql', 'mariadb:3306'];
    }

    #[Test]
    #[DataProvider('engines')]
    public function dockerAddsTheChosenEngine(string $engine, string $image, string $extension, string $url): void
    {
        $this->workspace->newProject(['kit' => 'standard', 'database' => 'relational', 'engine' => $engine]);

        $compose = $this->workspace->read('compose.yaml');
        self::assertStringContainsString($image, $compose);
        self::assertStringContainsString($url, $compose);
        self::assertStringContainsString($extension, $this->workspace->read('docker/app/Dockerfile'));
        foreach (array_diff(['postgres:17-alpine', 'mysql:8.4', 'mariadb:11.4'], [$image]) as $other) {
            self::assertStringNotContainsString($other, $compose);
        }
    }

    #[Test]
    public function sqliteNeedsNoService(): void
    {
        $this->workspace->newProject(['kit' => 'standard', 'database' => 'relational', 'engine' => 'sqlite']);

        $compose = $this->workspace->read('compose.yaml');
        self::assertStringContainsString('sqlite:///var/data.db', $compose);
        self::assertStringNotContainsString('postgres', $compose);
        self::assertStringNotContainsString('depends_on', $compose);
    }

    #[Test]
    public function dockerAddsMongoForDocuments(): void
    {
        $this->workspace->newProject(['kit' => 'standard', 'database' => 'document']);

        $compose = $this->workspace->read('compose.yaml');
        self::assertStringContainsString('mongo:8', $compose);
        self::assertStringContainsString('MONGODB_URL', $compose);
        self::assertStringNotContainsString('DATABASE_URL', $compose);
        self::assertStringNotContainsString('postgres', $compose);
        self::assertStringContainsString('mongodb \\', $this->workspace->read('docker/app/Dockerfile'));
    }

    #[Test]
    public function bothRunsTheEngineAndMongo(): void
    {
        $this->workspace->newProject(['kit' => 'standard', 'database' => 'both', 'engine' => 'mysql']);

        $compose = $this->workspace->read('compose.yaml');
        self::assertStringContainsString('mysql:8.4', $compose);
        self::assertStringContainsString('mongo:8', $compose);
    }

    /** @return iterable<string, array{array<string, string|bool>, string}> */
    public static function invalidDatabaseFlags(): iterable
    {
        yield 'eloquent kind' => [['database' => 'eloquent'], 'Eloquent is not offered'];
        yield 'eloquent orm' => [['orm' => 'eloquent'], 'Eloquent is not offered'];
        yield 'old orm-as-kind' => [['database' => 'doctrine'], 'Use relational, document, both or none'];
        yield 'unknown engine' => [['database' => 'relational', 'engine' => 'oracle'], 'Unknown engine'];
        yield 'orm on a document database' => [['database' => 'document', 'orm' => 'cycle'], 'apply to a relational database'];
    }

    /** @param array<string, string|bool> $flags */
    #[Test]
    #[DataProvider('invalidDatabaseFlags')]
    public function invalidDatabaseFlagsFailClearly(array $flags, string $message): void
    {
        [$exit, $output] = $this->workspace->newProject(['kit' => 'light', 'app-cli' => true] + $flags);

        self::assertNotSame(0, $exit);
        self::assertStringContainsString($message, $output);
    }
    #[Test]
    public function eloquentIsRejectedWithAClearError(): void
    {
        [$exit, $output] = $this->workspace->newProject(['kit' => 'light', 'app-cli' => true, 'database' => 'eloquent']);

        self::assertNotSame(0, $exit);
        self::assertStringContainsString('Eloquent is not offered', $output);
    }

    #[Test]
    public function customKitFollowsFlags(): void
    {
        [$exit] = $this->workspace->newProject(['formatter' => true, 'tests' => 'phpunit', 'no-docker' => true]);

        self::assertSame(0, $exit);
        self::assertTrue($this->workspace->has('pint.json'));
        self::assertFalse($this->workspace->has('compose.yaml'));
        self::assertStringContainsString('PHPUnit\Framework\TestCase', $this->workspace->read('tests/Billing/RefundPaymentTest.php'));
        self::assertTrue($this->workspace->json('composer.json')->object('require-dev')->has('phpunit/phpunit'));
    }

    #[Test]
    public function kitFlagsOverrideTheKit(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'full', 'no-docker' => true, 'jobs' => 'none']);

        self::assertSame(0, $exit);
        self::assertFalse($this->workspace->has('compose.yaml'));
        self::assertFalse($this->workspace->has('src/Infrastructure/Jobs/DoctrineQueues.php'));
        self::assertTrue($this->workspace->has('config/doctrine.php'));
    }

    #[Test]
    public function aCorePathBecomesAPathRepository(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'light', 'core-path' => '../core']);

        self::assertSame(0, $exit);
        self::assertStringContainsString('"url": "../core"', $this->workspace->read('composer.json'));
        self::assertStringContainsString('"url": "../../core"', $this->workspace->read('.cli/composer.json'));
    }

    #[Test]
    public function launcherIsExecutableAndTheBatchFileIsCrlf(): void
    {
        [$exit] = $this->workspace->newProject(['kit' => 'light']);

        self::assertSame(0, $exit);
        self::assertTrue(is_executable($this->workspace->project() . '/my-app'));
        self::assertStringContainsString("\r\n", $this->workspace->read('my-app.bat'));
    }

    #[Test]
    public function withoutAKitOrFlagsNonInteractiveRunsFail(): void
    {
        [$exit, $output] = $this->workspace->newProject([]);

        self::assertNotSame(0, $exit);
        self::assertStringContainsString('--kit', $output);
    }

    #[Test]
    public function jobsWithoutAppCliFail(): void
    {
        [$exit, $output] = $this->workspace->newProject(['jobs' => 'redis']);

        self::assertNotSame(0, $exit);
        self::assertStringContainsString('app', strtolower($output));
    }

    #[Test]
    public function refusesANonEmptyDirectory(): void
    {
        $this->workspace->newProject(['kit' => 'light']);
        [$exit] = $this->workspace->newProject(['kit' => 'light']);

        self::assertNotSame(0, $exit);
    }
}
