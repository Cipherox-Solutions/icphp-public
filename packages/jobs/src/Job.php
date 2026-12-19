<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Caller;
use Icphp\Actions\Effect\EffectList;
use Icphp\Actions\Input;
use Icphp\Actions\Normalizer;
use Icphp\Actions\Outcome;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Surface;
use Icphp\Core\StringList;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\TransportNamesStamp;

/**
 * The jobs surface: an action exposed to Job::class runs in the background. dispatch() checks permission and
 * input now, so a refused or invalid job never reaches the queue; the worker checks both again before running it.
 */
final readonly class Job implements Surface
{
    public function __construct(private ActionRegistry $registry, private Pipeline $pipeline, private MessageBusInterface $bus)
    {
    }

    #[\Override]
    public static function id(): string
    {
        return 'jobs';
    }

    /** Queues the action; the ok envelope's value is {action, queue}. */
    public function dispatch(string $action, mixed $values, Caller $caller): Outcome
    {
        if (!$this->registry->has($action) || !$this->registry->get($action)->isExposedTo(self::class)) {
            return Outcome::notFound(sprintf('No job "%s".', $action));
        }
        $definition = $this->registry->get($action);
        $call = $this->pipeline->prepare($definition, Input::fromValues($values), $caller);
        if ($call->isRefused()) {
            return $call->refusal();
        }
        $permissions = $definition->permission === null ? new StringList() : new StringList($definition->permission);
        $input = $call->input === null ? '' : Normalizer::toJson($call->input);
        $queue = JobPolicy::of($definition)->queue;
        $this->bus->dispatch(new Envelope(
            new JobMessage($action, $input, $caller->isAuthenticated() ? $caller->id() : '', $permissions),
            [new TransportNamesStamp([$queue])],
        ));
        $queued = new \stdClass();
        $queued->action = $action;
        $queued->queue = $queue;

        return Outcome::ok($queued, new EffectList());
    }
}
