#!/usr/bin/env bash
# A scripted solution, run in the project folder. It proves the scenario's assertions pass on a correct answer.
set -euo pipefail

./eval make:action CancelOrder --space=Orders

cat >src/Spaces/Orders/Dto/CancelOrderRequest.php <<'PHP'
<?php

declare(strict_types=1);

namespace App\Spaces\Orders\Dto;

final readonly class CancelOrderRequest
{
    public function __construct(public int $orderId) {}
}
PHP
cat >src/Spaces/Orders/Dto/Cancellation.php <<'PHP'
<?php

declare(strict_types=1);

namespace App\Spaces\Orders\Dto;

final readonly class Cancellation
{
    public function __construct(public int $orderId) {}
}
PHP
mkdir -p src/Spaces/Orders/Errors
cat >src/Spaces/Orders/Errors/CancellationError.php <<'PHP'
<?php

declare(strict_types=1);

namespace App\Spaces\Orders\Errors;

use Icphp\Actions\Attribute\Status;

enum CancellationError: string
{
    #[Status(404)]
    case UnknownOrder = 'unknown_order';
}
PHP
cat >src/Spaces/Orders/Actions/CancelOrder.php <<'PHP'
<?php

declare(strict_types=1);

namespace App\Spaces\Orders\Actions;

use App\Spaces\Orders\Dto\Cancellation;
use App\Spaces\Orders\Dto\CancelOrderRequest;
use App\Spaces\Orders\Errors\CancellationError;
use Icphp\Actions\All;
use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\Permission;
use Icphp\Actions\Attribute\Space;

#[Action('Cancel an order.')]
#[Space('orders')]
#[Permission('orders.cancel-order')]
#[Expose(All::class)]
final readonly class CancelOrder
{
    public function __invoke(CancelOrderRequest $request): CancellationResult
    {
        if ($request->orderId < 1) {
            return CancellationResult::err(CancellationError::UnknownOrder);
        }

        return CancellationResult::ok(new Cancellation($request->orderId));
    }
}
PHP
cat >.register.php <<'PHP'
<?php

declare(strict_types=1);

$config = file_get_contents('icphp.php');
$entry = "'types' => [\n        'App\\Spaces\\Orders\\Actions\\CancellationResult' => [\n            'value' => App\\Spaces\\Orders\\Dto\\Cancellation::class,\n            'error' => App\\Spaces\\Orders\\Errors\\CancellationError::class,\n        ],";
file_put_contents('icphp.php', str_replace("'types' => [", $entry, $config, $count));
if ($count !== 1) {
    fwrite(STDERR, "icphp.php has no types list\n");
    exit(1);
}
PHP
php .register.php
rm .register.php
mkdir -p tests/Orders
cat >tests/Orders/CancelOrderTest.php <<'PHP'
<?php

declare(strict_types=1);

use App\Spaces\Orders\Actions\CancelOrder;
use App\Spaces\Orders\Dto\CancelOrderRequest;
use App\Spaces\Orders\Errors\CancellationError;

it('cancels an order', function (): void {
    $result = (new CancelOrder())(new CancelOrderRequest(7));

    expect($result->isErr())->toBeFalse();
    expect($result->value()->orderId)->toBe(7);
});

it('rejects an unknown order', function (): void {
    $result = (new CancelOrder())(new CancelOrderRequest(0));

    expect($result->isErr())->toBeTrue();
    expect($result->error())->toBe(CancellationError::UnknownOrder);
});
PHP
php .cli/console generate
