<?php

declare(strict_types=1);

namespace Icphp\RunFile\Tests;

use Icphp\Actions\Normalizer;
use Icphp\RunFile\RunFileSchema;
use PHPUnit\Framework\TestCase;

final class RunFileSchemaTest extends TestCase
{
    public function testDescribesEveryRunnableActionAndTheFileAroundThem(): void
    {
        $schema = self::decode(Apps::runFiles(Apps::admin())->schema()->toJson());

        self::assertSame('https://json-schema.org/draft/2020-12/schema', self::at($schema, '$schema'));
        self::assertSame(['steps'], self::at($schema, 'required'));
        self::assertFalse(self::at($schema, 'additionalProperties'));
        self::assertSame(['billing.refund-payment'], self::at($schema, '$defs', 'step', 'properties', 'action', 'enum'));
        self::assertSame('#/$defs/billing.refund-payment', self::at($schema, 'properties', 'defaults', 'properties', 'billing.refund-payment', '$ref'));
    }

    public function testInputsComeFromTheActionsOwnSchemaWithVariablesAllowed(): void
    {
        $schema = self::decode(Apps::runFiles(Apps::admin())->schema()->toJson());
        $refund = self::at($schema, '$defs', 'billing.refund-payment');

        self::assertIsArray($refund);
        self::assertArrayNotHasKey('required', $refund, 'defaults may supply required fields');
        self::assertSame('Refund part or all of a payment.', self::at($refund, 'description'));
        self::assertSame(
            [['type' => 'integer'], ['$ref' => '#/$defs/variable']],
            self::at($refund, 'properties', 'amountCents', 'anyOf'),
        );
        self::assertSame('^\$\{[A-Za-z_][A-Za-z0-9_]*\}$', self::at($schema, '$defs', 'variable', 'pattern'));
    }

    public function testEachStepsInputFollowsItsAction(): void
    {
        $schema = self::decode(Apps::runFiles(Apps::admin())->schema()->toJson());

        self::assertSame(
            [
                'if' => ['properties' => ['action' => ['const' => 'billing.refund-payment']], 'required' => ['action']],
                'then' => ['properties' => ['input' => ['$ref' => '#/$defs/billing.refund-payment']]],
            ],
            self::at($schema, '$defs', 'step', 'allOf', 0),
        );
    }

    public function testIsPlainJson(): void
    {
        $schema = Apps::runFiles(Apps::admin())->schema();

        self::assertJsonStringEqualsJsonString($schema->toJson(), Normalizer::toJson($schema));
    }

    private static function at(mixed $value, string|int ...$keys): mixed
    {
        foreach ($keys as $key) {
            self::assertIsArray($value);
            self::assertArrayHasKey($key, $value);
            $value = $value[$key] ?? null;
        }

        return $value;
    }

    private static function decode(string $json): mixed
    {
        return json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
    }
}
