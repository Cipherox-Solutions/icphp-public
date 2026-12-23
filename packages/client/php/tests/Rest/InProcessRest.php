<?php

declare(strict_types=1);

namespace Icphp\Client\Tests\Rest;

use Icphp\Actions\Caller;
use Icphp\Actions\GrantedCaller;
use Icphp\Rest\Rest;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;

/** An HTTP client whose requests are served by a Rest surface in this process; one bearer token signs in one caller. */
final readonly class InProcessRest
{
    public static function client(Rest $rest, string $token, Caller $caller): MockHttpClient
    {
        return new MockHttpClient(static function (string $method, string $url, array $options) use ($rest, $token, $caller): MockResponse {
            $headers = $options['normalized_headers'] ?? [];
            $lines = is_array($headers) ? $headers['authorization'] ?? [] : [];
            $authorization = is_array($lines) ? $lines[0] ?? '' : '';
            $body = $options['body'] ?? '';
            $request = Request::create($url, $method, [], [], [], [], is_string($body) ? $body : '');
            $response = $rest->handle($request, $authorization === 'Authorization: Bearer ' . $token ? $caller : GrantedCaller::anonymous());

            return new MockResponse((string) $response->getContent(), ['http_code' => $response->getStatusCode()]);
        });
    }
}
