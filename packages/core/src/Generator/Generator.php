<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;

/** Writes every List, Map and Result class the project names, and deletes generated files nothing names. */
final readonly class Generator
{
    public function __construct(
        private Config $config,
        private SourceScanner $scanner,
        private TypePlanner $planner,
        private Renderer $renderer,
    ) {
    }

    public static function create(Config $config): self
    {
        return new self($config, new SourceScanner($config), new TypePlanner($config), new Renderer());
    }

    #[Throws(GeneratorException::class)]
    public function generate(): GenerationReport
    {
        return $this->run(write: true);
    }

    #[Throws(GeneratorException::class)]
    public function check(): GenerationReport
    {
        return $this->run(write: false);
    }

    #[Throws(GeneratorException::class)]
    private function run(bool $write): GenerationReport
    {
        $scan = $this->scanner->scan();
        $specs = $this->planner->plan($scan);
        $written = new StringList();
        $stale = new StringList();
        $planned = [];
        foreach ($specs as $spec) {
            $planned[$spec->path] = true;
            $code = $this->renderer->render($spec);
            $relative = $this->config->relativePath($spec->path);
            $current = $this->current($spec->path);
            if ($current === $code) {
                continue;
            }
            if ($write) {
                $this->write($spec->path, $code);
                $written = $written->with($relative);
            } else {
                $stale = $stale->with($current === null ? $relative . ' is missing' : $relative . ' is out of date');
            }
        }

        $deleted = new StringList();
        foreach ($scan->generatedFiles as $file) {
            if (array_key_exists($file, $planned)) {
                continue;
            }
            $relative = $this->config->relativePath($file);
            if ($write) {
                if (!unlink($file)) {
                    throw GeneratorException::because(sprintf('Cannot delete the orphaned generated file %s.', $relative));
                }
                $deleted = $deleted->with($relative);
            } else {
                $stale = $stale->with($relative . ' is generated but nothing names it');
            }
        }

        return new GenerationReport($written, $deleted, $stale);
    }

    /** The file's current content with LF line endings, or null when it does not exist. */
    #[Throws(GeneratorException::class)]
    private function current(string $path): ?string
    {
        if (!is_file($path)) {
            return null;
        }
        $code = file_get_contents($path);
        if ($code === false) {
            throw GeneratorException::because(sprintf('Cannot read %s.', $this->config->relativePath($path)));
        }
        if (!GeneratedFile::hasMarker($code)) {
            throw GeneratorException::because(sprintf(
                '%s exists and was not written by the generator. Rename that class or move it, so the generated one can take its place.',
                $this->config->relativePath($path),
            ));
        }

        return str_replace("\r\n", "\n", $code);
    }

    #[Throws(GeneratorException::class)]
    private function write(string $path, string $code): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0o777, true) && !is_dir($directory)) {
            throw GeneratorException::because(sprintf('Cannot create %s.', $this->config->relativePath($directory)));
        }
        if (file_put_contents($path, $code) === false) {
            throw GeneratorException::because(sprintf('Cannot write %s.', $this->config->relativePath($path)));
        }
    }
}
