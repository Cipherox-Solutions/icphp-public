<?php

declare(strict_types=1);

// Writes N trivial actions into the bench space, so routing and discovery run at the size of a real app.
[, $count, $dir] = $argv + [null, null, null];
if (!is_numeric($count) || !is_string($dir)) {
    fwrite(STDERR, "Usage: php filler.php <count> <actions-dir>\n");
    exit(1);
}
for ($i = 1; $i <= (int) $count; ++$i) {
    $class = sprintf('Filler%03d', $i);
    $code = <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\Spaces\Bench\Actions;

        use App\Spaces\Bench\Dto\Greeting;
        use Icphp\Actions\All;
        use Icphp\Actions\Attribute\Action;
        use Icphp\Actions\Attribute\Expose;
        use Icphp\Actions\Attribute\Permission;
        use Icphp\Actions\Attribute\Space;
        use Icphp\Core\Attribute\Reads;

        #[Action('Filler action {$i}.')]
        #[Space('bench')]
        #[Permission('bench.filler')]
        #[Expose(All::class)]
        #[Reads]
        final readonly class {$class}
        {
            public function __invoke(): Greeting
            {
                return new Greeting('filler', 0, false, false);
            }
        }

        PHP;
    if (file_put_contents("{$dir}/{$class}.php", $code) === false) {
        fwrite(STDERR, "Cannot write {$dir}/{$class}.php\n");
        exit(1);
    }
}
