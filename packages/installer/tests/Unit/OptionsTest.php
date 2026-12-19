<?php

declare(strict_types=1);

namespace Icphp\Installer\Tests\Unit;

use Icphp\Installer\Project\Database;
use Icphp\Installer\Project\DatabaseSelection;
use Icphp\Installer\Project\Engine;
use Icphp\Installer\Project\Jobs;
use Icphp\Installer\Project\Kit;
use Icphp\Installer\Project\Module;
use Icphp\Installer\Project\ProjectIdentity;
use Icphp\Installer\Project\ProjectOptions;
use Icphp\Installer\Project\Runtime;
use Icphp\Installer\Project\TestFramework;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OptionsTest extends TestCase
{
    #[Test]
    public function lightKitHasNoModules(): void
    {
        $options = ProjectOptions::forKit(Kit::Light);

        foreach (Module::cases() as $module) {
            self::assertFalse($options->has($module), $module->value);
        }
    }

    #[Test]
    public function fullKitHasEveryModuleButTheOptInFrontEnd(): void
    {
        $options = ProjectOptions::forKit(Kit::Full);

        foreach (Module::cases() as $module) {
            self::assertSame($module !== Module::Ui, $options->has($module), $module->value);
        }
        self::assertSame(Runtime::Worker, $options->runtime);
    }

    #[Test]
    public function standardKitUsesPestAndClassicRuntime(): void
    {
        $options = ProjectOptions::forKit(Kit::Standard);

        self::assertSame(TestFramework::Pest, $options->tests);
        self::assertSame(Runtime::Fpm, $options->runtime);
        self::assertFalse($options->async);
    }

    #[Test]
    public function jobsWithoutAnAppCliAreInvalid(): void
    {
        $options = ProjectOptions::forKit(Kit::Light)->enable(Module::Jobs, 'redis');

        self::assertNotSame([], $options->problems());
        $this->expectException(\InvalidArgumentException::class);
        $options->assertValid();
    }

    #[Test]
    public function mcpAndJobsNeedActions(): void
    {
        $mcp = ProjectOptions::forKit(Kit::Light)->enable(Module::Mcp, null);
        $jobs = ProjectOptions::forKit(Kit::Light)->enable(Module::Jobs, 'redis')->enable(Module::AppCli, null);

        self::assertStringContainsString('actions', implode(' ', $mcp->problems()));
        self::assertStringContainsString('actions', implode(' ', $jobs->problems()));
        self::assertTrue($mcp->withDependencies()->actions);
        self::assertTrue(ProjectOptions::forKit(Kit::Full)->mcp);
    }

    #[Test]
    public function uiNeedsActionsARuntimeAndTheAppCli(): void
    {
        $ui = ProjectOptions::forKit(Kit::Light)->enable(Module::Ui, null);

        self::assertStringContainsString('actions', implode(' ', $ui->problems()));
        $full = $ui->withDependencies();
        self::assertTrue($full->actions && $full->appCli && $full->runtime !== Runtime::None);
        $full->assertValid();
    }

    #[Test]
    public function dependenciesAreAddedForAModule(): void
    {
        $options = ProjectOptions::forKit(Kit::Light)->enable(Module::Jobs, 'redis')->withDependencies();

        self::assertTrue($options->appCli);
        self::assertSame(Jobs::Redis, $options->jobs);
        self::assertSame([], $options->problems());
    }

    #[Test]
    public function databaseChoicesParseAndEloquentIsRejected(): void
    {
        $overrides = DatabaseSelection::overrides('both', 'dbal', 'mysql');
        self::assertSame(Database::Dbal, $overrides->database);
        self::assertTrue($overrides->document);
        self::assertSame(Engine::Mysql, $overrides->engine);
        self::assertSame(Database::Doctrine, DatabaseSelection::overrides('relational', null, null)->database);
        self::assertSame(Database::None, DatabaseSelection::overrides('document', null, null)->database);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Eloquent is not offered');
        DatabaseSelection::overrides('eloquent', null, null);
    }

    #[Test]
    public function aChoiceOnAModuleWithoutChoicesIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ProjectOptions::forKit(Kit::Light)->enable(Module::Docker, 'pest');
    }

    #[Test]
    public function identityRequiresKebabCase(): void
    {
        self::assertSame('app/my-app', ProjectIdentity::fromName('my-app', 'app', 'App')->packageName());
        $this->expectException(\InvalidArgumentException::class);
        ProjectIdentity::fromName('My App', 'app', 'App');
    }
}
