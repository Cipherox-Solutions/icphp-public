<?php

declare(strict_types=1);

namespace Icphp\Client\Tests;

use Icphp\Actions\ActionReader;
use Icphp\Actions\ActionRegistry;
use Icphp\Actions\AutowireContainer;
use Icphp\Actions\GrantedCaller;
use Icphp\Actions\Input;
use Icphp\Actions\OutcomeKind;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Tests\Fixture\Billing\RefundPayment;
use Icphp\Client\RestCallFailed;
use Icphp\Client\RestClient;
use Icphp\Client\Tests\Rest\InProcessRest;
use Icphp\Core\StringList;
use Icphp\Rest\Rest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class RestClientTest extends TestCase
{
    private RestClient $client;

    #[\Override]
    protected function setUp(): void
    {
        $rest = new Rest(ActionRegistry::fromClasses(new StringList(RefundPayment::class)), new Pipeline(new AutowireContainer()), '/api');
        $http = InProcessRest::client($rest, 'secret', GrantedCaller::of('u1', 'billing.refund'));
        $this->client = new RestClient($http, 'http://app.test', '/api')->withBearer('secret');
    }

    public function testCallsTheActionsRoute(): void
    {
        $refund = ActionReader::read(RefundPayment::class);
        $outcome = $this->client->call($refund, Input::fromValues(['paymentId' => 1, 'amountCents' => 300]));

        self::assertSame('http://app.test/api/billing/refund-payment', $this->client->url($refund));
        self::assertTrue($outcome->isOk());
        self::assertJsonStringEqualsJsonString(
            '{"ok":true,"status":200,"value":{"paymentId":1,"refundedCents":300,"state":"done"},"effects":[{"type":"toast","message":"Refunded.","level":"info"}]}',
            $outcome->toJson(),
        );
    }

    public function testReturnsTheAppsRefusalsAndErrors(): void
    {
        $refund = ActionReader::read(RefundPayment::class);

        self::assertSame('exceeds_payment', $this->client->call($refund, Input::fromValues(['paymentId' => 2, 'amountCents' => 9000]))->errorCode());
        self::assertSame(OutcomeKind::Invalid, $this->client->call($refund, Input::fromValues(['paymentId' => 'x']))->kind);

        $anonymous = new RestClient(new MockHttpClient(new MockResponse('{"ok":false,"status":401,"error":{"code":"unauthenticated","details":null},"effects":[]}', ['http_code' => 401])), 'http://app.test');
        self::assertSame(OutcomeKind::Unauthenticated, $anonymous->call($refund, Input::none())->kind);
    }

    public function testFailsWhenNoEnvelopeComesBack(): void
    {
        $client = new RestClient(new MockHttpClient(new MockResponse('<h1>Bad gateway</h1>', ['http_code' => 502])), 'http://app.test');

        $this->expectException(RestCallFailed::class);
        $this->expectExceptionMessage('502');
        $client->call(ActionReader::read(RefundPayment::class), Input::none());
    }

    public function testRejectsBadAddresses(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new RestClient(new MockHttpClient(), 'app.test');
    }
}
