<?php

declare(strict_types=1);

namespace Icphp\Core\Console;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\Check\JsonReport;
use Icphp\Core\Check\PhpstanFailed;
use Icphp\Core\Check\PhpstanRunner;
use Icphp\Core\Check\ProjectFiles;
use Icphp\Core\Generator\Config;
use Icphp\Core\Generator\Generator;
use Icphp\Core\Generator\GenerationReport;
use Icphp\Core\Generator\GeneratorException;
use Icphp\Core\StringList;
use Icphp\Core\Warnings\WarningsPass;
use Icphp\Core\Watch\RectorFixer;
use Icphp\Core\Watch\Watcher;

/** The `icphp-core` console: generate, check, watch and warnings, run from the project root. */
final readonly class Application
{
    private const string USAGE = <<<'TEXT'
        Usage: icphp-core <command> [options]

        Commands:
          generate                         Write every List, Map and Result the code names; delete orphans.
          check [--format=text|json] [--hook] [--configuration=FILE] [--phpstan=BIN] [FILE...]
                                           Fail when generated types are missing, stale or orphaned.
                                           --format=json also runs PHPStan and prints every problem as JSON:
                                           rule, source, file, line, message and a fix hint. Exits 1 on any.
                                           FILE... runs PHPStan on just those files (inside the project) and
                                           skips the generated-types scan; it needs --format=json or --hook.
                                           --hook runs PHPStan too, prints only the problems, one line each,
                                           to stderr, and exits 2 on any (the exit code Claude Code hooks feed
                                           back to the model). Prints nothing when clean.
          watch [--interval=500]           On save: Rector safe fixes, then generate. Runs until stopped.
          warnings [--configuration=FILE] [--phpstan=BIN]
                                           Advisory PHPStan pass with the warning rules. Exits 0.
                                           BIN defaults to vendor/bin/phpstan, relative to the root.
        TEXT;

    public function __construct(private string $root, private Output $output, private Output $errors)
    {
    }

    public function run(StringList $arguments): int
    {
        $command = $arguments->first();
        $options = $arguments->isEmpty() ? $arguments : $arguments->without(0);
        try {
            return match ($command) {
                'generate' => $this->generate(),
                'check' => $this->check($options),
                'watch' => $this->watch($this->option($options, 'interval', '500', 'interval')),
                'warnings' => $this->warnings($options),
                null, 'help', '--help', '-h' => $this->usage($command === null ? 1 : 0),
                default => $this->unknown($command),
            };
        } catch (GeneratorException | PhpstanFailed | \InvalidArgumentException | \JsonException $problem) {
            $this->errors->line($problem->getMessage());

            return 1;
        }
    }

    #[Throws(GeneratorException::class)]
    private function generate(): int
    {
        $this->output->line(Generator::create(Config::load($this->root))->generate()->summary());

        return 0;
    }

    #[Throws(GeneratorException::class, PhpstanFailed::class, \InvalidArgumentException::class, \JsonException::class)]
    private function check(StringList $arguments): int
    {
        $hook = false;
        $options = new StringList();
        $paths = new StringList();
        foreach ($arguments as $argument) {
            if ($argument === '--hook') {
                $hook = true;
            } elseif (str_starts_with($argument, '--')) {
                $options = $options->with($argument);
            } else {
                $paths = $paths->with($argument);
            }
        }
        $allowed = ['format', 'configuration', 'phpstan'];
        $format = $this->option($options, 'format', 'text', ...$allowed);
        if ($format !== 'text' && $format !== 'json') {
            throw new \InvalidArgumentException(sprintf('--format must be "text" or "json", got "%s".', $format));
        }
        if (!$paths->isEmpty() && $format !== 'json' && !$hook) {
            throw new \InvalidArgumentException('Checking files needs --format=json or --hook.');
        }
        if ($format === 'json' || $hook) {
            $files = (new ProjectFiles($this->root))->resolve($paths);
            $phpstan = $this->option($options, 'phpstan', 'vendor/bin/phpstan', ...$allowed);
            $configuration = $this->option($options, 'configuration', 'phpstan.neon', ...$allowed);
            $report = $files->isEmpty()
                ? Generator::create(Config::load($this->root))->check()
                : new GenerationReport(new StringList(), new StringList(), new StringList());
            $json = new JsonReport($report, (new PhpstanRunner($this->root, $configuration, $this->root . '/' . $phpstan))->run($files));
            if ($hook) {
                $brief = $json->brief();
                if ($brief !== '') {
                    $this->errors->line($brief);
                }

                return $json->isClean() ? 0 : 2;
            }
            $this->output->line($json->toJson());

            return $json->isClean() ? 0 : 1;
        }
        $report = Generator::create(Config::load($this->root))->check();
        if ($report->isClean()) {
            $this->output->line($report->summary());

            return 0;
        }
        $this->errors->line($report->summary());
        $this->errors->line('Run `icphp-core generate` to update them.');

        return 1;
    }

    #[Throws(GeneratorException::class, \InvalidArgumentException::class)]
    private function watch(string $interval): never
    {
        if (preg_match('/^\d+$/', $interval) !== 1) {
            throw new \InvalidArgumentException(sprintf('--interval must be a number of milliseconds, got "%s".', $interval));
        }
        $config = Config::load($this->root);
        $this->output->line(sprintf('Watching %s every %d ms. Stop with Ctrl+C.', implode(', ', $config->paths->toArray()), (int) $interval));
        (new Watcher($config, Generator::create($config), RectorFixer::create($config), (int) $interval))->run($this->output);
    }

    #[Throws(\InvalidArgumentException::class)]
    private function warnings(StringList $options): int
    {
        $phpstan = $this->option($options, 'phpstan', 'vendor/bin/phpstan', 'configuration', 'phpstan');

        return (new WarningsPass(
            $this->root,
            $this->option($options, 'configuration', 'phpstan.neon', 'configuration', 'phpstan'),
            $this->root . '/' . $phpstan,
        ))->run($this->output);
    }

    /** Reads `--<name>=value`; any option outside $allowed is an error. */
    #[Throws(\InvalidArgumentException::class)]
    private function option(StringList $options, string $name, string $default, string ...$allowed): string
    {
        $value = $default;
        foreach ($options as $option) {
            $key = preg_match('/^--([a-z]+)=/', $option, $match) === 1 ? $match[1] : null;
            if ($key === null || !in_array($key, $allowed, true)) {
                throw new \InvalidArgumentException(sprintf("Unknown option \"%s\".\n\n%s", $option, self::USAGE));
            }
            if ($key === $name) {
                $value = substr($option, strlen($name) + 3);
            }
        }

        return $value;
    }

    private function usage(int $exitCode): int
    {
        ($exitCode === 0 ? $this->output : $this->errors)->line(self::USAGE);

        return $exitCode;
    }

    private function unknown(string $command): int
    {
        $this->errors->line(sprintf("Unknown command \"%s\".\n\n%s", $command, self::USAGE));

        return 1;
    }
}
