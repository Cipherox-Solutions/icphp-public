<?php

declare(strict_types=1);

namespace Icphp\Core\Console;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\Generator\Config;
use Icphp\Core\Generator\Generator;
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
          check                            Fail when generated types are missing, stale or orphaned.
          watch [--interval=500]           On save: Rector safe fixes, then generate. Runs until stopped.
          warnings [--configuration=FILE]  Advisory PHPStan pass with the warning rules. Exits 0.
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
                'check' => $this->check(),
                'watch' => $this->watch($this->option($options, 'interval', '500')),
                'warnings' => (new WarningsPass($this->root, $this->option($options, 'configuration', 'phpstan.neon')))->run($this->output),
                null, 'help', '--help', '-h' => $this->usage($command === null ? 1 : 0),
                default => $this->unknown($command),
            };
        } catch (GeneratorException | \InvalidArgumentException $problem) {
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

    #[Throws(GeneratorException::class)]
    private function check(): int
    {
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
    private function option(StringList $options, string $name, string $default): string
    {
        $value = $default;
        foreach ($options as $option) {
            if (str_starts_with($option, '--' . $name . '=')) {
                $value = substr($option, strlen($name) + 3);
            } else {
                throw new \InvalidArgumentException(sprintf("Unknown option \"%s\".\n\n%s", $option, self::USAGE));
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
