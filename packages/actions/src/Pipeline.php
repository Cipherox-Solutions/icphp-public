<?php

declare(strict_types=1);

namespace Icphp\Actions;

use CuyZ\Valinor\Mapper\MappingError;
use CuyZ\Valinor\Mapper\TreeMapper;
use CuyZ\Valinor\MapperBuilder;
use Icphp\Actions\Effect\Effects;
use Icphp\Core\Result;
use Icphp\Core\StringList;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

/**
 * The one path every surface takes: permission check (deny by default), validation, invoke, map the result.
 * Stateless, so one instance serves every request of a long-running worker.
 */
final readonly class Pipeline
{
    private TreeMapper $mapper;

    private TreeMapper $textMapper;

    public function __construct(private ContainerInterface $container)
    {
        $this->mapper = new MapperBuilder()->mapper();
        $this->textMapper = new MapperBuilder()->allowScalarValueCasting()->mapper();
    }

    public function run(ActionDefinition $action, Input $input, Caller $caller): Outcome
    {
        $call = $this->prepare($action, $input, $caller);

        return $call->isRefused() ? $call->refusal() : $this->invoke($call);
    }

    /** Checks the permission, then validates the input. Jobs call this when queuing, so bad calls never reach a worker. */
    public function prepare(ActionDefinition $action, Input $input, Caller $caller): Call
    {
        if (!$action->isCallableBy($caller)) {
            $refusal = !$action->isPublic && $action->permission !== null && !$caller->isAuthenticated()
                ? Outcome::unauthenticated()
                : Outcome::denied();

            return Call::refused($action, $caller, $refusal);
        }
        $mapped = $this->map($action, $input);

        return $mapped instanceof StringListMap ? Call::refused($action, $caller, Outcome::invalid($mapped)) : Call::allowed($action, $caller, $mapped);
    }

    /** The input's field errors without a permission check (empty when valid), for callers that check elsewhere. */
    public function inputErrors(ActionDefinition $action, Input $input): StringListMap
    {
        $mapped = $this->map($action, $input);

        return $mapped instanceof StringListMap ? $mapped : new StringListMap();
    }

    public function invoke(Call $call): Outcome
    {
        if ($call->isRefused()) {
            return $call->refusal();
        }
        $instance = $this->instance($call->action);
        $effects = new Effects();
        $arguments = [];
        foreach (new \ReflectionMethod($instance, '__invoke')->getParameters() as $parameter) {
            $type = $parameter->getType();
            $arguments[] = $type instanceof \ReflectionNamedType && $type->getName() === Effects::class ? $effects : $call->input;
        }
        $returned = self::call($instance, '__invoke', ...$arguments);

        return self::outcome($returned, $effects);
    }

    /** A dry run: calls the action's plan() with the validated input; the value says what __invoke() would do. */
    public function plan(Call $call): Outcome
    {
        if ($call->isRefused()) {
            return $call->refusal();
        }
        if (!$call->action->plans) {
            throw new \LogicException(sprintf('Action %s has no plan() method; check ActionDefinition::$plans first.', $call->action->name->id()));
        }
        $instance = $this->instance($call->action);
        $returned = $call->input === null ? self::call($instance, 'plan') : self::call($instance, 'plan', $call->input);

        return self::outcome($returned, new Effects());
    }

    /** The validated input DTO (null for an action without input), or its field errors. */
    private function map(ActionDefinition $action, Input $input): ?object
    {
        if ($action->inputClass === null) {
            return $input->isEmpty() ? null : new StringListMap()->with('*root*', new StringList('This action takes no input.'));
        }
        $mapper = $input->isText ? $this->textMapper : $this->mapper;
        try {
            $dto = $mapper->map($action->inputClass, $input->values ?? []);
        } catch (MappingError $error) {
            return self::fieldErrors($error);
        }
        if (!is_object($dto)) {
            throw new \LogicException(sprintf('Input of %s did not map to an object.', $action->name->id()));
        }

        return $dto;
    }

    private function instance(ActionDefinition $action): object
    {
        try {
            $instance = $this->container->get($action->class);
        } catch (ContainerExceptionInterface $error) {
            throw new \LogicException(sprintf('The container cannot build action %s: %s', $action->class, $error->getMessage()), 0, $error);
        }
        if (!$instance instanceof $action->class) {
            throw new \LogicException(sprintf('The container returned %s for action %s.', get_debug_type($instance), $action->class));
        }

        return $instance;
    }

    private static function call(object $instance, string $name, mixed ...$arguments): mixed
    {
        $method = [$instance, $name];
        if (!is_callable($method)) {
            throw new \LogicException(sprintf('Action %s has no public %s() method.', $instance::class, $name));
        }

        return $method(...$arguments);
    }

    private static function outcome(mixed $returned, Effects $effects): Outcome
    {
        if (!$returned instanceof Result) {
            return Outcome::ok($returned, $effects->all());
        }
        if ($returned->isOk()) {
            if (!method_exists($returned, 'value')) {
                throw new \LogicException(sprintf('%s has no value() method; regenerate it.', $returned::class));
            }

            return Outcome::ok($returned->value(), $effects->all());
        }
        if (!method_exists($returned, 'error')) {
            throw new \LogicException(sprintf('%s has no error() method; regenerate it.', $returned::class));
        }
        $error = $returned->error();
        if (!is_object($error)) {
            throw new \LogicException(sprintf('%s::error() must return an enum or an error DTO.', $returned::class));
        }

        return Outcome::failed(ErrorCase::of($error), $error instanceof \UnitEnum ? null : $error, $effects->all());
    }

    private static function fieldErrors(MappingError $error): StringListMap
    {
        $map = new StringListMap();
        foreach ($error->messages()->errors() as $message) {
            $path = $message->path();
            $messages = $map->has($path) ? $map->get($path) : new StringList();
            $map = $map->with($path, $messages->with($message->toString()));
        }

        return $map;
    }
}
