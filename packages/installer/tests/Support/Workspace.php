<?php

declare(strict_types=1);

namespace Icphp\Installer\Tests\Support;

use Icphp\Installer\Console\AddCommand;
use Icphp\Installer\Console\NewCommand;
use Icphp\Installer\Project\JsonObject;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/** A temporary directory that is removed with it, plus helpers to drive the installer against it. */
final class Workspace
{
    private function __construct(public readonly string $path) {}

    public static function create(): self
    {
        $path = sys_get_temp_dir() . '/icphp-installer-' . bin2hex(random_bytes(6));
        mkdir($path, 0o755, true);

        return new self($path);
    }

    public function project(string $name = 'my-app'): string
    {
        return $this->path . '/' . $name;
    }

    /**
     * @param array<string, string|bool> $options
     * @return array{int, string}
     */
    public function newProject(array $options, string $name = 'my-app'): array
    {
        $tester = new CommandTester((new Application())->addCommand(new NewCommand()) ?? throw new \LogicException('no command'));
        $input = ['name' => $this->project($name)];
        foreach ($options as $key => $value) {
            $input['--' . $key] = $value;
        }
        $exit = $tester->execute($input, ['interactive' => false]);

        return [$exit, $tester->getDisplay()];
    }

    /**
     * @param array<string, string> $options
     * @return array{int, string}
     */
    public function add(string $module, ?string $choice = null, string $name = 'my-app', array $options = []): array
    {
        $tester = new CommandTester((new Application())->addCommand(new AddCommand()) ?? throw new \LogicException('no command'));
        $input = ['module' => $module, '--dir' => $this->project($name)];
        if ($choice !== null) {
            $input['choice'] = $choice;
        }
        foreach ($options as $key => $value) {
            $input['--' . $key] = $value;
        }
        $exit = $tester->execute($input, ['interactive' => false]);

        return [$exit, $tester->getDisplay()];
    }

    public function has(string $relative, string $name = 'my-app'): bool
    {
        return file_exists($this->project($name) . '/' . $relative);
    }

    public function read(string $relative, string $name = 'my-app'): string
    {
        $content = file_get_contents($this->project($name) . '/' . $relative);

        return $content === false ? throw new \RuntimeException('Cannot read ' . $relative) : $content;
    }

    public function json(string $relative, string $name = 'my-app'): JsonObject
    {
        return JsonObject::parse($this->read($relative, $name), $relative);
    }

    /** @return list<string> every file under the project, relative, sorted */
    public function tree(string $name = 'my-app'): array
    {
        $root = $this->project($name);
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile()) {
                $files[] = substr(str_replace('\\', '/', $file->getPathname()), strlen($root) + 1);
            }
        }
        sort($files);

        return $files;
    }

    public function remove(): void
    {
        self::delete($this->path);
    }

    private static function delete(string $path): void
    {
        if (is_file($path) || is_link($path)) {
            unlink($path);

            return;
        }
        $entries = scandir($path);
        foreach ($entries === false ? [] : $entries as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                self::delete($path . '/' . $entry);
            }
        }
        rmdir($path);
    }
}
