<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Warnings;

use Icphp\Core\Console\BufferedOutput;
use Icphp\Core\Tests\Support\TempProject;
use Icphp\Core\Warnings\WarningsPass;
use PHPUnit\Framework\TestCase;

/** Runs the real PHPStan binary on a throwaway project. */
final class WarningsPassTest extends TestCase
{
    private TempProject $project;

    #[\Override]
    protected function setUp(): void
    {
        $this->project = new TempProject();
    }

    #[\Override]
    protected function tearDown(): void
    {
        $this->project->remove();
    }

    public function testReportsWarningsAndStillExitsZero(): void
    {
        $extension = dirname(__DIR__, 2) . '/extension.neon';
        $this->project->write('phpstan.neon', "includes:\n    - '{$extension}'\n\nparameters:\n    level: 5\n    paths: [src]\n");
        $this->project->write('src/Reader.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App;

            final class Reader
            {
                public function read(string $path): string|false
                {
                    return file_get_contents($path);
                }
            }
            PHP);
        $output = new BufferedOutput();

        $exitCode = $this->pass()->run($output);

        self::assertSame(0, $exitCode, $output->text());
        self::assertSame([
            'warning src/Reader.php:9 Return type includes false as a failure value. Return a generated Result, or throw, instead. [icphp.failureReturn]',
            '1 warning (advisory: the build does not fail on these).',
        ], $output->lines()->toArray());
    }

    public function testFailsWhenPhpstanCannotRun(): void
    {
        $this->project->write('phpstan.neon', "parameters:\n    level: 5\n    paths: [missing]\n");
        $output = new BufferedOutput();

        self::assertSame(1, $this->pass()->run($output));
        self::assertStringStartsWith('PHPStan could not run the warnings pass:', $output->text());
    }

    public function testFailsWithoutAConfig(): void
    {
        $output = new BufferedOutput();

        self::assertSame(1, $this->pass()->run($output));
        self::assertStringStartsWith('No PHPStan config at', $output->text());
    }

    private function pass(): WarningsPass
    {
        return new WarningsPass($this->project->root, 'phpstan.neon', dirname(__DIR__, 2) . '/vendor/bin/phpstan');
    }
}
