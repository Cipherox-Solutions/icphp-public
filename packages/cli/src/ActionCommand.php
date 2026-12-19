<?php

declare(strict_types=1);

namespace Icphp\Cli;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\Caller;
use Icphp\Actions\Input;
use Icphp\Actions\Outcome;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Schema\JsonSchema;
use Icphp\Core\StringMap;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * One action as a console command. Scalar input fields are options (amountCents → --amount-cents);
 * --input takes the whole input as JSON instead. Prints the envelope; exits 0 when ok, 1 otherwise.
 */
final class ActionCommand extends Command
{
    private const string INPUT = 'input';

    private StringMap $options;

    public function __construct(private readonly ActionDefinition $action, private readonly Pipeline $pipeline, private readonly Caller $caller)
    {
        $this->options = new StringMap();
        parent::__construct($action->name->command());
    }

    #[\Override]
    protected function configure(): void
    {
        $this->setDescription($this->action->description);
        $this->addOption(self::INPUT, null, InputOption::VALUE_REQUIRED, 'The whole input as a JSON object, instead of the options.');
        foreach (JsonSchema::forInput($this->action)->properties() as $field => $property) {
            $type = $property->schema->type();
            if (!in_array($type, ['string', 'integer', 'number', 'boolean'], true)) {
                continue;
            }
            $option = self::kebab($field);
            $this->options = $this->options->with($option, $field);
            $description = trim(sprintf('%s %s%s', $type, $property->required ? '(required) ' : '', $property->schema->description()));
            if ($type === 'boolean') {
                $this->addOption($option, null, InputOption::VALUE_NEGATABLE, $description);
            } else {
                $this->addOption($option, null, InputOption::VALUE_REQUIRED, $description);
            }
        }
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $outcome = $this->outcome($input);
        $output->writeln($outcome->toJson(pretty: true));

        return $outcome->isOk() ? Command::SUCCESS : Command::FAILURE;
    }

    private function outcome(InputInterface $input): Outcome
    {
        $values = new StringMap();
        foreach ($this->options as $option => $field) {
            $value = $input->getOption($option);
            if (is_bool($value)) {
                $values = $values->with($field, $value ? '1' : '0');
            } elseif (is_string($value)) {
                $values = $values->with($field, $value);
            }
        }
        $json = $input->getOption(self::INPUT);
        if (is_string($json)) {
            if (!$values->isEmpty()) {
                return Outcome::malformed('Give either --input or the field options, not both.');
            }
            try {
                return $this->pipeline->run($this->action, Input::fromJson($json), $this->caller);
            } catch (\JsonException $error) {
                return Outcome::malformed('--input is not valid JSON: ' . $error->getMessage());
            }
        }

        return $this->pipeline->run($this->action, $values->isEmpty() ? Input::none() : Input::fromText($values), $this->caller);
    }

    private static function kebab(string $field): string
    {
        return strtolower((string) preg_replace('/(?<=[a-z0-9])([A-Z])/', '-$1', $field));
    }
}
