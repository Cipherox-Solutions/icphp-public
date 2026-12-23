<?php

declare(strict_types=1);

namespace Icphp\RunFile;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\ActionDefinitionList;
use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Caller;
use Icphp\Actions\Pipeline;
use Icphp\Cli\Cli;
use Icphp\Client\RestClient;
use Icphp\Rest\Rest;
use Icphp\RunFile\Console\RunCommand;
use Icphp\RunFile\Console\SchemaCommand;
use Icphp\RunFile\Target\LocalTarget;
use Icphp\RunFile\Target\RemoteTarget;
use Symfony\Component\Console\Application;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Run files in an app: `file:schema` and `file:run` in its console. Local runs are the CLI's calls (actions exposed to the CLI,
 * as the console's caller); remote runs are REST requests to a running app (actions exposed to REST).
 */
final readonly class RunFiles
{
    public function __construct(
        private ActionRegistry $registry,
        private Pipeline $pipeline,
        private Caller $caller,
        private ?HttpClientInterface $http = null,
    ) {
    }

    public function addTo(Application $application): void
    {
        $application->addCommand(new SchemaCommand($this->registry, $this->actions()));
        $application->addCommand(new RunCommand($this));
    }

    /** Every action a run file can name, locally or remotely; the schema lists these. */
    public function actions(): ActionDefinitionList
    {
        return $this->registry->all()->filter(
            static fn (ActionDefinition $action): bool => $action->isExposedTo(Cli::class) || $action->isExposedTo(Rest::class),
        );
    }

    public function schema(): RunFileSchema
    {
        return RunFileSchema::of($this->actions());
    }

    public function local(): LocalTarget
    {
        return new LocalTarget($this->registry, $this->pipeline, $this->caller);
    }

    public function remote(string $baseUrl, string $prefix, #[\SensitiveParameter] string $token): RemoteTarget
    {
        $client = new RestClient($this->http ?? HttpClient::create(), $baseUrl, $prefix);

        return new RemoteTarget($this->registry, $this->pipeline, $token === '' ? $client : $client->withBearer($token));
    }
}
