<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

use Icphp\Installer\Project\ProjectState;
use Icphp\Installer\Render\Context;
use Icphp\Installer\Render\Template;

/** Renders every file a project's options call for, in memory. Nothing touches the disk here. */
final readonly class ProjectGenerator
{
    public function __construct(private string $stubsDirectory, private Template $template = new Template()) {}

    public static function default(): self
    {
        return new self(dirname(__DIR__, 2) . '/stubs');
    }

    public function generate(ProjectState $state): FileList
    {
        $state->options->assertValid();
        $context = Context::for($state->identity, $state->options, $state->corePath);
        $files = new FileList();

        foreach (Manifest::specs() as $spec) {
            if (!$context->test($spec->when)) {
                continue;
            }
            $target = $this->template->render($spec->target, $context);
            $content = $spec->stub === null ? '' : ($spec->raw ? $this->stub($spec->stub) : $this->template->render($this->stub($spec->stub), $context));
            if (str_ends_with($target, '.bat')) {
                $content = str_replace("\n", "\r\n", $content);
            }
            $files->add(new GeneratedFile($target, $content, $spec->kind, $spec->executable));
        }

        $composer = new ComposerFactory($state->identity, $state->options, $state->corePath);
        $files->add(new GeneratedFile('composer.json', $composer->root()->toJson(), FileKind::Merged));
        $files->add(new GeneratedFile('.cli/composer.json', $composer->cli()->toJson(), FileKind::Merged));

        return $files;
    }

    private function stub(string $name): string
    {
        $path = $this->stubsDirectory . '/' . $name . '.stub';
        $content = is_file($path) ? file_get_contents($path) : false;
        if ($content === false) {
            throw new \RuntimeException(sprintf('Stub not found: %s', $path));
        }

        return $content;
    }
}
