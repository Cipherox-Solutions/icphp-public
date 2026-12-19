<?php

declare(strict_types=1);

namespace Icphp\Client;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/** `client:generate <file> [--check]`: writes the typed client, or fails when the file is not what it would write. */
final class GenerateCommand extends Command
{
    public function __construct(private readonly TypeScriptClient $client)
    {
        parent::__construct('client:generate');
    }

    #[\Override]
    protected function configure(): void
    {
        $this->setDescription('Writes the typed TypeScript client for the actions exposed to REST.')
            ->addArgument('file', InputArgument::REQUIRED, 'Where to write it, for example frontend/src/client.ts.')
            ->addOption('check', null, InputOption::VALUE_NONE, 'Fail when the file is missing or stale instead of writing it.');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $file = $input->getArgument('file');
        if (!is_string($file) || $file === '') {
            throw new \LogicException('The file argument is required.');
        }
        $code = $this->client->generate();
        $current = is_file($file) ? file_get_contents($file) : false;
        if ($input->getOption('check') === true) {
            if ($current !== $code) {
                $output->writeln(sprintf('<error>%s is %s; run client:generate %s.</error>', $file, $current === false ? 'missing' : 'stale', $file));

                return self::FAILURE;
            }
            $output->writeln(sprintf('%s is up to date.', $file));

            return self::SUCCESS;
        }
        if ($current === $code) {
            $output->writeln(sprintf('%s is up to date.', $file));

            return self::SUCCESS;
        }
        self::write($file, $code);
        $output->writeln(sprintf('Wrote %s.', $file));

        return self::SUCCESS;
    }

    private static function write(string $file, string $code): void
    {
        $directory = dirname($file);
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Cannot create the directory "%s".', $directory));
        }
        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (file_put_contents($temporary, $code) === false || !rename($temporary, $file)) {
            throw new \RuntimeException(sprintf('Cannot write "%s".', $file));
        }
    }
}
