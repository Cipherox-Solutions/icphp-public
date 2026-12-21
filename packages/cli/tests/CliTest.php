<?php

declare(strict_types=1);

namespace Icphp\Cli\Tests;

use Icphp\Actions\ActionRegistry;
use Icphp\Actions\AutowireContainer;
use Icphp\Actions\Caller;
use Icphp\Actions\GrantedCaller;
use Icphp\Actions\Pipeline;
use Icphp\Actions\Tests\Fixture\Billing\ListPayments;
use Icphp\Actions\Tests\Fixture\Billing\RefundPayment;
use Icphp\Actions\Tests\Fixture\Billing\Unexposed;
use Icphp\Cli\Cli;
use Icphp\Core\StringList;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class CliTest extends TestCase
{
    public function testAddsOnlyActionsExposedToTheCli(): void
    {
        $application = new Application();
        self::cli(GrantedCaller::of('ops', '*'))->addTo($application);

        self::assertTrue($application->has('billing:refund-payment'));
        self::assertFalse($application->has('billing:list-payments'));
        self::assertSame('Refund part or all of a payment.', $application->find('billing:refund-payment')->getDescription());
    }

    public function testRunsWithFieldOptions(): void
    {
        $tester = self::tester(GrantedCaller::of('ops', 'billing.refund'));

        self::assertSame(0, $tester->execute(['--payment-id' => '1', '--amount-cents' => '250']));
        $envelope = self::envelope($tester);
        self::assertTrue($envelope->ok);
        self::assertEquals((object) ['paymentId' => 1, 'refundedCents' => 250, 'state' => 'done'], $envelope->value);
    }

    public function testRunsWithJsonInput(): void
    {
        $tester = self::tester(GrantedCaller::of('ops', 'billing.refund'));

        self::assertSame(1, $tester->execute(['--input' => '{"paymentId": 9, "amountCents": 1}']));
        $envelope = self::envelope($tester);
        self::assertSame(404, $envelope->status);
        self::assertSame('unknown_payment', self::code($tester));
    }

    public function testRefusesWithoutThePermission(): void
    {
        $tester = self::tester(GrantedCaller::of('ops', 'billing.audit'));

        self::assertSame(1, $tester->execute(['--payment-id' => '1', '--amount-cents' => '250']));
        self::assertSame(403, self::envelope($tester)->status);
    }

    public function testReportsBadInput(): void
    {
        $tester = self::tester(GrantedCaller::of('ops', '*'));

        self::assertSame(1, $tester->execute(['--payment-id' => 'abc', '--amount-cents' => '1']));
        self::assertSame('invalid_input', self::code($tester));

        self::assertSame(1, $tester->execute(['--input' => '{nope']));
        self::assertSame('malformed_request', self::code($tester));

        self::assertSame(1, $tester->execute(['--input' => '{}', '--payment-id' => '1']));
        self::assertSame(400, self::envelope($tester)->status);
    }

    public function testListsPermissionsAndPublicActions(): void
    {
        $application = new Application();
        self::cli(GrantedCaller::of('ops', '*'))->addTo($application);
        $tester = new CommandTester($application->find('permissions:list'));

        self::assertSame(0, $tester->execute([]));
        self::assertSame(
            "Permissions\n  billing.audit: billing.unexposed\n  billing.refund: billing.refund-payment\nPublic actions\n  billing.list-payments\n",
            str_replace("\r\n", "\n", $tester->getDisplay()),
        );
    }

    public function testListsPermissionsAsJson(): void
    {
        $application = new Application();
        self::cli(GrantedCaller::of('ops', '*'))->addTo($application);
        $tester = new CommandTester($application->find('permissions:list'));

        self::assertSame(0, $tester->execute(['--format' => 'json']));
        self::assertSame(
            '{"permissions":{"billing.audit":["billing.unexposed"],"billing.refund":["billing.refund-payment"]},"public":["billing.list-payments"]}',
            json_encode(json_decode($tester->getDisplay(), false, 512, \JSON_THROW_ON_ERROR), \JSON_THROW_ON_ERROR),
        );
    }

    public function testRejectsAnUnknownFormat(): void
    {
        $application = new Application();
        self::cli(GrantedCaller::of('ops', '*'))->addTo($application);
        $tester = new CommandTester($application->find('permissions:list'));

        self::assertSame(2, $tester->execute(['--format' => 'xml']));
    }

    private static function cli(Caller $caller): Cli
    {
        $registry = ActionRegistry::fromClasses(new StringList(RefundPayment::class, ListPayments::class, Unexposed::class));

        return new Cli($registry, new Pipeline(new AutowireContainer()), $caller);
    }

    private static function tester(Caller $caller): CommandTester
    {
        $registry = ActionRegistry::fromClasses(new StringList(RefundPayment::class));

        return new CommandTester(self::cli($caller)->command($registry->get('billing.refund-payment')));
    }

    private static function code(CommandTester $tester): mixed
    {
        $error = self::envelope($tester)->error ?? null;
        self::assertInstanceOf(\stdClass::class, $error);

        return $error->code ?? null;
    }

    private static function envelope(CommandTester $tester): \stdClass
    {
        $envelope = json_decode($tester->getDisplay(), false, 512, \JSON_THROW_ON_ERROR);
        self::assertInstanceOf(\stdClass::class, $envelope);

        return $envelope;
    }
}
