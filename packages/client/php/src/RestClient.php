<?php

declare(strict_types=1);

namespace Icphp\Client;

use Icphp\Actions\ActionDefinition;
use Icphp\Actions\Input;
use Icphp\Actions\MalformedEnvelope;
use Icphp\Actions\Outcome;
use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringMap;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Calls actions on a running app through its REST surface: the same route, method and envelope Rest serves.
 * Reads go as GET with query parameters, everything else as POST with a JSON body.
 */
final readonly class RestClient
{
    public function __construct(
        private HttpClientInterface $http,
        private string $baseUrl,
        private string $prefix = '',
        private StringMap $headers = new StringMap(),
    ) {
        if (!str_starts_with($baseUrl, 'http://') && !str_starts_with($baseUrl, 'https://')) {
            throw new \InvalidArgumentException(sprintf('Base URL "%s" must start with http:// or https://.', $baseUrl));
        }
        if ($prefix !== '' && (!str_starts_with($prefix, '/') || str_ends_with($prefix, '/'))) {
            throw new \InvalidArgumentException(sprintf('Prefix "%s" must start with "/" and not end with one, for example "/api".', $prefix));
        }
    }

    /** Sends "Authorization: Bearer <token>" with every call. */
    public function withBearer(#[\SensitiveParameter] string $token): self
    {
        return new self($this->http, $this->baseUrl, $this->prefix, $this->headers->with('Authorization', 'Bearer ' . $token));
    }

    public function url(ActionDefinition $action): string
    {
        return rtrim($this->baseUrl, '/') . $this->prefix . $action->name->path();
    }

    /** The app's answer, refusals and errors included; throws only when no envelope came back. */
    #[Throws(RestCallFailed::class)]
    public function call(ActionDefinition $action, Input $input): Outcome
    {
        $options = ['headers' => $this->headers->toArray() + ['Accept' => 'application/json']];
        if ($action->httpMethod() === 'GET') {
            $query = self::query($input);
            if ($query instanceof Outcome) {
                return $query;
            }
            $options['query'] = $query->toArray();
        } elseif (!$input->isEmpty()) {
            $options['body'] = self::json($input->values);
            $options['headers']['Content-Type'] = 'application/json';
        }
        $url = $this->url($action);
        try {
            $response = $this->http->request($action->httpMethod(), $url, $options);
            $body = $response->getContent(false);
            $status = $response->getStatusCode();
        } catch (ExceptionInterface $error) {
            throw RestCallFailed::transport($url, $error);
        }
        try {
            $envelope = json_decode($body, false, 512, \JSON_THROW_ON_ERROR);
            if (!$envelope instanceof \stdClass) {
                throw new MalformedEnvelope('The body is not a JSON object.');
            }
            $outcome = Outcome::fromEnvelope($envelope);
        } catch (\JsonException | MalformedEnvelope $error) {
            throw RestCallFailed::notAnEnvelope($url, $status, $error);
        }
        if ($outcome->status !== $status) {
            throw RestCallFailed::notAnEnvelope($url, $status, new MalformedEnvelope(sprintf('The envelope says %d.', $outcome->status)));
        }

        return $outcome;
    }

    /** A read's input as query parameters; only flat scalar fields fit in a query string. */
    private static function query(Input $input): StringMap|Outcome
    {
        $query = new StringMap();
        if ($input->isEmpty()) {
            return $query;
        }
        if (!is_array($input->values)) {
            return Outcome::malformed('A read action takes an object of fields.');
        }
        foreach ($input->values as $name => $value) {
            $text = match (true) {
                is_bool($value) => $value ? '1' : '0',
                is_int($value), is_float($value), is_string($value) => (string) $value,
                default => null,
            };
            if ($text === null) {
                return Outcome::malformed(sprintf('Field "%s" of a read action must be a single value to fit in a query string.', $name));
            }
            $query = $query->with((string) $name, $text);
        }

        return $query;
    }

    private static function json(mixed $values): string
    {
        try {
            return json_encode($values, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRESERVE_ZERO_FRACTION);
        } catch (\JsonException $error) {
            throw new \InvalidArgumentException('The input cannot be encoded as JSON: ' . $error->getMessage(), 0, $error);
        }
    }
}
