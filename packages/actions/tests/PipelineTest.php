<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests;

use Icphp\Actions\ActionReader;
use Icphp\Actions\AutowireContainer;
use Icphp\Actions\GrantedCaller;
use Icphp\Actions\Input;
use Icphp\Actions\OutcomeKind;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Tests\Fixture\Billing\ListPayments;
use Icphp\Actions\Tests\Fixture\Billing\RefundPayment;
use Icphp\Actions\Tests\Fixture\Invalid\NoAccess;
use Icphp\Core\StringMap;
use PHPUnit\Framework\TestCase;

final class PipelineTest extends TestCase
{
    private Pipeline $pipeline;

    #[\Override]
    protected function setUp(): void
    {
        $this->pipeline = new Pipeline(new AutowireContainer());
    }

    public function testRunsAnAllowedCall(): void
    {
        $outcome = $this->refund(['paymentId' => 1, 'amountCents' => 500], GrantedCaller::of('u1', 'billing.refund'));

        self::assertTrue($outcome->isOk());
        self::assertSame(200, $outcome->status);
        self::assertJsonStringEqualsJsonString(
            '{"ok":true,"status":200,"value":{"paymentId":1,"refundedCents":500,"state":"done"},"effects":[{"type":"toast","message":"Refunded.","level":"info"}]}',
            $outcome->toJson(),
        );
    }

    public function testMapsErrorsToTheirStatus(): void
    {
        $caller = GrantedCaller::of('u1', 'billing.*');

        $unknown = $this->refund(['paymentId' => 9, 'amountCents' => 500], $caller);
        self::assertSame(404, $unknown->status);
        self::assertSame('unknown_payment', $unknown->errorCode());
        self::assertSame(OutcomeKind::Failed, $unknown->kind);

        self::assertSame(409, $this->refund(['paymentId' => 2, 'amountCents' => 5000], $caller)->status);
        self::assertSame(422, $this->refund(['paymentId' => 2, 'amountCents' => 0], $caller)->status);
    }

    public function testDeniesByDefault(): void
    {
        $denied = $this->refund(['paymentId' => 1, 'amountCents' => 500], GrantedCaller::of('u1', 'billing.audit'));
        self::assertSame(403, $denied->status);
        self::assertSame('forbidden', $denied->errorCode());

        $anonymous = $this->refund(['paymentId' => 1, 'amountCents' => 500], GrantedCaller::anonymous());
        self::assertSame(401, $anonymous->status);

        $noAccess = $this->pipeline->run(ActionReader::read(NoAccess::class), Input::none(), GrantedCaller::of('root', '*'));
        self::assertSame(403, $noAccess->status);
    }

    public function testRejectsInvalidInputWithFieldErrors(): void
    {
        $outcome = $this->refund(['paymentId' => 'one', 'extra' => true], GrantedCaller::of('u1', 'billing.refund'));

        self::assertSame(422, $outcome->status);
        self::assertSame('invalid_input', $outcome->errorCode());
        $errors = $outcome->envelope()->errors ?? null;
        self::assertInstanceOf(\stdClass::class, $errors);
        self::assertObjectHasProperty('paymentId', $errors);
    }

    public function testCastsTextInput(): void
    {
        $input = Input::fromText(new StringMap()->with('paymentId', '1')->with('amountCents', '250'));
        $outcome = $this->pipeline->run(ActionReader::read(RefundPayment::class), $input, GrantedCaller::of('u1', 'billing.refund'));

        self::assertTrue($outcome->isOk());

        $strict = $this->pipeline->run(
            ActionReader::read(RefundPayment::class),
            Input::fromValues(['paymentId' => '1', 'amountCents' => '250']),
            GrantedCaller::of('u1', 'billing.refund'),
        );
        self::assertSame(422, $strict->status);
    }

    public function testPublicActionsTakeNoInput(): void
    {
        $action = ActionReader::read(ListPayments::class);

        $outcome = $this->pipeline->run($action, Input::none(), GrantedCaller::anonymous());
        self::assertJsonStringEqualsJsonString('{"ok":true,"status":200,"value":[1,2],"effects":[]}', $outcome->toJson());

        self::assertSame(422, $this->pipeline->run($action, Input::fromValues(['x' => 1]), GrantedCaller::anonymous())->status);
    }

    public function testPrepareThenInvokeLikeAQueue(): void
    {
        $call = $this->pipeline->prepare(
            ActionReader::read(RefundPayment::class),
            Input::fromJson('{"paymentId":1,"amountCents":100}'),
            GrantedCaller::of('u1', 'billing.refund'),
        );

        self::assertFalse($call->isRefused());
        self::assertTrue($this->pipeline->invoke($call)->isOk());
    }

    public function testPlansWithoutEffects(): void
    {
        $prepare = fn (string $json): \Icphp\Actions\Call => $this->pipeline->prepare(
            ActionReader::read(RefundPayment::class),
            Input::fromJson($json),
            GrantedCaller::of('u1', 'billing.refund'),
        );

        self::assertJsonStringEqualsJsonString(
            '{"ok":true,"status":200,"value":{"paymentId":1,"refundedCents":100,"state":"pending"},"effects":[]}',
            $this->pipeline->plan($prepare('{"paymentId":1,"amountCents":100}'))->toJson(),
        );
        self::assertSame(409, $this->pipeline->plan($prepare('{"paymentId":2,"amountCents":9000}'))->status);
        self::assertSame(422, $this->pipeline->plan($prepare('{"paymentId":"x"}'))->status);
    }

    public function testRefusesToPlanAnActionWithoutPlan(): void
    {
        $call = $this->pipeline->prepare(ActionReader::read(ListPayments::class), Input::none(), GrantedCaller::anonymous());

        $this->expectException(\LogicException::class);
        $this->pipeline->plan($call);
    }

    public function testReportsInputErrorsWithoutAPermissionCheck(): void
    {
        $action = ActionReader::read(RefundPayment::class);

        self::assertCount(0, $this->pipeline->inputErrors($action, Input::fromJson('{"paymentId":1,"amountCents":1}')));
        self::assertTrue($this->pipeline->inputErrors($action, Input::fromJson('{"paymentId":"x"}'))->has('paymentId'));
    }

    private function refund(mixed $values, GrantedCaller $caller): \Icphp\Actions\Outcome
    {
        return $this->pipeline->run(ActionReader::read(RefundPayment::class), Input::fromValues($values), $caller);
    }
}
