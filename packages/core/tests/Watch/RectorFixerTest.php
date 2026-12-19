<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Watch;

use Icphp\Core\Generator\Config;
use Icphp\Core\Generator\SourceScanner;
use Icphp\Core\Tests\Support\TempProject;
use Icphp\Core\Watch\RectorFixer;
use PHPUnit\Framework\TestCase;

/** Runs the real Rector binary on a throwaway project. */
final class RectorFixerTest extends TestCase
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

    public function testAppliesTheSafeFixesAndHonoursOpenMutableAndSubclasses(): void
    {
        $plain = $this->project->write('src/Plain.php', <<<'PHP'
            <?php

            namespace App;

            class Plain
            {
                private int $count;

                public function __construct(int $count)
                {
                    $this->count = $count;
                }

                public function count(): int
                {
                    return $this->count;
                }
            }
            PHP);
        $open = $this->project->write('src/Base.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App;

            use Icphp\Core\Attribute\Open;

            #[Open]
            class Base
            {
            }
            PHP);
        $parent = $this->project->write('src/Animal.php', "<?php\n\ndeclare(strict_types=1);\n\nnamespace App;\n\nclass Animal\n{\n}\n");
        $this->project->write('src/Dog.php', "<?php\n\ndeclare(strict_types=1);\n\nnamespace App;\n\nfinal class Dog extends Animal\n{\n}\n");
        $mutable = $this->project->write('src/Counter.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App;

            use Icphp\Core\Attribute\Mutable;

            #[Mutable]
            final class Counter
            {
                private int $count;

                public function __construct(int $count)
                {
                    $this->count = $count;
                }
            }
            PHP);

        $this->fixer()->fix($plain, $open, $parent, $mutable);

        $fixedPlain = $this->project->read('src/Plain.php');
        self::assertStringContainsString('declare(strict_types=1);', $fixedPlain);
        self::assertStringContainsString('final readonly class Plain', $fixedPlain);
        self::assertStringContainsString("#[Open]\nclass Base", $this->project->read('src/Base.php'));
        self::assertStringContainsString("\nclass Animal", $this->project->read('src/Animal.php'));
        self::assertStringContainsString("final class Counter\n{\n    private int \$count;", $this->project->read('src/Counter.php'));
    }

    private function fixer(): RectorFixer
    {
        $config = Config::load($this->project->root);
        $rector = dirname(__DIR__, 2) . '/vendor/bin/rector';

        return new RectorFixer($config, new SourceScanner($config), $rector);
    }
}
