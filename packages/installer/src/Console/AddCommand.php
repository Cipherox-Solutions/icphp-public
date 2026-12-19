<?php

declare(strict_types=1);

namespace Icphp\Installer\Console;

use Icphp\Installer\Generate\ProjectGenerator;
use Icphp\Installer\Generate\ProjectWriter;
use Icphp\Installer\Project\DatabaseSelection;
use Icphp\Installer\Project\Module;
use Icphp\Installer\Project\ProjectState;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'add', description: 'Add a module to an existing project')]
final class AddCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->addArgument('module', InputArgument::REQUIRED, 'One of: ' . implode(', ', array_map(static fn (Module $m): string => $m->value, Module::cases())))
            ->addArgument('choice', InputArgument::OPTIONAL, 'tests: pest|phpunit, runtime: fpm|worker, database: relational|document|both, jobs: redis|database')
            ->addOption('dir', 'd', InputOption::VALUE_REQUIRED, 'Project directory', '.')
            ->addOption('orm', null, InputOption::VALUE_REQUIRED, 'database: doctrine (default), cycle or dbal')
            ->addOption('engine', null, InputOption::VALUE_REQUIRED, 'database: postgres (default), mysql, mariadb or sqlite');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            return $this->add($input, $io);
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::INVALID;
        } catch (\RuntimeException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }
    }

    private function add(InputInterface $input, SymfonyStyle $io): int
    {
        $moduleName = $input->getArgument('module');
        $choice = $input->getArgument('choice');
        $directory = $input->getOption('dir');
        if (!is_string($moduleName) || !is_string($directory) || ($choice !== null && !is_string($choice))) {
            throw new \InvalidArgumentException('Usage: icphp add <module> [choice] [--dir=.]');
        }
        $module = Module::parse($moduleName);
        $directory = rtrim(str_replace('\\', '/', $directory), '/');

        $state = ProjectState::read($directory);
        if ($state->options->has($module)) {
            $io->note(sprintf('Module "%s" is already in this project.', $module->value));

            return Command::SUCCESS;
        }
        if ($choice === null && $module->hasChoice() && $input->isInteractive()) {
            $choice = $this->askChoice($io, $module);
        }

        $before = $state->options;
        $options = $module === Module::Database
            ? $before->apply(DatabaseSelection::overrides($choice ?? 'relational', $this->optionString($input, 'orm'), $this->optionString($input, 'engine')))->withDependencies()
            : $before->enable($module, $choice)->withDependencies();
        $options->assertValid();
        $next = $state->withOptions($options);

        $written = (new ProjectWriter())->write($directory, ProjectGenerator::default()->generate($next), $next);

        $io->success(sprintf('Added %s.', $module->value));
        foreach ($options->addedSince($before) as $added) {
            if ($added !== $module) {
                $io->writeln(sprintf(' also enabled: <info>%s</info> (needed by %s)', $added->value, $module->value));
            }
        }
        (new Reporter($io))->summarize($written['results']);
        $io->writeln('Run `composer install` (and `composer install -d .cli` if tooling changed) to fetch the new packages.');

        return Command::SUCCESS;
    }

    private function optionString(InputInterface $input, string $name): ?string
    {
        $value = $input->getOption($name);

        return is_string($value) ? $value : null;
    }

    private function askChoice(SymfonyStyle $io, Module $module): string
    {
        $choices = match ($module) {
            Module::Tests => ['pest', 'phpunit'],
            Module::Runtime => ['fpm', 'worker'],
            Module::Database => ['relational', 'document', 'both'],
            Module::Jobs => ['redis', 'database'],
            default => throw new \LogicException(sprintf('Module %s has no choices.', $module->value)),
        };
        $answer = $io->choice(sprintf('%s?', ucfirst($module->value)), $choices, $choices[0]);

        return is_string($answer) ? $answer : $choices[0];
    }
}
