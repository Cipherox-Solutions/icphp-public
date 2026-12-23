<?php

declare(strict_types=1);

namespace Icphp\RunFile\Tests;

use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringMap;
use Icphp\RunFile\InvalidRunFile;
use Icphp\RunFile\RunFile;
use Icphp\RunFile\RunFileFormat;
use Icphp\RunFile\RunFileReader;
use PHPUnit\Framework\TestCase;

final class RunFileReaderTest extends TestCase
{
    private const string REFUNDS = <<<'YAML'
        version: 1
        vars:
          payment: 1
          reason: duplicate
        defaults:
          billing.refund-payment:
            reason: "${reason} charge"
        steps:
          - name: First refund
            action: billing.refund-payment
            input:
              paymentId: ${payment}
              amountCents: 300
          - action: billing.refund-payment
            input:
              paymentId: 2
              amountCents: 100
              reason: "costs $${price}"
        YAML;

    public function testReadsStepsWithDefaultsAndVariables(): void
    {
        $file = self::read(self::REFUNDS);

        self::assertCount(2, $file->steps);
        $first = $file->steps->get(0);
        self::assertSame('First refund', $first->name);
        self::assertSame('steps[0]', $first->path());
        self::assertSame('billing.refund-payment', $first->action->name->id());
        self::assertSame(['reason' => 'duplicate charge', 'paymentId' => 1, 'amountCents' => 300], $first->input->values);
        self::assertSame('billing.refund-payment', $file->steps->get(1)->name);
        self::assertSame(['reason' => 'costs ${price}', 'paymentId' => 2, 'amountCents' => 100], $file->steps->get(1)->input->values);
    }

    public function testOverridesDeclaredVariablesAsYamlScalars(): void
    {
        $file = self::read(self::REFUNDS, StringMap::fromIterable(['payment' => '2', 'reason' => 'late']));

        self::assertSame(['reason' => 'late charge', 'paymentId' => 2, 'amountCents' => 300], $file->steps->get(0)->input->values);
    }

    public function testReadsJson(): void
    {
        $file = self::reader()->read(
            '{"steps": [{"action": "billing.refund-payment", "input": {"paymentId": 1, "amountCents": 5}}]}',
            RunFileFormat::Json,
        );

        self::assertSame(['paymentId' => 1, 'amountCents' => 5], $file->steps->get(0)->input->values);
    }

    public function testReportsEveryProblemWithItsPath(): void
    {
        $problems = self::problems(<<<'YAML'
            version: 2
            vars:
              payment: 1
              2bad: x
            defaults:
              billing.refund-paymnt: {}
            stpes: []
            steps:
              - action: billing.refund-paymnt
              - action: billing.refund-payment
                input:
                  paymentId: ${missing}
                  amountCents: 1
                  reason: "${payment}"
                extra: true
              - action: billing.refund-payment
                input: [1, 2]
              - just a string
            YAML, StringMap::fromIterable(['undeclared' => '1']));

        self::assertSame([
            'stpes' => 'Unknown key; a run file has version, vars, defaults, steps.',
            'version' => 'Only version 1 exists.',
            'vars["2bad"]' => 'A variable name matches [A-Za-z_][A-Za-z0-9_]*.',
            'vars.undeclared' => 'Not declared in vars; only declared variables can be set from outside.',
            'defaults["billing.refund-paymnt"]' => 'No action "billing.refund-paymnt" can run here. Did you mean "billing.refund-payment"?',
            'steps[0].action' => 'No action "billing.refund-paymnt" can run here. Did you mean "billing.refund-payment"?',
            'steps[1].extra' => 'Unknown key; a step has action, name, input.',
            'steps[1].input.paymentId' => '${missing} is not declared in vars.',
            'steps[2].input' => 'input is a mapping of the action\'s input fields.',
            'steps[3]' => 'A step is a mapping with "action" and optionally "name" and "input".',
        ], $problems->toArray());
    }

    public function testListsCannotBePartOfAString(): void
    {
        $yaml = <<<'YAML'
            vars: {ids: [1, 2]}
            steps:
              - action: billing.refund-payment
                input: {paymentId: 1, amountCents: 1, reason: "ids ${ids}"}
            YAML;

        self::assertSame(
            ['steps[0].input.reason' => '${ids} is a list or mapping; it can only be a whole value, not part of a string.'],
            self::problems($yaml)->toArray(),
        );
    }

    public function testRejectsWhatIsNotARunFile(): void
    {
        self::assertSame(['steps' => 'steps is a list with at least one step.'], self::problems('version: 1')->toArray());
        self::assertSame(['' => 'A run file is a mapping with "steps" (and optionally version, vars, defaults).'], self::problems('- a')->toArray());
        self::assertStringStartsWith('Not valid Yaml: ', self::problems("steps: [\n")->get('', ''));
    }

    public function testFailsOnAFileItCannotRead(): void
    {
        $this->expectException(InvalidRunFile::class);
        $this->expectExceptionMessage('missing.yaml cannot be read.');

        self::reader()->readFile(__DIR__ . '/missing.yaml');
    }

    private static function reader(): RunFileReader
    {
        return new RunFileReader(Apps::runFiles(Apps::admin())->local()->actions());
    }

    #[Throws(InvalidRunFile::class)]
    private static function read(string $yaml, StringMap $overrides = new StringMap()): RunFile
    {
        return self::reader()->read($yaml, RunFileFormat::Yaml, $overrides);
    }

    private static function problems(string $yaml, StringMap $overrides = new StringMap()): StringMap
    {
        try {
            self::read($yaml, $overrides);
        } catch (InvalidRunFile $error) {
            $problems = new StringMap();
            foreach ($error->problems as $problem) {
                $problems = $problems->with($problem->path, $problem->message);
            }

            return $problems;
        }
        self::fail('The run file was read without problems.');
    }
}
