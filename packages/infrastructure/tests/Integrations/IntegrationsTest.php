<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Tests\Integrations;

use Icphp\Core\StringMap;
use Icphp\Infrastructure\Integrations\Console\IntegrationsCommand;
use Icphp\Infrastructure\Integrations\Env;
use Icphp\Infrastructure\Integrations\IntegrationNotConfigured;
use Icphp\Infrastructure\Integrations\Integrations;
use Icphp\Infrastructure\Integrations\IntegrationState;
use Icphp\Infrastructure\Tests\Fixture\MailIntegration;
use Icphp\Infrastructure\Tests\Fixture\PaymentsIntegration;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class IntegrationsTest extends TestCase
{
    private const string SECRET = 'sk-live-do-not-print';

    public function testSettingsAreMappedFromThePrefixedEnv(): void
    {
        $mail = new MailIntegration(self::env(...['MAIL_HOST' => 'smtp.example.test', 'MAIL_PORT' => '2525', 'MAIL_API_KEY' => self::SECRET, 'MAIL_SANDBOX' => 'true', 'OTHER' => 'x']));

        self::assertTrue($mail->isConfigured());
        self::assertSame(IntegrationState::Configured, $mail->status()->state);
        self::assertSame('smtp.example.test', $mail->settings()->host);
        self::assertSame(2525, $mail->settings()->port);
        self::assertSame(self::SECRET, $mail->settings()->apiKey);
        self::assertTrue($mail->settings()->sandbox);
        self::assertSame('sent to a@example.test via smtp.example.test', $mail->send('a@example.test'));
    }

    public function testNoSettingsMeansMissingAndUseFailsFast(): void
    {
        $mail = new MailIntegration(self::env(...['MAIL_HOST' => '', 'PATH' => '/bin']));

        self::assertFalse($mail->isConfigured());
        self::assertSame(IntegrationState::Missing, $mail->status()->state);
        $this->expectExceptionObject(new IntegrationNotConfigured('The "mail" integration is missing: no settings are set.'));

        $mail->send('a@example.test');
    }

    public function testPartOrBadSettingsAreInvalidAndNameTheKeysNotTheValues(): void
    {
        $mail = new MailIntegration(self::env(...['MAIL_PORT' => 'not-a-port', 'MAIL_API_KEY' => self::SECRET]));

        self::assertSame(IntegrationState::Invalid, $mail->status()->state);
        $problems = implode("\n", $mail->status()->problems->toArray());
        self::assertStringContainsString('MAIL_HOST', $problems);
        self::assertStringContainsString('MAIL_PORT', $problems);
        self::assertStringNotContainsString(self::SECRET, $problems);
        self::assertStringNotContainsString('not-a-port', $problems);
        $this->expectException(IntegrationNotConfigured::class);
        $this->expectExceptionMessageMatches('/^The "mail" integration is invalid: MAIL_(?!.*' . preg_quote(self::SECRET, '/') . ')/s');

        $mail->settings();
    }

    public function testEnvNamesConvert(): void
    {
        self::assertSame('apiKey', Env::camel('API_KEY'));
        self::assertSame('API_KEY', Env::upperSnake('apiKey'));
        self::assertSame(['host' => 'h', 'fromAddress' => 'f'], self::env(...['MAIL_HOST' => 'h', 'MAIL_FROM_ADDRESS' => 'f', 'MAILER' => 'x'])->section('MAIL_')->toArray());
    }

    public function testNamesAreUnique(): void
    {
        $env = self::env();
        $this->expectExceptionObject(new \InvalidArgumentException('Two integrations share the name "mail".'));

        new Integrations(new MailIntegration($env), new MailIntegration($env));
    }

    public function testNamesAreKebabCase(): void
    {
        $env = self::env();
        $this->expectException(\InvalidArgumentException::class);
        new readonly class ($env) extends \Icphp\Infrastructure\Integrations\Integration {
            public function __construct(Env $env)
            {
                parent::__construct('Mail', 'MAIL_', \stdClass::class, $env);
            }
        };
    }

    public function testTheListCommandShowsStatesAndFailsOnInvalid(): void
    {
        $env = self::env(...['MAIL_HOST' => 'smtp.example.test', 'MAIL_PORT' => '25', 'MAIL_API_KEY' => self::SECRET]);
        $tester = new CommandTester(new IntegrationsCommand(new Integrations(new MailIntegration($env), new PaymentsIntegration($env))));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertMatchesRegularExpression('/mail\s*\|\s*MAIL_\s*\|\s*configured/', $tester->getDisplay());
        self::assertMatchesRegularExpression('/payments\s*\|\s*PAYMENTS_\s*\|\s*missing/', $tester->getDisplay());
        self::assertStringNotContainsString(self::SECRET, $tester->getDisplay());

        $tester = new CommandTester(new IntegrationsCommand(new Integrations(new MailIntegration(self::env(...['MAIL_HOST' => 'h'])))));
        self::assertSame(Command::FAILURE, $tester->execute([]));
        self::assertStringContainsString('invalid', $tester->getDisplay());
    }

    private static function env(string ...$variables): Env
    {
        return Env::of(StringMap::fromIterable($variables));
    }
}
