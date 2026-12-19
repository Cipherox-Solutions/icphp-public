<?php

declare(strict_types=1);

namespace Icphp\Core\Watch;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\Console\Output;
use Icphp\Core\Generator\Config;
use Icphp\Core\Generator\GeneratedFile;
use Icphp\Core\Generator\GenerationReport;
use Icphp\Core\Generator\Generator;
use Icphp\Core\Generator\GeneratorException;
use Icphp\Core\Generator\SourceScanner;
use Icphp\Core\IntMap;
use Icphp\Core\StringList;

/**
 * Polls the source paths. On each save it runs the fixer on the saved hand-written files, then the generator.
 * Problems are reported and watching goes on, so a half-written file never stops the watcher.
 */
final class Watcher
{
    private IntMap $modified;

    private readonly SourceScanner $scanner;

    #[Throws(\InvalidArgumentException::class)]
    public function __construct(
        private readonly Config $config,
        private readonly Generator $generator,
        private readonly Fixer $fixer,
        private readonly int $intervalMilliseconds = 500,
    ) {
        if ($intervalMilliseconds < 50) {
            throw new \InvalidArgumentException('The watch interval must be at least 50 milliseconds.');
        }
        $this->scanner = new SourceScanner($config);
        $this->modified = new IntMap();
    }

    #[Throws(GeneratorException::class)]
    public function run(Output $output): never
    {
        $output->line($this->start()->summary());
        while (true) {
            usleep($this->intervalMilliseconds * 1000);
            $messages = $this->tick();
            foreach ($messages as $message) {
                $output->line($message);
            }
        }
    }

    /** Generates once and remembers the current file times; the first tick reports only later saves. */
    #[Throws(GeneratorException::class)]
    public function start(): GenerationReport
    {
        $report = $this->generator->generate();
        $this->modified = $this->snapshot();

        return $report;
    }

    /** One poll: returns what happened, one message per line. */
    public function tick(): StringList
    {
        $messages = new StringList();
        try {
            $current = $this->snapshot();
            $saved = $this->savedFiles($current);
            if ($saved->isEmpty()) {
                $this->modified = $current;

                return $messages;
            }
            foreach ($saved as $file) {
                $messages = $messages->with('saved   ' . $this->config->relativePath($file));
            }
            $this->fixer->fix(...$saved->toArray());
            $report = $this->generator->generate();
            if (!$report->isClean()) {
                $messages = $messages->with($report->summary());
            }
        } catch (GeneratorException | WatchException $problem) {
            $messages = $messages->with('error   ' . $problem->getMessage());
        }
        $this->modified = $this->snapshotOrEmpty();

        return $messages;
    }

    private function savedFiles(IntMap $current): StringList
    {
        $saved = new StringList();
        foreach ($current as $file => $time) {
            if (!$this->modified->has($file) || $this->modified->get($file) !== $time) {
                $saved = $saved->with($file);
            }
        }

        return $saved;
    }

    #[Throws(GeneratorException::class)]
    private function snapshot(): IntMap
    {
        clearstatcache();
        $times = new IntMap();
        foreach ($this->scanner->files() as $file) {
            $time = filemtime($file);
            if ($time !== false && !GeneratedFile::isGenerated($file)) {
                $times = $times->with($file, $time);
            }
        }

        return $times;
    }

    private function snapshotOrEmpty(): IntMap
    {
        try {
            return $this->snapshot();
        } catch (GeneratorException) {
            return $this->modified;
        }
    }
}
