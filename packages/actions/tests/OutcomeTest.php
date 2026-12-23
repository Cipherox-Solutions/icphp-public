<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests;

use Icphp\Actions\Effect\EffectList;
use Icphp\Actions\MalformedEnvelope;
use Icphp\Actions\Outcome;
use Icphp\Actions\OutcomeKind;
use Icphp\Actions\StringListMap;
use Icphp\Core\StringList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OutcomeTest extends TestCase
{
    #[DataProvider('outcomes')]
    public function testReadsBackTheEnvelopeItWrote(Outcome $sent): void
    {
        $received = Outcome::fromEnvelope($sent->envelope());

        self::assertSame($sent->kind, $received->kind);
        self::assertSame($sent->status, $received->status);
        self::assertSame($sent->errorCode(), $received->errorCode());
        self::assertSame($sent->toJson(), $received->toJson());
    }

    public static function outcomes(): \Generator
    {
        yield 'ok' => [Outcome::ok(['id' => 7], new EffectList())];
        yield 'invalid' => [Outcome::invalid(new StringListMap()->with('amountCents', new StringList('Must be an int.')))];
        yield 'unauthenticated' => [Outcome::unauthenticated()];
        yield 'denied' => [Outcome::denied()];
        yield 'malformed' => [Outcome::malformed('Not JSON.')];
        yield 'not found' => [Outcome::notFound('No route.')];
    }

    public function testUnknownErrorCodesAreActionFailures(): void
    {
        $outcome = Outcome::fromEnvelope(self::decode('{"ok":false,"status":409,"error":{"code":"exceeds_payment","details":null},"effects":[]}'));

        self::assertSame(OutcomeKind::Failed, $outcome->kind);
        self::assertSame('exceeds_payment', $outcome->errorCode());
    }

    #[DataProvider('malformedEnvelopes')]
    public function testRejectsWhatIsNotAnEnvelope(string $json): void
    {
        $this->expectException(MalformedEnvelope::class);

        Outcome::fromEnvelope(self::decode($json));
    }

    public static function malformedEnvelopes(): \Generator
    {
        yield 'no ok' => ['{"status":200,"value":1,"effects":[]}'];
        yield 'string status' => ['{"ok":true,"status":"200","value":1,"effects":[]}'];
        yield 'no effects' => ['{"ok":true,"status":200,"value":1}'];
        yield 'ok without value' => ['{"ok":true,"status":200,"effects":[]}'];
        yield 'failed without code' => ['{"ok":false,"status":500,"error":{},"effects":[]}'];
    }

    private static function decode(string $json): \stdClass
    {
        $decoded = json_decode($json, false, 512, \JSON_THROW_ON_ERROR);
        self::assertInstanceOf(\stdClass::class, $decoded);

        return $decoded;
    }
}
