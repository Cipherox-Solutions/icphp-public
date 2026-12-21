<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

use Icphp\Installer\Project\Database;
use Icphp\Installer\Project\Jobs;
use Icphp\Installer\Project\ProjectIdentity;
use Icphp\Installer\Project\ProjectOptions;
use Icphp\Installer\Project\Runtime;
use Icphp\Installer\Project\TestFramework;

/**
 * Builds both composer.json files. `$corePath` is a path repository for `icphp/core` (local development
 * inside the monorepo); without it, every icphp package comes as `icphp/framework` from the public
 * GitHub repository (see Distribution).
 */
final readonly class ComposerFactory
{
    public function __construct(
        private ProjectIdentity $identity,
        private ProjectOptions $options,
        private ?string $corePath,
    ) {}

    /** The app: runtime code and the libraries the chosen modules wire up. */
    public function root(): ComposerManifest
    {
        $options = $this->options;
        $manifest = new ComposerManifest($this->identity->packageName(), 'An Ironclad PHP project.');
        $manifest->require('php', Versions::PHP)
            ->platformPhp(Versions::platformPhp())
            ->autoload($this->identity->namespace, 'src/')
            ->autoloadDev($this->identity->namespace . '\\Tests', 'tests/');
        $this->icphp($manifest, 'icphp/core', $this->corePath);

        if ($options->validation) {
            $manifest->require('cuyz/valinor', Versions::VALINOR);
        }
        if ($options->runtime !== Runtime::None) {
            $manifest->require('symfony/http-foundation', Versions::SYMFONY)
                ->require('symfony/http-kernel', Versions::SYMFONY);
        }
        if ($options->async) {
            $manifest->require('amphp/amp', Versions::AMP);
        }
        // core's watch runs the project's own vendor/bin/rector for its safe fixes
        $manifest->requireDev('rector/rector', Versions::RECTOR);
        if ($options->appCli) {
            $manifest->require('symfony/console', Versions::SYMFONY);
            // bin/console's seed and integrations:list commands.
            $this->icphp($manifest, 'icphp/infrastructure', $this->sibling('icphp/infrastructure'));
        }
        if ($options->actions) {
            foreach ($this->surfacePackages() as $package) {
                $this->icphp($manifest, $package, $this->sibling($package));
            }
        }
        if ($options->document) {
            $manifest->require('doctrine/mongodb-odm', Versions::MONGODB_ODM)
                ->require('ext-mongodb', '*')
                ->requireDev('phpstan/phpstan-doctrine', Versions::PHPSTAN_DOCTRINE);
        }
        if ($options->database === Database::Doctrine) {
            $manifest->require('doctrine/orm', Versions::DOCTRINE_ORM)
                ->require('doctrine/dbal', Versions::DOCTRINE_DBAL)
                ->require('doctrine/migrations', Versions::DOCTRINE_MIGRATIONS)
                ->require('symfony/cache', Versions::SYMFONY)
                ->requireDev('phpstan/phpstan-doctrine', Versions::PHPSTAN_DOCTRINE);
        }
        if ($options->database === Database::Dbal) {
            $manifest->require('doctrine/dbal', Versions::DOCTRINE_DBAL)
                ->require('doctrine/migrations', Versions::DOCTRINE_MIGRATIONS);
            // Rows become DTOs through Valinor at the edge, so it comes with this choice.
            if (!$options->validation) {
                $manifest->require('cuyz/valinor', Versions::VALINOR);
            }
        }
        if ($options->database === Database::Cycle) {
            $manifest->require('cycle/orm', Versions::CYCLE_ORM)
                ->require('cycle/database', Versions::CYCLE_DATABASE)
                ->require('cycle/migrations', Versions::CYCLE_MIGRATIONS)
                ->require('cycle/annotated', Versions::CYCLE_ANNOTATED)
                ->require('cycle/schema-builder', Versions::CYCLE_SCHEMA_BUILDER);
        }
        // icphp/framework only suggests the extensions icphp/jobs needs, so the app asks for them itself.
        if ($options->jobs !== Jobs::None) {
            $manifest->require('ext-pcntl', '*');
        }
        if ($options->jobs === Jobs::Redis) {
            $manifest->require('ext-redis', '*');
        }
        if ($options->jobs === Jobs::Database) {
            $manifest->require('symfony/doctrine-messenger', Versions::SYMFONY)
                ->require('doctrine/dbal', Versions::DOCTRINE_DBAL);
        }

        match ($options->tests) {
            TestFramework::Pest => $manifest->requireDev('pestphp/pest', Versions::PEST)->allowPlugin('pestphp/pest-plugin'),
            TestFramework::PhpUnit => $manifest->requireDev('phpunit/phpunit', Versions::PHPUNIT),
            TestFramework::None => null,
        };

        return $manifest;
    }

    /** The repo CLI: dev tooling in its own vendor/, so it never lands in the app. */
    public function cli(): ComposerManifest
    {
        $options = $this->options;
        $manifest = new ComposerManifest($this->identity->packageName() . '-cli', 'Repo CLI: check, fix, generate, watch, make:*.');
        $manifest->require('php', Versions::PHP)
            ->platformPhp(Versions::platformPhp())
            ->require('symfony/console', Versions::SYMFONY)
            ->require('symfony/process', Versions::SYMFONY)
            ->require('phpstan/phpstan', Versions::PHPSTAN)
            ->require('rector/rector', Versions::RECTOR)
            ->require('nikic/php-parser', Versions::PHP_PARSER)
            ->require('phpstan/extension-installer', Versions::EXTENSION_INSTALLER)
            ->require('phpstan/phpstan-strict-rules', Versions::PHPSTAN_STRICT_RULES)
            ->require('ergebnis/phpstan-rules', Versions::ERGEBNIS_RULES)
            ->require('shipmonk/phpstan-rules', Versions::SHIPMONK_RULES)
            ->require('squizlabs/php_codesniffer', Versions::PHPCS)
            ->require('slevomat/coding-standard', Versions::SLEVOMAT)
            ->allowPlugin('dealerdirect/phpcodesniffer-composer-installer')
            ->allowPlugin('phpstan/extension-installer')
            ->autoload('RepoCli', 'src/');
        $this->icphp($manifest, 'icphp/core', $this->corePath === null ? null : self::fromCliDirectory($this->corePath));

        if ($options->formatter) {
            $manifest->require('laravel/pint', Versions::PINT);
        }
        return $manifest;
    }

    /**
     * icphp/actions plus the surface packages this project's modules switch on.
     *
     * @return list<string>
     */
    private function surfacePackages(): array
    {
        $options = $this->options;
        $packages = ['icphp/actions'];
        if ($options->runtime !== Runtime::None) {
            $packages[] = 'icphp/rest';
        }
        if ($options->appCli) {
            $packages[] = 'icphp/cli';
        }
        if ($options->ui) {
            $packages[] = 'icphp/client';
        }
        if ($options->mcp) {
            $packages[] = 'icphp/mcp';
        }
        if ($options->jobs !== Jobs::None) {
            $packages[] = 'icphp/jobs';
        }

        return $packages;
    }

    /** Local development: the other icphp packages sit next to core in the monorepo. */
    private function sibling(string $package): ?string
    {
        if ($this->corePath === null) {
            return null;
        }

        return dirname($this->corePath) . '/' . substr($package, strlen('icphp/'));
    }

    private function icphp(ComposerManifest $manifest, string $package, ?string $path): void
    {
        if ($path === null) {
            $manifest->require(Distribution::PACKAGE, Versions::ICPHP)->vcsRepository(Distribution::REPOSITORY);

            return;
        }
        $manifest->require($package, '@dev')->pathRepository($path);
    }

    /** `.cli/` sits one level below the project, so a relative path needs one more `../`. */
    private static function fromCliDirectory(string $path): string
    {
        return Distribution::isAbsolute($path) ? $path : '../' . $path;
    }
}
