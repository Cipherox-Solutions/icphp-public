<?php

declare(strict_types=1);

return [
    'paths' => ['src', 'tests'],
    'types' => [
        'RefundResult' => ['value' => App\Billing\Refund::class, 'error' => App\Billing\RefundError::class],
    ],
];
