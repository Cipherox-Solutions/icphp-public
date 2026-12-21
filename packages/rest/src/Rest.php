<?php

declare(strict_types=1);

namespace Icphp\Rest;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\ActionRegistry;
use Icphp\Actions\Caller;
use Icphp\Actions\Input;
use Icphp\Actions\Outcome;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Surface;
use Icphp\Core\StringMap;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\CompiledUrlMatcher;
use Symfony\Component\Routing\Matcher\Dumper\CompiledUrlMatcherDumper;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * The REST surface: each action exposed to Rest::class is "POST <prefix>/<space>/<action>" with a JSON body,
 * or GET with query parameters when it has #[Reads]. Responses carry the envelope and its status.
 */
final readonly class Rest implements Surface
{
    private const string ACTION = '_icphp_action';

    private RouteCollection $routes;

    // Compiled once, so a long-lived worker never recompiles the routes; each request clones it with its own context.
    private CompiledUrlMatcher $matcher;

    public function __construct(private ActionRegistry $registry, private Pipeline $pipeline, private string $prefix = '')
    {
        if ($prefix !== '' && (!str_starts_with($prefix, '/') || str_ends_with($prefix, '/'))) {
            throw new \InvalidArgumentException(sprintf('Prefix "%s" must start with "/" and not end with one, for example "/api".', $prefix));
        }
        $routes = new RouteCollection();
        foreach ($registry->exposedTo(self::class) as $action) {
            $routes->add($action->name->id(), new Route(
                $this->path($action),
                [self::ACTION => $action->name->id()],
                methods: [$this->method($action)],
            ));
        }
        $this->routes = $routes;
        $this->matcher = new CompiledUrlMatcher(new CompiledUrlMatcherDumper($routes)->getCompiledRoutes(), new RequestContext());
    }

    #[\Override]
    public static function id(): string
    {
        return 'rest';
    }

    /** The routes, named by action id, for apps that route with symfony/routing themselves. */
    public function routes(): RouteCollection
    {
        return clone $this->routes;
    }

    public function path(ActionDefinition $action): string
    {
        return $this->prefix . $action->name->path();
    }

    public function method(ActionDefinition $action): string
    {
        return $action->reads ? 'GET' : 'POST';
    }

    /** Runs the request as the caller the app authenticated. Every answer, refusals included, is the JSON envelope. */
    public function handle(Request $request, Caller $caller): Response
    {
        $outcome = $this->outcome($request, $caller);

        return new Response($outcome->toJson(), $outcome->status, ['Content-Type' => 'application/json']);
    }

    public function openApi(string $title, string $version): OpenApiDocument
    {
        return OpenApiDocument::of($this, $this->registry->exposedTo(self::class), $title, $version);
    }

    private function outcome(Request $request, Caller $caller): Outcome
    {
        $matcher = clone $this->matcher;
        $matcher->setContext(new RequestContext()->fromRequest($request));
        try {
            $match = $matcher->match($request->getPathInfo());
        } catch (ResourceNotFoundException) {
            return Outcome::notFound(sprintf('No action at %s.', $request->getPathInfo()));
        } catch (MethodNotAllowedException $error) {
            return Outcome::notFound(sprintf('%s takes %s.', $request->getPathInfo(), implode(', ', $error->getAllowedMethods())));
        }
        $id = $match[self::ACTION] ?? null;
        if (!is_string($id)) {
            throw new \LogicException('A REST route lost its action id.');
        }
        $action = $this->registry->get($id);
        if ($action->reads) {
            $values = new StringMap();
            foreach ($request->query->all() as $name => $value) {
                if (!is_string($value)) {
                    return Outcome::malformed(sprintf('Query parameter "%s" must be a single value; send a POST body for lists.', $name));
                }
                $values = $values->with((string) $name, $value);
            }

            return $this->pipeline->run($action, $values->isEmpty() ? Input::none() : Input::fromText($values), $caller);
        }
        $body = $request->getContent();
        if (trim($body) === '') {
            return $this->pipeline->run($action, Input::none(), $caller);
        }
        try {
            $input = Input::fromJson($body);
        } catch (\JsonException $error) {
            return Outcome::malformed('The body is not valid JSON: ' . $error->getMessage());
        }

        return $this->pipeline->run($action, $input, $caller);
    }
}
