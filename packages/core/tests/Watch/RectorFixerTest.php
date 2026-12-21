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

    public function testAddsProvableNativeTypesWithoutDocblocks(): void
    {
        $file = $this->project->write('src/Prices.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App;

            final readonly class Prices
            {
                public function __construct(private int $base)
                {
                }

                public function base()
                {
                    return $this->base;
                }

                public function label(bool $sale)
                {
                    if ($sale) {
                        return 'sale';
                    }

                    return 'full';
                }

                public function isCheap()
                {
                    return $this->base < 10;
                }

                public function copy()
                {
                    return new self($this->base);
                }

                public function log(string $line)
                {
                    echo $line;
                }

                public function mapper()
                {
                    return array_map(fn (int $value) => $value * 2, [$this->base]);
                }
            }
            PHP);

        $this->fixer()->fix($file);

        $fixed = $this->project->read('src/Prices.php');
        self::assertStringContainsString('public function base(): int', $fixed);
        self::assertStringContainsString('public function label(bool $sale): string', $fixed);
        self::assertStringContainsString('public function isCheap(): bool', $fixed);
        self::assertStringContainsString('public function copy(): self', $fixed);
        self::assertStringContainsString('public function log(string $line): void', $fixed);
        self::assertStringContainsString('public function mapper(): array', $fixed);
        self::assertStringContainsString('fn (int $value): int => $value * 2', $fixed);
        self::assertStringNotContainsString('/**', $fixed);
    }

    public function testLeavesReturnTypesOfOverridableMethodsAlone(): void
    {
        $file = $this->project->write('src/Base.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App;

            use Icphp\Core\Attribute\Open;

            #[Open]
            class Base
            {
                public function hook()
                {
                }

                public function size()
                {
                    return 1;
                }
            }
            PHP);
        $this->project->write('src/Child.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App;

            final class Child extends Base
            {
                public function hook()
                {
                    return 5;
                }

                public function size()
                {
                    return 'many';
                }
            }
            PHP);

        $this->fixer()->fix($file);

        $fixed = $this->project->read('src/Base.php');
        self::assertStringContainsString("public function hook()\n", $fixed);
        self::assertStringContainsString("public function size()\n", $fixed);
    }

    private function fixer(): RectorFixer
    {
        $config = Config::load($this->project->root);
        $rector = dirname(__DIR__, 2) . '/vendor/bin/rector';

        return new RectorFixer($config, new SourceScanner($config), $rector);
    }
}
