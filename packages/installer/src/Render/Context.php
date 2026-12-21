<?php

declare(strict_types=1);

namespace Icphp\Installer\Render;

use Icphp\Installer\Generate\Distribution;
use Icphp\Installer\Generate\Versions;
use Icphp\Installer\Project\Database;
use Icphp\Installer\Project\Engine;
use Icphp\Installer\Project\Jobs;
use Icphp\Installer\Project\ProjectIdentity;
use Icphp\Installer\Project\ProjectOptions;
use Icphp\Installer\Project\Runtime;
use Icphp\Installer\Project\TestFramework;

/** Variables and yes/no flags that stubs and file conditions are written against. */
final readonly class Context
{
    /**
     * @param array<string, string> $vars
     * @param array<string, bool> $flags
     */
    private function __construct(private array $vars, private array $flags) {}

    public static function for(ProjectIdentity $identity, ProjectOptions $options, ?string $corePath = null): self
    {
        $sql = $options->database !== Database::None || $options->jobs === Jobs::Database;
        $engine = $options->engine;

        return new self(
            [
                'name' => $identity->name,
                'vendor' => $identity->vendor,
                'namespace' => $identity->namespace,
                'studly' => $identity->studly(),
                'snake' => $identity->snake(),
                'package' => $identity->packageName(),
                'icphpClient' => Distribution::clientSpec($corePath),
                'clientTarball' => Distribution::CLIENT_TARBALL,
                'runtimePhp' => Versions::RUNTIME_PHP,
                'coreDirectory' => Distribution::vendorDirectory('core', $corePath),
                'actionsDirectory' => Distribution::vendorDirectory('actions', $corePath),
                'dbService' => $engine->value,
                'dbUrl' => self::databaseUrl($engine, $identity->snake(), '${DB_PASSWORD:-secret}'),
                'dbDevUrl' => self::databaseUrl($engine, $identity->snake(), 'secret'),
            ],
            [
                'always' => true,
                'formatter' => $options->formatter,
                'tests' => $options->tests !== TestFramework::None,
                'pest' => $options->tests === TestFramework::Pest,
                'phpunit' => $options->tests === TestFramework::PhpUnit,
                'validation' => $options->validation,
                'runtime' => $options->runtime !== Runtime::None,
                'fpm' => $options->runtime === Runtime::Fpm,
                'worker' => $options->runtime === Runtime::Worker,
                'async' => $options->async,
                'database' => $options->database !== Database::None,
                'doctrine' => $options->database === Database::Doctrine,
                'cycle' => $options->database === Database::Cycle,
                'dbal' => $options->database === Database::Dbal,
                'orm' => $options->database->isOrm(),
                // An ORM whose identity map outlives a request in a worker: App::endRequest clears it.
                'identityMap' => $options->database->isOrm() || ($options->document && $options->database === Database::None),
                'migrations' => $options->database === Database::Doctrine || $options->database === Database::Dbal,
                'jobs' => $options->jobs !== Jobs::None,
                'redis' => $options->jobs === Jobs::Redis,
                'jobsDatabase' => $options->jobs === Jobs::Database,
                'docker' => $options->docker,
                'appCli' => $options->appCli,
                'actions' => $options->actions,
                'rest' => $options->actions && $options->runtime !== Runtime::None,
                'cli' => $options->actions && $options->appCli,
                'mcp' => $options->mcp,
                'ui' => $options->ui,
                'document' => $options->document,
                'postgres' => $sql && $engine === Engine::Postgres,
                'mysql' => $sql && $engine === Engine::Mysql,
                'mariadb' => $sql && $engine === Engine::Mariadb,
                'sqlite' => $sql && $engine === Engine::Sqlite,
                'sqlService' => $sql && $engine->hasService(),
                'sqlUrl' => $sql,
                'workers' => $options->docker && $options->jobs !== Jobs::None,
                'framework' => $corePath === null,
                'seeds' => $options->appCli && $options->usesDatabase(),
                'integrations' => $options->appCli,
            ],
        );
    }

    private static function databaseUrl(Engine $engine, string $name, string $password): string
    {
        return match ($engine) {
            Engine::Postgres => sprintf('postgresql://%1$s:%2$s@postgres:5432/%1$s?serverVersion=17&charset=utf8', $name, $password),
            Engine::Mysql => sprintf('mysql://%1$s:%2$s@mysql:3306/%1$s?serverVersion=8.4&charset=utf8mb4', $name, $password),
            Engine::Mariadb => sprintf('mysql://%1$s:%2$s@mariadb:3306/%1$s?serverVersion=11.4.0-MariaDB&charset=utf8mb4', $name, $password),
            // Absolute (four slashes): FrankenPHP serves from /app/public, so a relative path would differ per role.
            // var/data is a volume shared by every container of the app.
            Engine::Sqlite => 'sqlite:////app/var/data/app.db',
        };
    }

    public function var(string $name): string
    {
        return $this->vars[$name] ?? throw new \LogicException(sprintf('Unknown template variable "%s".', $name));
    }

    /** Evaluates `a`, `!a`, `a && b` and `a || b` (`&&` binds tighter). */
    public function test(string $expression): bool
    {
        foreach (explode('||', $expression) as $alternative) {
            $all = true;
            foreach (explode('&&', $alternative) as $term) {
                $term = trim($term);
                $negated = str_starts_with($term, '!');
                $name = $negated ? substr($term, 1) : $term;
                $flag = $this->flags[$name] ?? throw new \LogicException(sprintf('Unknown template flag "%s".', $name));
                if ($flag === $negated) {
                    $all = false;
                    break;
                }
            }
            if ($all) {
                return true;
            }
        }

        return false;
    }
}
