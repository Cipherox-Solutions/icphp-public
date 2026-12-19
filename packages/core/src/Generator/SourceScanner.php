<?php

declare(strict_types=1);

namespace Icphp\Core\Generator;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;
use PhpParser\ErrorHandler\Collecting;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitor\ParentConnectingVisitor;
use PhpParser\Parser;
use PhpParser\ParserFactory;

/** Parses every PHP file under the configured paths and records declarations and class references. */
final readonly class SourceScanner
{
    private Parser $parser;

    public function __construct(private Config $config)
    {
        if (!class_exists(ParserFactory::class)) {
            throw new \LogicException('The generator needs nikic/php-parser: composer require --dev nikic/php-parser');
        }
        $this->parser = (new ParserFactory())->createForNewestSupportedVersion();
    }

    #[Throws(GeneratorException::class)]
    public function scan(): ScanResult
    {
        $result = new ScanResult(new ClassInfoMap(), new ReferenceList(), new StringList());
        foreach ($this->files() as $file) {
            $result = $result->merge($this->scanFile($file));
        }

        return $result;
    }

    #[Throws(GeneratorException::class)]
    public function scanFile(string $file): ScanResult
    {
        $code = file_get_contents($file);
        if ($code === false) {
            throw GeneratorException::because(sprintf('Cannot read %s.', $this->config->relativePath($file)));
        }
        $generated = GeneratedFile::hasMarker($code);
        $errors = new Collecting();
        $statements = $this->parser->parse($code, $errors) ?? [];
        if ($errors->hasErrors()) {
            throw GeneratorException::because(sprintf('%s does not parse: %s', $this->config->relativePath($file), implode('; ', array_map(static fn (\PhpParser\Error $error): string => $error->getMessage(), $errors->getErrors()))));
        }
        $visitor = new FileVisitor($file, $generated);
        $traverser = new NodeTraverser(new NameResolver(), new ParentConnectingVisitor(), $visitor);
        $traverser->traverse($statements);

        return new ScanResult(
            $visitor->classes(),
            $generated ? new ReferenceList() : $visitor->references(),
            $generated ? new StringList($file) : new StringList(),
        );
    }

    #[Throws(GeneratorException::class)]
    public function files(): StringList
    {
        $files = [];
        foreach ($this->config->paths as $path) {
            $directory = $this->config->absolutePath($path);
            if (!is_dir($directory)) {
                throw GeneratorException::because(sprintf('Path "%s" from %s is not a directory.', $path, Config::FILE));
            }
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::UNIX_PATHS),
            );
            foreach ($iterator as $file) {
                if ($file instanceof \SplFileInfo && $file->isFile() && $file->getExtension() === 'php') {
                    $files[] = str_replace('\\', '/', $file->getPathname());
                }
            }
        }
        $files = array_values(array_unique($files));
        sort($files);

        return new StringList(...$files);
    }
}
