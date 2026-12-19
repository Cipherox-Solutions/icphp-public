<?php

declare(strict_types=1);

namespace Icphp\Installer\Tests\Unit;

use Icphp\Installer\Tests\Support\Workspace;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AddCommandTest extends TestCase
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
    public function addingDockerPullsInTheRuntimeAndKeepsUserFiles(): void
    {
        $this->workspace->newProject(['kit' => 'light']);
        file_put_contents($this->workspace->project() . '/README.md', "mine\n");

        [$exit] = $this->workspace->add('docker');

        self::assertSame(0, $exit);
        self::assertTrue($this->workspace->has('compose.yaml'));
        self::assertTrue($this->workspace->has('public/index.php'));
        self::assertSame("mine\n", $this->workspace->read('README.md'));
        self::assertTrue($this->workspace->json('.icphp.json')->object('modules')->bool('docker'));
        self::assertTrue($this->workspace->json('composer.json')->object('require')->has('symfony/http-kernel'));
    }

    #[Test]
    public function addingAModuleRestoresAMissingPlatformAndKeepsAChosenOne(): void
    {
        $this->workspace->newProject(['kit' => 'light']);
        $path = $this->workspace->project() . '/composer.json';
        $composer = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($composer);
        self::assertIsArray($composer['config']);
        unset($composer['config']['platform']);
        file_put_contents($path, json_encode($composer, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

        $this->workspace->add('docker');
        $restored = $this->workspace->json('composer.json')->object('config')->object('platform')->string('php');
        $composer = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($composer);
        self::assertIsArray($composer['config']);
        $composer['config']['platform'] = ['php' => '8.5.1'];
        file_put_contents($path, json_encode($composer, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
        [$exit] = $this->workspace->add('ui');

        self::assertSame(0, $exit);
        self::assertStringStartsWith('8.', $restored);
        self::assertSame('8.5.1', $this->workspace->json('composer.json')->object('config')->object('platform')->string('php'));
    }

    #[Test]
    public function addingUiRewiresTheUntouchedAppAndKeepsEditedOnes(): void
    {
        $this->workspace->newProject(['kit' => 'full']);
        file_put_contents($this->workspace->project() . '/src/Infrastructure/Http/Kernel.php', "<?php // mine\n");

        [$exit] = $this->workspace->add('ui');

        self::assertSame(0, $exit);
        self::assertTrue($this->workspace->has('frontend/package.json'));
        self::assertTrue($this->workspace->json('composer.json')->object('require')->has('icphp/framework'));
        self::assertStringContainsString('"@icphp/client": "file:../vendor/icphp/framework/packages/client/icphp-client.tgz"', $this->workspace->read('frontend/package.json'));
        self::assertStringContainsString('COPY --from=vendor /app/vendor/icphp/framework/packages/client/icphp-client.tgz', $this->workspace->read('docker/app/Dockerfile'));
        self::assertStringContainsString("'/rest'", $this->workspace->read('src/Infrastructure/App.php'));
        self::assertStringContainsString('GenerateCommand', $this->workspace->read('bin/console'));
        self::assertSame("<?php // mine\n", $this->workspace->read('src/Infrastructure/Http/Kernel.php'));
        self::assertTrue($this->workspace->has('src/Infrastructure/Http/Kernel.php.icphp-new'));
    }

    #[Test]
    public function addingADatabaseUsesTheSameChoices(): void
    {
        $this->workspace->newProject(['kit' => 'light']);

        [$exit] = $this->workspace->add('database', 'relational', options: ['orm' => 'dbal', 'engine' => 'mysql']);

        self::assertSame(0, $exit);
        self::assertTrue($this->workspace->has('src/Infrastructure/Billing/DbalPayments.php'));
        self::assertTrue($this->workspace->json('composer.json')->object('require')->has('doctrine/dbal'));
        self::assertTrue($this->workspace->has('bin/console'));
        self::assertSame('mysql', $this->workspace->json('.icphp.json')->object('modules')->string('engine'));
    }

    #[Test]
    public function addingADocumentDatabaseAddsTheOdm(): void
    {
        $this->workspace->newProject(['kit' => 'light']);

        [$exit] = $this->workspace->add('database', 'document');

        self::assertSame(0, $exit);
        self::assertTrue($this->workspace->has('src/Infrastructure/Billing/MongoPayments.php'));
        self::assertTrue($this->workspace->json('composer.json')->object('require')->has('doctrine/mongodb-odm'));
    }

    #[Test]
    public function addingEloquentFails(): void
    {
        $this->workspace->newProject(['kit' => 'light']);

        [$exit, $output] = $this->workspace->add('database', 'eloquent');

        self::assertNotSame(0, $exit);
        self::assertStringContainsString('Eloquent is not offered', $output);
    }

    #[Test]
    public function addingATestFrameworkAddsThePackageAndTheTestCommand(): void
    {
        $this->workspace->newProject(['kit' => 'light']);

        [$exit] = $this->workspace->add('tests', 'phpunit');

        self::assertSame(0, $exit);
        self::assertTrue($this->workspace->json('composer.json')->object('require-dev')->has('phpunit/phpunit'));
        self::assertTrue($this->workspace->has('.cli/src/Command/TestCommand.php'));
    }

    #[Test]
    public function aManagedFileTheUserEditedIsNotOverwritten(): void
    {
        $this->workspace->newProject(['kit' => 'light']);
        file_put_contents($this->workspace->project() . '/phpstan.neon', "# edited\n");

        $this->workspace->add('formatter');

        self::assertSame("# edited\n", $this->workspace->read('phpstan.neon'));
        self::assertTrue($this->workspace->has('phpstan.neon.icphp-new'));
    }

    #[Test]
    public function unknownModulesFail(): void
    {
        $this->workspace->newProject(['kit' => 'light']);

        [$exit] = $this->workspace->add('nonsense');

        self::assertNotSame(0, $exit);
    }

    #[Test]
    public function outsideAProjectFails(): void
    {
        [$exit] = $this->workspace->add('docker');

        self::assertNotSame(0, $exit);
    }
}
