<?php

declare(strict_types=1);

namespace Icphp\RunFile;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\ActionDefinitionList;
use Icphp\Actions\Input;
use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringMap;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads a run file into steps: checks its shape and every action name, applies `defaults` and `${var}` variables,
 * and reports every problem with its path at once. The steps' inputs are validated later, by the Pipeline.
 */
final readonly class RunFileReader
{
    public const int VERSION = 1;
    public const string NAME_PATTERN = '[A-Za-z_][A-Za-z0-9_]*';

    private const string ROOT_KEYS = 'version, vars, defaults, steps';
    private const string STEP_KEYS = 'action, name, input';

    public function __construct(private ActionDefinitionList $actions)
    {
    }

    /** Reads the file; `overrides` replace declared variables, each value read as a YAML scalar ("2" is an int). */
    #[Throws(InvalidRunFile::class)]
    public function readFile(string $path, StringMap $overrides = new StringMap()): RunFile
    {
        $format = RunFileFormat::of($path);
        $contents = is_file($path) ? file_get_contents($path) : false;
        if ($contents === false) {
            throw InvalidRunFile::at('', sprintf('%s cannot be read.', $path));
        }

        return $this->read($contents, $format, $overrides);
    }

    #[Throws(InvalidRunFile::class)]
    public function read(string $contents, RunFileFormat $format, StringMap $overrides = new StringMap()): RunFile
    {
        $document = self::decode($contents, $format);
        $problems = new Problems();
        if (!self::isMap($document)) {
            throw InvalidRunFile::at('', 'A run file is a mapping with "steps" (and optionally version, vars, defaults).');
        }
        foreach (array_keys($document) as $key) {
            if (!in_array($key, ['version', 'vars', 'defaults', 'steps'], true)) {
                $problems->add(self::key('', $key), sprintf('Unknown key; a run file has %s.', self::ROOT_KEYS));
            }
        }
        $version = $document['version'] ?? self::VERSION;
        if ($version !== self::VERSION) {
            $problems->add('version', sprintf('Only version %d exists.', self::VERSION));
        }
        $variables = $this->variables($document['vars'] ?? [], $overrides, $problems);
        $defaults = $this->defaults($document['defaults'] ?? [], $problems);
        $steps = $this->steps($document['steps'] ?? null, $defaults, $variables, $problems);
        $problems->throwIfAny();

        return new RunFile($steps);
    }

    #[Throws(InvalidRunFile::class)]
    private static function decode(string $contents, RunFileFormat $format): mixed
    {
        try {
            return match ($format) {
                RunFileFormat::Yaml => Yaml::parse($contents, Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE),
                RunFileFormat::Json => json_decode($contents, true, 512, \JSON_THROW_ON_ERROR),
            };
        } catch (ParseException | \JsonException $error) {
            throw InvalidRunFile::at('', sprintf('Not valid %s: %s', $format->name, $error->getMessage()), $error);
        }
    }

    /** Declared variables with their overrides applied: the decoded `vars` mapping, checked. */
    private function variables(mixed $declared, StringMap $overrides, Problems $problems): mixed
    {
        if (!self::isMap($declared)) {
            $problems->add('vars', 'vars is a mapping of variable names to values.');

            return [];
        }
        foreach (array_keys($declared) as $name) {
            if (!self::isName($name)) {
                $problems->add(self::key('vars', $name), sprintf('A variable name matches %s.', self::NAME_PATTERN));
            }
        }
        foreach ($overrides as $name => $text) {
            if (!array_key_exists($name, $declared)) {
                $problems->add(self::key('vars', $name), 'Not declared in vars; only declared variables can be set from outside.');
                continue;
            }
            try {
                $declared[$name] = Yaml::parse($text, Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE);
            } catch (ParseException $error) {
                $problems->add(self::key('vars', $name), 'The value given is not a YAML value: ' . $error->getMessage());
            }
        }

        return $declared;
    }

    /** `defaults` by action id, each a mapping of input fields. */
    private function defaults(mixed $defaults, Problems $problems): mixed
    {
        if (!self::isMap($defaults)) {
            $problems->add('defaults', 'defaults is a mapping of action ids to input fields.');

            return [];
        }
        foreach ($defaults as $id => $input) {
            $path = self::key('defaults', $id);
            if ($this->action((string) $id) === null) {
                $problems->add($path, $this->unknownAction((string) $id));
            } elseif (!self::isMap($input)) {
                $problems->add($path, 'Defaults for an action are a mapping of its input fields.');
            }
        }

        return $defaults;
    }

    private function steps(mixed $steps, mixed $defaults, mixed $variables, Problems $problems): StepList
    {
        $list = new StepList();
        if (!is_array($steps) || !array_is_list($steps) || $steps === []) {
            $problems->add('steps', 'steps is a list with at least one step.');

            return $list;
        }
        foreach ($steps as $index => $step) {
            $path = sprintf('steps[%d]', $index);
            if (!self::isMap($step)) {
                $problems->add($path, 'A step is a mapping with "action" and optionally "name" and "input".');
                continue;
            }
            foreach (array_keys($step) as $key) {
                if (!in_array($key, ['action', 'name', 'input'], true)) {
                    $problems->add(self::key($path, $key), sprintf('Unknown key; a step has %s.', self::STEP_KEYS));
                }
            }
            $id = $step['action'] ?? null;
            $action = is_string($id) ? $this->action($id) : null;
            if ($action === null) {
                $problems->add($path . '.action', is_string($id) ? $this->unknownAction($id) : 'Each step names its action, for example billing.refund-payment.');
                continue;
            }
            $name = $step['name'] ?? $id;
            if (!is_string($name)) {
                $problems->add($path . '.name', 'A step name is a string.');
                continue;
            }
            $input = $step['input'] ?? [];
            if (!self::isMap($input)) {
                $problems->add($path . '.input', 'input is a mapping of the action\'s input fields.');
                continue;
            }
            $merged = self::merge(self::isMap($defaults) ? $defaults[$id] ?? [] : [], $input);
            $resolved = self::resolve($merged, $path . '.input', $variables, $problems);
            $list = $list->with(new Step($index, $name, $action, $resolved === [] ? Input::none() : Input::fromValues($resolved)));
        }

        return $list;
    }

    /** Replaces `${name}` placeholders: a whole-value placeholder keeps the variable's type, a partial one is text. */
    private static function resolve(mixed $value, string $path, mixed $variables, Problems $problems): mixed
    {
        if (is_array($value)) {
            $resolved = [];
            foreach ($value as $key => $item) {
                $resolved[$key] = self::resolve($item, array_is_list($value) ? sprintf('%s[%d]', $path, $key) : self::key($path, $key), $variables, $problems);
            }

            return $resolved;
        }
        if (!is_string($value) || !str_contains($value, '${')) {
            return $value;
        }
        if (preg_match('/^\$\{(' . self::NAME_PATTERN . ')\}$/', $value, $match) === 1) {
            return self::variable($match[1], $path, $variables, $problems);
        }

        return preg_replace_callback('/\$\$\{|\$\{([^}]*)\}/', static function (array $match) use ($path, $variables, $problems): string {
            if ($match[0] === '$${') {
                return '${';
            }
            $name = $match[1] ?? '';
            $variable = self::variable($name, $path, $variables, $problems);
            if (is_array($variable)) {
                $problems->add($path, sprintf('${%s} is a list or mapping; it can only be a whole value, not part of a string.', $name));

                return '';
            }

            return match (true) {
                is_bool($variable) => $variable ? 'true' : 'false',
                is_int($variable), is_float($variable), is_string($variable) => (string) $variable,
                default => '',
            };
        }, $value);
    }

    private static function variable(string $name, string $path, mixed $variables, Problems $problems): mixed
    {
        if (!self::isName($name)) {
            $problems->add($path, sprintf('"${%s}" is not a variable; names match %s, and $${ writes a literal ${.', $name, self::NAME_PATTERN));

            return null;
        }
        if (!self::isMap($variables) || !array_key_exists($name, $variables)) {
            $problems->add($path, sprintf('${%s} is not declared in vars.', $name));

            return null;
        }

        return $variables[$name];
    }

    /** Mappings merge key by key; anything else (scalars, lists) is replaced by the step's value. */
    private static function merge(mixed $base, mixed $over): mixed
    {
        if (!self::isMap($base) || !self::isMap($over)) {
            return $over;
        }
        foreach ($over as $key => $value) {
            $base[$key] = array_key_exists($key, $base) ? self::merge($base[$key], $value) : $value;
        }

        return $base;
    }

    private function action(string $id): ?ActionDefinition
    {
        foreach ($this->actions as $action) {
            if ($action->name->id() === $id) {
                return $action;
            }
        }

        return null;
    }

    private function unknownAction(string $id): string
    {
        $ids = array_map(static fn (ActionDefinition $action): string => $action->name->id(), $this->actions->toArray());
        $closest = '';
        $distance = \PHP_INT_MAX;
        foreach ($ids as $candidate) {
            $candidateDistance = levenshtein($id, $candidate);
            if ($candidateDistance < $distance) {
                [$closest, $distance] = [$candidate, $candidateDistance];
            }
        }
        $hint = $closest !== '' && $distance <= 3 ? sprintf(' Did you mean "%s"?', $closest) : '';

        return sprintf('No action "%s" can run here.%s', $id, $hint);
    }

    /**
     * A mapping: a PHP array that is not a non-empty list ({} and [] both decode to an empty array).
     *
     * @phpstan-assert-if-true array<array-key, mixed> $value
     */
    private static function isMap(mixed $value): bool
    {
        return is_array($value) && ($value === [] || !array_is_list($value));
    }

    private static function isName(mixed $name): bool
    {
        return is_string($name) && preg_match('/^' . self::NAME_PATTERN . '$/', $name) === 1;
    }

    private static function key(string $path, int|string $key): string
    {
        $key = (string) $key;
        $segment = $key;
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_-]*$/', $key) !== 1) {
            $segment = '"' . addcslashes($key, '"\\') . '"';
        }
        if ($path === '') {
            return $segment;
        }

        return str_starts_with($segment, '"') ? sprintf('%s[%s]', $path, $segment) : $path . '.' . $segment;
    }
}
