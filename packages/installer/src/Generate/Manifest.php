<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

/** Every file the installer can generate, with the condition under which a project gets it. */
final class Manifest
{
    /** @return list<FileSpec> */
    public static function specs(): array
    {
        $billing = 'src/Spaces/Billing';

        return [
            // Root
            new FileSpec('.gitignore', 'root/gitignore'),
            new FileSpec('README.md', 'root/README.md', kind: FileKind::Seed),
            new FileSpec('AGENTS.md', 'root/AGENTS.md'),
            new FileSpec('CLAUDE.md', 'root/CLAUDE.md', kind: FileKind::Seed),
            new FileSpec('.claude/settings.json', 'claude/settings.json', kind: FileKind::Seed),
            new FileSpec('.claude/hooks/after-edit.sh', 'claude/hooks/after-edit.sh'),
            new FileSpec('.claude/hooks/before-stop.sh', 'claude/hooks/before-stop.sh'),
            new FileSpec('phpstan.neon', 'root/phpstan.neon'),
            new FileSpec('icphp.php', 'root/icphp.php', kind: FileKind::Seed),
            new FileSpec('rector.php', 'root/rector.php'),
            new FileSpec('phpcs.xml', 'root/phpcs.xml'),
            new FileSpec('pint.json', 'root/pint.json', 'formatter'),
            new FileSpec('.github/workflows/ci.yml', 'root/ci.yml'),
            new FileSpec('{{name}}', 'launcher/launcher.sh', executable: true),
            new FileSpec('{{name}}.bat', 'launcher/launcher.bat'),
            new FileSpec('infra/README.md', 'infra/README.md', kind: FileKind::Seed),
            new FileSpec('config/spaces.php', 'config/spaces.php', kind: FileKind::Seed),
            new FileSpec('migrations/.gitkeep', null, 'database', FileKind::Seed),
            new FileSpec('migrations/Billing/Version20260101000000.php', 'database/Migration.php', 'migrations', FileKind::Seed),

            // Repo CLI
            new FileSpec('.cli/.gitignore', 'cli/gitignore'),
            new FileSpec('.cli/console', 'cli/console', executable: true),
            new FileSpec('.cli/src/Application.php', 'cli/src/Application.php'),
            new FileSpec('.cli/src/Project.php', 'cli/src/Project.php'),
            new FileSpec('.cli/src/Tool.php', 'cli/src/Tool.php'),
            new FileSpec('.cli/src/CoreBridge.php', 'cli/src/CoreBridge.php'),
            new FileSpec('.cli/src/Command/CheckCommand.php', 'cli/src/Command/CheckCommand.php'),
            new FileSpec('.cli/src/Command/CheckFileCommand.php', 'cli/src/Command/CheckFileCommand.php'),
            new FileSpec('.cli/src/Command/FixCommand.php', 'cli/src/Command/FixCommand.php'),
            new FileSpec('.cli/src/Command/GenerateCommand.php', 'cli/src/Command/GenerateCommand.php'),
            new FileSpec('.cli/src/Command/WatchCommand.php', 'cli/src/Command/WatchCommand.php'),
            new FileSpec('.cli/src/Command/MakeDtoCommand.php', 'cli/src/Command/MakeDtoCommand.php'),
            new FileSpec('.cli/src/Command/MakeCommandCommand.php', 'cli/src/Command/MakeCommandCommand.php'),
            new FileSpec('.cli/src/Command/TestCommand.php', 'cli/src/Command/TestCommand.php', 'tests'),
            new FileSpec('.cli/src/Command/MakeActionCommand.php', 'cli/src/Command/MakeActionCommand.php', 'actions'),
            new FileSpec('.cli/src/Scaffold.php', 'cli/src/Scaffold.php'),

            // Example space: Billing
            new FileSpec("$billing/BillingSpace.php", 'billing/BillingSpace.php', kind: FileKind::Seed),
            new FileSpec("$billing/Domain/Money.php", 'billing/Domain/Money.php', kind: FileKind::Seed),
            new FileSpec("$billing/Domain/PaymentId.php", 'billing/Domain/PaymentId.php', kind: FileKind::Seed),
            new FileSpec("$billing/Domain/Payment.php", 'billing/Domain/Payment.php', kind: FileKind::Seed),
            new FileSpec("$billing/Domain/Payments.php", 'billing/Domain/Payments.php', kind: FileKind::Seed),
            new FileSpec("$billing/Dto/RefundRequest.php", 'billing/Dto/RefundRequest.php', kind: FileKind::Seed),
            new FileSpec("$billing/Dto/Refund.php", 'billing/Dto/Refund.php', kind: FileKind::Seed),
            new FileSpec("$billing/Errors/RefundError.php", 'billing/Errors/RefundError.php', kind: FileKind::Seed),
            new FileSpec("$billing/Actions/RefundPayment.php", 'billing/Actions/RefundPayment.php', kind: FileKind::Seed),
            new FileSpec('src/Infrastructure/Billing/FixturePayments.php', 'billing/Infrastructure/FixturePayments.php', kind: FileKind::Seed),

            // Surfaces and Infrastructure
            new FileSpec('src/Surfaces/.gitkeep', null, '!runtime', FileKind::Seed),
            new FileSpec('src/Surfaces/Ui/.gitkeep', null, 'runtime', FileKind::Seed),
            new FileSpec('src/Infrastructure/Http/Kernel.php', 'infrastructure/Http/Kernel.php', 'runtime'),
            new FileSpec('src/Infrastructure/App.php', 'infrastructure/App.php', 'actions'),
            new FileSpec('src/Infrastructure/AppSpaces.php', 'infrastructure/AppSpaces.php'),
            new FileSpec('src/Infrastructure/Database/SpaceMigrations.php', 'infrastructure/Database/SpaceMigrations.php', 'migrations'),
            new FileSpec('src/Infrastructure/Jobs/DoctrineQueues.php', 'infrastructure/Jobs/DoctrineQueues.php', 'jobsDatabase', FileKind::Seed),

            // Front end: Astro + Vue, built into public/. Copied as they are; only package.json is rendered.
            new FileSpec('frontend/package.json', 'frontend/package.json', 'ui', FileKind::Seed),
            new FileSpec('frontend/.gitignore', 'frontend/gitignore', 'ui', FileKind::Seed, raw: true),
            new FileSpec('frontend/astro.config.mjs', 'frontend/astro.config.mjs', 'ui', FileKind::Seed, raw: true),
            new FileSpec('frontend/eslint.config.js', 'frontend/eslint.config.js', 'ui', FileKind::Seed, raw: true),
            new FileSpec('frontend/tsconfig.json', 'frontend/tsconfig.json', 'ui', FileKind::Seed, raw: true),
            new FileSpec('frontend/static/favicon.svg', 'frontend/static/favicon.svg', 'ui', FileKind::Seed, raw: true),
            new FileSpec('frontend/src/client.ts', 'frontend/src/client.ts', 'ui', FileKind::Seed, raw: true),
            new FileSpec('frontend/src/components/RefundForm.vue', 'frontend/src/components/RefundForm.vue', 'ui', FileKind::Seed, raw: true),
            new FileSpec('frontend/src/components/ToastRegion.vue', 'frontend/src/components/ToastRegion.vue', 'ui', FileKind::Seed, raw: true),
            new FileSpec('frontend/src/layouts/Shell.astro', 'frontend/src/layouts/Shell.astro', 'ui', FileKind::Seed, raw: true),
            new FileSpec('frontend/src/pages/index.astro', 'frontend/src/pages/index.astro', 'ui', FileKind::Seed, raw: true),
            new FileSpec('frontend/src/styles/app.css', 'frontend/src/styles/app.css', 'ui', FileKind::Seed, raw: true),

            // Entry points and config
            new FileSpec('public/index.php', 'entry/public-index.php', 'runtime'),
            new FileSpec('bin/console', 'entry/console', 'appCli', executable: true),
            new FileSpec('bin/mcp', 'entry/mcp', 'mcp', executable: true),
            new FileSpec('config/doctrine.php', 'config/doctrine.php', 'doctrine || dbal', FileKind::Seed),
            new FileSpec('config/phpstan-doctrine.php', 'database/phpstan-doctrine.php', 'doctrine', FileKind::Seed),
            new FileSpec('src/Infrastructure/Database/ConnectionFactory.php', 'infrastructure/Database/ConnectionFactory.php', 'doctrine || dbal || jobsDatabase', FileKind::Seed),
            new FileSpec('src/Infrastructure/Database/EntityManagerFactory.php', 'infrastructure/Database/EntityManagerFactory.php', 'doctrine', FileKind::Seed),
            new FileSpec('src/Spaces/Billing/Persistence/PaymentRecord.php', 'database/PaymentRecord.php', 'doctrine', FileKind::Seed),
            new FileSpec('src/Infrastructure/Billing/DoctrinePayments.php', 'database/DoctrinePayments.php', 'doctrine', FileKind::Seed),
            new FileSpec('src/Infrastructure/Billing/PaymentRow.php', 'database/PaymentRow.php', 'dbal', FileKind::Seed),
            new FileSpec('src/Infrastructure/Billing/DbalPayments.php', 'database/DbalPayments.php', 'dbal', FileKind::Seed),
            new FileSpec('config/migrations.php', 'config/migrations.php', 'migrations', FileKind::Seed),
            new FileSpec('config/cycle.php', 'config/cycle.php', 'cycle', FileKind::Seed),
            new FileSpec('config/mongodb.php', 'config/mongodb.php', 'document', FileKind::Seed),
            new FileSpec('config/phpstan-odm.php', 'database/phpstan-odm.php', 'document', FileKind::Seed),
            new FileSpec('src/Infrastructure/Database/DocumentManagerFactory.php', 'infrastructure/Database/DocumentManagerFactory.php', 'document', FileKind::Seed),
            new FileSpec('src/Spaces/Billing/Persistence/PaymentDocument.php', 'database/PaymentDocument.php', 'document', FileKind::Seed),
            new FileSpec('src/Infrastructure/Billing/MongoPayments.php', 'database/MongoPayments.php', 'document', FileKind::Seed),
            new FileSpec('src/Infrastructure/Database/OrmFactory.php', 'infrastructure/Database/OrmFactory.php', 'cycle', FileKind::Seed),
            new FileSpec('src/Spaces/Billing/Persistence/PaymentRecord.php', 'database/CyclePaymentRecord.php', 'cycle', FileKind::Seed),
            new FileSpec('src/Infrastructure/Billing/CyclePayments.php', 'database/CyclePayments.php', 'cycle', FileKind::Seed),

            // Tests
            new FileSpec('phpunit.xml.dist', 'tests/phpunit.xml.dist', 'tests'),
            new FileSpec('tests/Pest.php', 'tests/Pest.php', 'pest', FileKind::Seed),
            new FileSpec('tests/Billing/RefundPaymentTest.php', 'tests/RefundPaymentTest.pest.php', 'pest', FileKind::Seed),
            new FileSpec('tests/Billing/RefundPaymentTest.php', 'tests/RefundPaymentTest.phpunit.php', 'phpunit', FileKind::Seed),
            new FileSpec('tests/Billing/PaymentsTest.php', 'tests/PaymentsTest.pest.php', 'pest && database', FileKind::Seed),
            new FileSpec('tests/Billing/DocumentPaymentsTest.php', 'tests/DocumentPaymentsTest.pest.php', 'pest && document', FileKind::Seed),
            new FileSpec('tests/Billing/DocumentPaymentsTest.php', 'tests/DocumentPaymentsTest.phpunit.php', 'phpunit && document', FileKind::Seed),
            new FileSpec('tests/Billing/PaymentsTest.php', 'tests/PaymentsTest.phpunit.php', 'phpunit && database', FileKind::Seed),

            // Docker
            new FileSpec('compose.yaml', 'docker/compose.yaml', 'docker'),
            new FileSpec('compose.override.yaml', 'docker/compose.override.yaml', 'docker'),
            new FileSpec('.dockerignore', 'docker/dockerignore', 'docker'),
            new FileSpec('docker/app/Dockerfile', 'docker/app/Dockerfile', 'docker'),
            new FileSpec('docker/app/Caddyfile', 'docker/app/Caddyfile', 'docker'),
            new FileSpec('docker/app/php.ini', 'docker/app/php.ini', 'docker'),
            new FileSpec('docker/app/entrypoint.sh', 'docker/app/entrypoint.sh', 'docker', executable: true),
            new FileSpec('docker/postgres/init/01-init.sql', 'docker/postgres/01-init.sql', 'docker && postgres', FileKind::Seed),

            // Seeders and integrations (icphp/infrastructure)
            new FileSpec("$billing/Seeds/ReferencePayment.php", 'seeds/ReferencePayment.php', 'seeds', FileKind::Seed),
            new FileSpec("$billing/Seeds/SamplePayments.php", 'seeds/SamplePayments.php', 'seeds', FileKind::Seed),
            new FileSpec('src/Infrastructure/AppSeeds.php', 'seeds/AppSeeds.php', 'seeds', FileKind::Seed),
            new FileSpec('src/Infrastructure/AppIntegrations.php', 'integrations/AppIntegrations.php', 'integrations', FileKind::Seed),
            new FileSpec('src/Infrastructure/Mail/MailSettings.php', 'integrations/MailSettings.php', 'integrations', FileKind::Seed),
            new FileSpec('src/Infrastructure/Mail/MailIntegration.php', 'integrations/MailIntegration.php', 'integrations', FileKind::Seed),
        ];
    }
}
