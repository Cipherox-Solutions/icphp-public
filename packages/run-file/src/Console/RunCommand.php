<?php

declare(strict_types=1);

namespace Icphp\RunFile\Console;

use Icphp\Actions\Normalizer;
use Icphp\Core\StringMap;
use Icphp\RunFile\InvalidRunFile;
use Icphp\RunFile\RunFileReader;
use Icphp\RunFile\RunFiles;
use Icphp\RunFile\Runner;
use Icphp\RunFile\RunReport;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `run <file> [--plan] [--var name=value] [--remote=URL [--prefix=/rest]]`: prints the report as JSON and exits 0
 * when every step is ok. The remote bearer token comes from ICPHP_REMOTE_TOKEN, never an option.
 */
final class RunCommand extends Command
{
    public const string TOKEN_VARIABLE = 'ICPHP_REMOTE_TOKEN';

    public function __construct(private readonly RunFiles $runFiles)
    {
        parent::__construct('file:run');
    }

    #[\Override]
    protected function configure(): void
    {
        $this->setDescription('Run a YAML or JSON run file: its steps as action calls, here or on a remote app over REST.');
        $this->addArgument('file', InputArgument::REQUIRED, 'The run file (.yaml, .yml or .json).');
        $this->addOption('plan', null, InputOption::VALUE_NONE, 'Dry run: check every step, and show what actions with a plan() would do.');
        $this->addOption('var', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Set a declared variable: name=value (value read as YAML, so 2 is an int).');
        $this->addOption('remote', null, InputOption::VALUE_REQUIRED, 'Base URL of a running app; steps go over its REST surface. Token from ' . self::TOKEN_VARIABLE . '.');
        $this->addOption('prefix', null, InputOption::VALUE_REQUIRED, 'The REST surface\'s path prefix on the remote app, for example /rest.', '');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $file = $input->getArgument('file');
        $remote = $input->getOption('remote');
        $prefix = $input->getOption('prefix');
        if (!is_string($file) || !is_string($prefix)) {
            throw new \LogicException('The run command lost its file or prefix argument.');
        }
        $target = is_string($remote) ? $this->runFiles->remote($remote, $prefix, self::token()) : $this->runFiles->local();
        try {
            $runFile = new RunFileReader($target->actions())->readFile($file, self::variables($input));
        } catch (InvalidRunFile $error) {
            $output->writeln(Normalizer::toJson(self::problems($error), pretty: true));

            return Command::FAILURE;
        }
        $runner = new Runner($target);
        $report = $input->getOption('plan') === true ? $runner->plan($runFile) : $runner->run($runFile);
        $output->writeln(Normalizer::toJson(self::report($report), pretty: true));

        return $report->isOk() ? Command::SUCCESS : Command::FAILURE;
    }

    /** --var name=value pairs; a pair without "=" is reported as a problem on the variable. */
    private static function variables(InputInterface $input): StringMap
    {
        $variables = new StringMap();
        $pairs = $input->getOption('var');
        foreach (is_array($pairs) ? $pairs : [] as $pair) {
            if (!is_string($pair) || !str_contains($pair, '=')) {
                throw new \InvalidArgumentException(sprintf('--var takes name=value, got "%s".', is_string($pair) ? $pair : get_debug_type($pair)));
            }
            $at = (int) strpos($pair, '=');
            $variables = $variables->with(substr($pair, 0, $at), substr($pair, $at + 1));
        }

        return $variables;
    }

    private static function token(): string
    {
        $token = getenv(self::TOKEN_VARIABLE);

        return is_string($token) ? $token : '';
    }

    private static function problems(InvalidRunFile $error): \stdClass
    {
        $problems = [];
        foreach ($error->problems as $problem) {
            $entry = new \stdClass();
            $entry->path = $problem->path;
            $entry->message = $problem->message;
            $problems[] = $entry;
        }
        $result = new \stdClass();
        $result->ok = false;
        $result->problems = $problems;

        return $result;
    }

    private static function report(RunReport $report): \stdClass
    {
        $steps = [];
        foreach ($report->steps as $stepReport) {
            $entry = new \stdClass();
            $entry->path = $stepReport->step->path();
            $entry->name = $stepReport->step->name;
            $entry->action = $stepReport->step->action->name->id();
            $entry->status = $stepReport->status->value;
            if ($stepReport->outcome !== null) {
                $entry->outcome = $stepReport->outcome->envelope();
            }
            if ($stepReport->problem !== '') {
                $entry->problem = $stepReport->problem;
            }
            $steps[] = $entry;
        }
        $result = new \stdClass();
        $result->ok = $report->isOk();
        $result->steps = $steps;

        return $result;
    }
}
