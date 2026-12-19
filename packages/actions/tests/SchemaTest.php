<?php

declare(strict_types=1);

namespace Icphp\Actions\Tests;

use Icphp\Actions\ActionReader;
use Icphp\Actions\ErrorCase;
use Icphp\Actions\Schema\JsonSchema;
use Icphp\Actions\Schema\TypeSchemas;
use Icphp\Actions\Tests\Fixture\Billing\ListPayments;
use Icphp\Actions\Tests\Fixture\Billing\RefundError;
use Icphp\Actions\Tests\Fixture\Billing\RefundPayment;
use PHPUnit\Framework\TestCase;

final class SchemaTest extends TestCase
{
    public function testInputSchemaFromTheDto(): void
    {
        $schema = JsonSchema::forInput(ActionReader::read(RefundPayment::class));

        self::assertJsonStringEqualsJsonString(
            '{"type":"object","properties":{"paymentId":{"type":"integer"},"amountCents":{"type":"integer"},"reason":{"type":["string","null"]}},"required":["paymentId","amountCents"],"additionalProperties":false}',
            $schema->toJson(),
        );
        self::assertSame('integer', $schema->properties()->get('paymentId')->schema->type());
        self::assertTrue($schema->properties()->get('paymentId')->required);
        self::assertSame('string', $schema->properties()->get('reason')->schema->type());
        self::assertFalse($schema->properties()->get('reason')->required);
    }

    public function testOutputSchemaUnwrapsTheResult(): void
    {
        $action = ActionReader::read(RefundPayment::class);

        self::assertJsonStringEqualsJsonString(
            '{"type":"object","properties":{"paymentId":{"type":"integer"},"refundedCents":{"type":"integer"},"state":{"type":"string","enum":["pending","done"]}},"required":["paymentId","refundedCents","state"],"additionalProperties":false}',
            JsonSchema::forOutput($action)->toJson(),
        );
        self::assertSame(RefundError::class, TypeSchemas::errorClass($action));
        self::assertJsonStringEqualsJsonString(
            '{"type":"array","items":{"type":"integer"}}',
            JsonSchema::forOutput(ActionReader::read(ListPayments::class))->toJson(),
        );
        self::assertJsonStringEqualsJsonString(
            '{"type":"object","properties":{},"additionalProperties":false}',
            JsonSchema::forInput(ActionReader::read(ListPayments::class))->toJson(),
        );
    }

    public function testErrorCasesCarryTheirStatus(): void
    {
        $cases = [];
        foreach (ErrorCase::allOf(RefundError::class) as $case) {
            $cases[$case->code] = $case->status;
        }

        self::assertSame(['invalid_amount' => 422, 'unknown_payment' => 404, 'exceeds_payment' => 409], $cases);
    }
}
