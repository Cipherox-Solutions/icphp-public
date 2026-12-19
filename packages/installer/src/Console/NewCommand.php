<?php

declare(strict_types=1);

namespace Icphp\Installer\Console;

use Icphp\Installer\Generate\ProjectGenerator;
use Icphp\Installer\Generate\ProjectWriter;
use Icphp\Installer\Project\Kit;
use Icphp\Installer\Project\ManagedHashes;
use Icphp\Installer\Project\OptionOverrides;
use Icphp\Installer\Project\ProjectIdentity;
use Icphp\Installer\Project\ProjectOptions;
use Icphp\Installer\Project\ProjectState;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'new', description: 'Create a project that already passes every rule')]
final class NewCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->addArgument('name', InputArgument::REQUIRED, 'Project name (kebab-case) or a path ending in it, e.g. my-app')
            ->addOption('kit', 'k', InputOption::VALUE_REQUIRED, 'light, standard, full or custom')
            ->addOption('vendor', null, InputOption::VALUE_REQUIRED, 'Composer vendor', 'app')
            ->addOption('namespace', null, InputOption::VALUE_REQUIRED, 'Root PHP namespace', 'App')
            ->addOption('core-path', null, InputOption::VALUE_REQUIRED, 'Path repository for icphp/core (local development), e.g. ../core')
            ->addOption('install', null, InputOption::VALUE_NONE, 'Run composer install and the first generate afterwards')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Write into a directory that is not empty (existing files are kept)');
        ModuleFlags::define($this);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            return $this->create($input, $io);
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::INVALID;
        } catch (\RuntimeException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }
    }

    private function create(InputInterface $input, SymfonyStyle $io): int
    {
        $path = $this->stringArgument($input, 'name');
        $directory = $this->absolute($path);
        $identity = ProjectIdentity::fromName(
            basename($directory),
            $this->stringOption($input, 'vendor'),
            $this->stringOption($input, 'namespace'),
        );
        $this->assertWritable($directory, (bool) $input->getOption('force'));

        $overrides = ModuleFlags::read($input);
        $kit = $this->kit($input, $io, $overrides);
        $options = ProjectOptions::forKit($kit)->apply($overrides);
        if ($kit === Kit::Custom && $input->isInteractive()) {
            $options = (new Prompter($io))->modules($options, $overrides);
        }
        $options->assertValid();

        $state = new ProjectState($identity, $options, $this->stringOption($input, 'core-path'), ManagedHashes::empty());
        $files = ProjectGenerator::default()->generate($state);
        $written = (new ProjectWriter())->write($directory, $files, $state);

        $io->success(sprintf('Created %s (%s kit, %d files).', $identity->name, $kit->value, count($written['results']) + 1));
        (new Reporter($io))->summarize($written['results']);

        if ($input->getOption('install') === true) {
            (new ComposerRunner($io->writeln(...)))->installAndGenerate($directory);
        } else {
            $io->section('Next');
            $io->listing([
                sprintf('cd %s', $path),
                'composer install -d .cli && composer install',
                sprintf('./%s generate   # writes the generated List/Map/Result types', $identity->name),
                sprintf('./%s check', $identity->name),
            ]);
        }

        return Command::SUCCESS;
    }

    private function kit(InputInterface $input, SymfonyStyle $io, OptionOverrides $overrides): Kit
    {
        $given = $this->stringOption($input, 'kit');
        if ($given !== null) {
            return Kit::parse($given);
        }
        if ($input->isInteractive()) {
            return (new Prompter($io))->kit();
        }
        if (!$overrides->isEmpty()) {
            return Kit::Custom;
        }

        throw new \InvalidArgumentException('Pass --kit=light|standard|full|custom, or module flags, when running without questions.');
    }

    private function assertWritable(string $directory, bool $force): void
    {
        if (!file_exists($directory)) {
            return;
        }
        if (!is_dir($directory)) {
            throw new \InvalidArgumentException(sprintf('%s exists and is not a directory.', $directory));
        }
        $entries = scandir($directory);
        if ($entries === false) {
            throw new \RuntimeException(sprintf('Cannot read %s.', $directory));
        }
        if (count($entries) > 2 && !$force) {
            throw new \InvalidArgumentException(sprintf('%s is not empty. Pick another name or pass --force to keep existing files and add the rest.', $directory));
        }
    }

    private function absolute(string $path): string
    {
        $isAbsolute = str_starts_with($path, '/') || preg_match('#^[A-Za-z]:[\\\\/]#', $path) === 1;
        $cwd = getcwd();
        if ($cwd === false) {
            throw new \RuntimeException('Cannot read the current directory.');
        }

        return rtrim(str_replace('\\', '/', $isAbsolute ? $path : $cwd . '/' . $path), '/');
    }

    private function stringArgument(InputInterface $input, string $name): string
    {
        $value = $input->getArgument($name);

        return is_string($value) ? $value : throw new \InvalidArgumentException(sprintf('Argument "%s" is required.', $name));
    }

    private function stringOption(InputInterface $input, string $name): ?string
    {
        $value = $input->getOption($name);

        return is_string($value) ? $value : null;
    }
}
