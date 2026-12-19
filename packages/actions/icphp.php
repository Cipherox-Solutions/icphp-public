<?php

declare(strict_types=1);

return [
    'paths' => ['src', 'tests'],
    'types' => [
        'StringListMap' => ['value' => Icphp\Core\StringList::class],
        'RefundResult' => ['value' => Icphp\Actions\Tests\Fixture\Billing\Refund::class, 'error' => Icphp\Actions\Tests\Fixture\Billing\RefundError::class],
    ],
];
