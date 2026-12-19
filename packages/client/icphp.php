<?php

declare(strict_types=1);

return [
    'paths' => ['php/src', 'php/tests'],
    'types' => [
        'OrderResult' => ['value' => Icphp\Client\Tests\Fixture\Shop\Order::class, 'error' => Icphp\Client\Tests\Fixture\Shop\OrderError::class],
    ],
];
