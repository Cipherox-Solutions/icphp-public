<?php

declare(strict_types=1);

// The sample app's Result types: the generator derives the rest from their names.
return [
    'paths' => ['src'],
    'types' => [
        'App\\Spaces\\Billing\\Actions\\RefundResult' => [
            'value' => App\Spaces\Billing\Dto\Refund::class,
            'error' => App\Spaces\Billing\Errors\RefundError::class,
        ],
        'App\\Spaces\\Catalog\\Actions\\ShowProductResult' => [
            'value' => App\Spaces\Catalog\Dto\Product::class,
            'error' => App\Spaces\Catalog\Errors\CatalogError::class,
        ],
    ],
];
