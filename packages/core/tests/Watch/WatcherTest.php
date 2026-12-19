<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\Watch;

use Icphp\Core\Generator\Config;
use Icphp\Core\Generator\Generator;
use Icphp\Core\StringList;
use Icphp\Core\Tests\Support\TempProject;
use Icphp\Core\Watch\Fixer;
use Icphp\Core\Watch\WatchException;
use Icphp\Core\Watch\Watcher;
use PHPUnit\Framework\TestCase;

final class WatcherTest extends TestCase
{
    private TempProject $project;

    private StringList $fixed;

    private bool $failFix = false;

    private int $clock;

    #[\Override]
    protected function setUp(): void
    {
        $this->project = new TempProject();
        $this->fixed = new StringList();
        $this->clock = time();
        $this->project->write('src/Order.php', "<?php\n\nnamespace App;\n\nfinal class Order {}\n");
    }

    #[\Override]
    protected function tearDown(): void
    {
        $this->project->remove();
    }

    public function testStartGeneratesAndAQuietTickDoesNothing(): void
    {
        $watcher = $this->watcher();

        self::assertTrue($watcher->start()->isClean());
        self::assertTrue($watcher->tick()->isEmpty());
        self::assertTrue($this->fixed->isEmpty());
    }

    public function testASavedFileIsFixedThenGenerated(): void
    {
        $watcher = $this->watcher();
        $watcher->start();
        $this->save('src/Orders.php', "<?php\n\nnamespace App;\n\nfinal class Orders { public function all(): OrderList {} }\n");

        $messages = $watcher->tick();

        self::assertSame(['saved   src/Orders.php', 'wrote   src/OrderList.php'], $messages->toArray());
        self::assertSame([$this->project->path('src/Orders.php')], $this->fixed->toArray());
        self::assertTrue($this->project->exists('src/OrderList.php'));
        self::assertTrue($watcher->tick()->isEmpty(), 'Generated files must not trigger another round.');
    }

    public function testErrorsAreReportedAndWatchingContinues(): void
    {
        $watcher = $this->watcher();
        $watcher->start();
        $this->save('src/Report.php', "<?php\n\nnamespace App;\n\nfinal class Report { public function all(): ThingList {} }\n");

        $messages = $watcher->tick();

        self::assertCount(2, $messages);
        self::assertStringStartsWith('error   The type generator found problems:', $messages->get(1));

        $this->failFix = true;
        $this->save('src/Report.php', "<?php\n\nnamespace App;\n\nfinal class Report {}\n");
        self::assertSame(['saved   src/Report.php', 'error   fixer broke'], $watcher->tick()->toArray());
    }

    public function testRejectsATooShortInterval(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $config = Config::load($this->project->root);
        new Watcher($config, Generator::create($config), $this->fixer(), 10);
    }

    private function watcher(): Watcher
    {
        $config = Config::load($this->project->root);

        return new Watcher($config, Generator::create($config), $this->fixer(), 50);
    }

    private function fixer(): Fixer
    {
        return new class ($this) implements Fixer {
            public function __construct(private readonly WatcherTest $test)
            {
            }

            #[\Override]
            public function fix(string ...$files): void
            {
                $this->test->recordFix(...$files);
            }
        };
    }

    public function recordFix(string ...$files): void
    {
        if ($this->failFix) {
            throw WatchException::because('fixer broke');
        }
        $this->fixed = $this->fixed->withAll(new StringList(...$files));
    }

    private function save(string $relative, string $content): void
    {
        $path = $this->project->write($relative, $content);
        $this->clock += 10;
        touch($path, $this->clock);
    }
}
