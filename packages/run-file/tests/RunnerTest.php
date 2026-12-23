<?php

declare(strict_types=1);

namespace Icphp\RunFile\Tests;

use Icphp\Actions\Caller;
use Icphp\Actions\GrantedCaller;
use Icphp\Core\StringList;
use Icphp\RunFile\RunFileFormat;
use Icphp\RunFile\RunFileReader;
use Icphp\RunFile\Runner;
use Icphp\RunFile\RunReport;
use Icphp\RunFile\StepReport;
use Icphp\RunFile\Target\Target;
use PHPUnit\Framework\TestCase;

final class RunnerTest extends TestCase
{
    private const string REFUNDS = <<<'YAML'
        steps:
          - {action: billing.refund-payment, input: {paymentId: 1, amountCents: 300}}
          - {action: billing.refund-payment, input: {paymentId: 2, amountCents: 9000}}
          - {action: billing.refund-payment, input: {paymentId: 1, amountCents: 100}}
        YAML;

    public function testRunsStepsInProcessAndStopsAtTheFirstFailure(): void
    {
        $report = self::runs(self::local(Apps::admin()), self::REFUNDS);

        self::assertFalse($report->isOk());
        self::assertSame(['ran', 'failed', 'skipped'], self::statuses($report)->toArray());
        self::assertSame('{"paymentId":1,"refundedCents":300,"state":"done"}', self::value($report->steps->get(0)));
        self::assertSame('exceeds_payment', $report->steps->get(1)->outcome?->errorCode());
    }

    public function testRunsNothingWhenAnyStepIsRefused(): void
    {
        $viewer = self::runs(self::local(GrantedCaller::of('viewer', 'billing.audit')), self::REFUNDS);
        self::assertSame(['refused', 'refused', 'refused'], self::statuses($viewer)->toArray());
        self::assertSame(403, $viewer->steps->get(0)->outcome?->status);

        $badInput = self::runs(self::local(Apps::admin()), <<<'YAML'
            steps:
              - {action: billing.refund-payment, input: {paymentId: 1, amountCents: 1}}
              - {action: billing.refund-payment, input: {paymentId: one}}
            YAML);
        self::assertSame(['skipped', 'refused'], self::statuses($badInput)->toArray());
        self::assertSame('invalid_input', $badInput->steps->get(1)->outcome?->errorCode());
    }

    public function testPlansWithTheActionsPlanMethod(): void
    {
        $report = self::plans(self::local(Apps::admin()), self::REFUNDS);

        self::assertSame(['planned', 'failed', 'planned'], self::statuses($report)->toArray());
        self::assertSame('{"paymentId":1,"refundedCents":300,"state":"pending"}', self::value($report->steps->get(0)));
        self::assertSame('[]', json_encode($report->steps->get(0)->outcome?->envelope()->effects, \JSON_THROW_ON_ERROR));
    }

    public function testRunsTheSameStepsOverRest(): void
    {
        $remote = Apps::runFiles(GrantedCaller::anonymous())->remote('http://app.test', '/rest', Apps::TOKEN);
        $report = self::runs($remote, self::REFUNDS);

        self::assertSame(['ran', 'failed', 'skipped'], self::statuses($report)->toArray());
        self::assertSame('{"paymentId":1,"refundedCents":300,"state":"done"}', self::value($report->steps->get(0)));
        self::assertSame('exceeds_payment', $report->steps->get(1)->outcome?->errorCode());
    }

    public function testRemoteRunsAreRefusedByTheApp(): void
    {
        $remote = Apps::runFiles(GrantedCaller::anonymous())->remote('http://app.test', '/rest', 'wrong-token');
        $report = self::runs($remote, self::REFUNDS);

        self::assertSame(['failed', 'skipped', 'skipped'], self::statuses($report)->toArray());
        self::assertSame(401, $report->steps->get(0)->outcome?->status);
    }

    public function testRemotePlansShowTheRequest(): void
    {
        $remote = Apps::runFiles(GrantedCaller::anonymous())->remote('http://app.test', '/rest', Apps::TOKEN);
        $report = self::plans($remote, self::REFUNDS);

        self::assertSame(['planned', 'planned', 'planned'], self::statuses($report)->toArray());
        self::assertSame('{"method":"POST","url":"http://app.test/rest/billing/refund-payment"}', self::value($report->steps->get(0)));
    }

    private static function local(Caller $caller): Target
    {
        return Apps::runFiles($caller)->local();
    }

    private static function runs(Target $target, string $yaml): RunReport
    {
        return new Runner($target)->run(new RunFileReader($target->actions())->read($yaml, RunFileFormat::Yaml));
    }

    private static function plans(Target $target, string $yaml): RunReport
    {
        return new Runner($target)->plan(new RunFileReader($target->actions())->read($yaml, RunFileFormat::Yaml));
    }

    private static function statuses(RunReport $report): StringList
    {
        return new StringList(...array_map(static fn (StepReport $step): string => $step->status->value, $report->steps->toArray()));
    }

    private static function value(StepReport $step): string
    {
        return json_encode($step->outcome?->envelope()->value, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);
    }
}
