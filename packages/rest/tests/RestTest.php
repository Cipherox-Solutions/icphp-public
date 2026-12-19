<?php

declare(strict_types=1);

namespace Icphp\Rest\Tests;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\AutowireContainer;
use Icphp\Actions\Caller;
use Icphp\Actions\GrantedCaller;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Tests\Fixture\Billing\ListPayments;
use Icphp\Actions\Tests\Fixture\Billing\RefundPayment;
use Icphp\Actions\Tests\Fixture\Billing\Unexposed;
use Icphp\Core\StringList;
use Icphp\Rest\Rest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class RestTest extends TestCase
{
    private Rest $rest;

    #[\Override]
    protected function setUp(): void
    {
        $registry = ActionRegistry::fromClasses(new StringList(RefundPayment::class, ListPayments::class, Unexposed::class));
        $this->rest = new Rest($registry, new Pipeline(new AutowireContainer()), '/api');
    }

    public function testRoutesOnlyExposedActions(): void
    {
        self::assertSame(['billing.refund-payment'], array_keys($this->rest->routes()->all()));
        self::assertSame('/api/billing/refund-payment', $this->rest->routes()->get('billing.refund-payment')?->getPath());
    }

    public function testPostsJson(): void
    {
        $response = $this->post('{"paymentId": 1, "amountCents": 300}', GrantedCaller::of('u', 'billing.refund'));

        self::assertSame(200, $response->status);
        $value = $response->value ?? null;
        self::assertInstanceOf(\stdClass::class, $value);
        self::assertSame(300, $value->refundedCents ?? null);
    }

    public function testMapsErrorStatuses(): void
    {
        $caller = GrantedCaller::of('u', 'billing.refund');

        self::assertSame(404, $this->post('{"paymentId": 7, "amountCents": 300}', $caller)->status);
        self::assertSame(409, $this->post('{"paymentId": 2, "amountCents": 9000}', $caller)->status);
        self::assertSame(422, $this->post('{"paymentId": "x"}', $caller)->status);
        self::assertSame(400, $this->post('{"paymentId": ', $caller)->status);
    }

    public function testRefusesCallersWithoutPermission(): void
    {
        self::assertSame(401, $this->post('{"paymentId": 1, "amountCents": 1}', GrantedCaller::anonymous())->status);
        self::assertSame(403, $this->post('{"paymentId": 1, "amountCents": 1}', GrantedCaller::of('u', 'billing.audit'))->status);
    }

    public function testUnknownRoutesAndMethods(): void
    {
        $caller = GrantedCaller::of('u', '*');
        $missing = $this->rest->handle(Request::create('/api/billing/unexposed', 'POST'), $caller);
        self::assertSame(404, $missing->getStatusCode());

        $wrongMethod = $this->rest->handle(Request::create('/api/billing/refund-payment', 'GET'), $caller);
        self::assertSame(404, $wrongMethod->getStatusCode());
        self::assertStringContainsString('not_found', (string) $wrongMethod->getContent());
    }

    public function testRejectsBadPrefixes(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Rest(ActionRegistry::fromClasses(new StringList()), new Pipeline(new AutowireContainer()), 'api/');
    }

    public function testDescribesTheApi(): void
    {
        $document = json_decode($this->rest->openApi('Billing', '1.0.0')->toJson(), true, 512, \JSON_THROW_ON_ERROR);
        $operation = self::at($document, 'paths', '/api/billing/refund-payment', 'post');
        $json = static fn (string $status): mixed => self::at($operation, 'responses', $status, 'content', 'application/json', 'schema', 'properties');

        self::assertSame('3.1.0', self::at($document, 'openapi'));
        self::assertSame('billingRefundPayment', self::at($operation, 'operationId'));
        self::assertSame('billing.refund', self::at($operation, 'x-icphp-access'));
        self::assertSame(['paymentId', 'amountCents'], self::at($operation, 'requestBody', 'content', 'application/json', 'schema', 'required'));
        $responses = self::at($operation, 'responses');
        self::assertIsArray($responses);
        self::assertSame(['200', '400', '401', '403', '404', '409', '422'], array_map(strval(...), array_keys($responses)));
        self::assertSame(['invalid_amount', 'invalid_input'], self::at($json('422'), 'error', 'properties', 'code', 'enum'));
        self::assertSame(['pending', 'done'], self::at($json('200'), 'value', 'properties', 'state', 'enum'));
    }

    private static function at(mixed $json, string ...$path): mixed
    {
        foreach ($path as $key) {
            self::assertIsArray($json);
            self::assertArrayHasKey($key, $json);
            $json = $json[$key] ?? null;
        }

        return $json;
    }

    private function post(string $body, Caller $caller): \stdClass
    {
        $response = $this->rest->handle(Request::create('/api/billing/refund-payment', 'POST', content: $body), $caller);
        self::assertSame('application/json', $response->headers->get('Content-Type'));
        $envelope = json_decode((string) $response->getContent(), false, 512, \JSON_THROW_ON_ERROR);
        self::assertInstanceOf(\stdClass::class, $envelope);
        self::assertSame($response->getStatusCode(), $envelope->status);

        return $envelope;
    }
}
