<?php

declare(strict_types=1);

namespace Icphp\RunFile\Target;

use Icphp\Actions\ActionDefinitionList;
use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Effect\EffectList;
use Icphp\Actions\Outcome;
use Icphp\Actions\Pipeline;
use Icphp\Client\RestCallFailed;
use Icphp\Client\RestClient;
use Icphp\Rest\Rest;
use Icphp\RunFile\Step;

/**
 * Sends each step to a running app as the REST request the HTTP surface serves: the actions exposed to REST.
 * Input is validated here first, so a bad file sends nothing; the permission is the remote app's to check.
 */
final readonly class RemoteTarget implements Target
{
    public function __construct(private ActionRegistry $registry, private Pipeline $pipeline, private RestClient $client)
    {
    }

    #[\Override]
    public function actions(): ActionDefinitionList
    {
        return $this->registry->exposedTo(Rest::class);
    }

    #[\Override]
    public function refusal(Step $step): ?Outcome
    {
        $errors = $this->pipeline->inputErrors($step->action, $step->input);

        return $errors->isEmpty() ? null : Outcome::invalid($errors);
    }

    #[\Override]
    public function run(Step $step): Outcome
    {
        try {
            return $this->client->call($step->action, $step->input);
        } catch (RestCallFailed $error) {
            throw new TargetFailed($error->getMessage(), 0, $error);
        }
    }

    /** The request the step would send. */
    #[\Override]
    public function plan(Step $step): Outcome
    {
        return Outcome::ok(new RemoteRequest($step->action->httpMethod(), $this->client->url($step->action)), new EffectList());
    }
}
