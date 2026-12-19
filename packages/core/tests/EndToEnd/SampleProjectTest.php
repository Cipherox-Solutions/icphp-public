<?php

declare(strict_types=1);

namespace Icphp\Core\Tests\EndToEnd;

use Icphp\Core\Generator\Config;
use Icphp\Core\Generator\Generator;
use Icphp\Core\Generator\SourceScanner;
use Icphp\Core\Process\Process;
use Icphp\Core\StringList;
use Icphp\Core\Tests\Support\TempProject;
use Icphp\Core\Watch\RectorFixer;
use Icphp\Core\Watch\Watcher;
use PHPUnit\Framework\TestCase;

/** A sample project goes through generate and watch, then passes PHPStan with the core preset. */
final class SampleProjectTest extends TestCase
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

    public function testGenerateWatchAndChecksPass(): void
    {
        $this->writeSampleProject();
        $config = Config::load($this->project->root);
        $generator = Generator::create($config);
        $watcher = new Watcher($config, $generator, new RectorFixer($config, new SourceScanner($config), dirname(__DIR__, 2) . '/vendor/bin/rector'));

        self::assertSame(
            ['src/Shop/OrderList.php', 'src/Shop/OrderResult.php'],
            $watcher->start()->written->toArray(),
        );

        $this->project->write('src/Shop/Basket.php', <<<'PHP'
            <?php

            namespace App\Shop;

            class Basket
            {
                public function __construct(private OrderList $orders)
                {
                }

                public function total(): int
                {
                    $total = 0;
                    foreach ($this->orders as $order) {
                        $total += $order->cents;
                    }

                    return $total;
                }
            }
            PHP);
        touch($this->project->path('src/Shop/Basket.php'), time() + 5);

        self::assertSame(['saved   src/Shop/Basket.php'], $watcher->tick()->toArray());
        $basket = $this->project->read('src/Shop/Basket.php');
        self::assertStringContainsString('declare(strict_types=1);', $basket);
        self::assertStringContainsString('final readonly class Basket', $basket);
        self::assertTrue($generator->check()->isClean());

        $phpstan = Process::run($this->project->root, new StringList(
            PHP_BINARY,
            dirname(__DIR__, 2) . '/vendor/bin/phpstan',
            'analyse',
            '--no-progress',
            '--memory-limit=1G',
            '--error-format=raw',
        ));
        self::assertSame(0, $phpstan->exitCode, $phpstan->output());
    }

    private function writeSampleProject(): void
    {
        $core = dirname(__DIR__, 2);
        $this->project->write('phpstan.neon', <<<NEON
            includes:
                - {$core}/extension.neon
                - {$core}/preset.neon

            parameters:
                paths:
                    - src
                tmpDir: .phpstan-cache
                bootstrapFiles:
                    - {$core}/vendor/autoload.php
            NEON);
        $this->project->write('src/Shop/Order.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App\Shop;

            final readonly class Order
            {
                public function __construct(public string $id, public int $cents)
                {
                }
            }
            PHP);
        $this->project->write('src/Shop/OrderError.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App\Shop;

            enum OrderError
            {
                case NotFound;
            }
            PHP);
        $this->project->write('src/Shop/Orders.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App\Shop;

            final readonly class Orders
            {
                public function __construct(private OrderList $orders)
                {
                }

                public function find(string $id): OrderResult
                {
                    foreach ($this->orders as $order) {
                        if ($order->id === $id) {
                            return OrderResult::ok($order);
                        }
                    }

                    return OrderResult::err(OrderError::NotFound);
                }

                public function cents(string $id): int
                {
                    $result = $this->find($id);
                    if ($result->isErr()) {
                        return 0;
                    }

                    return $result->value()->cents;
                }
            }
            PHP);
    }
}
