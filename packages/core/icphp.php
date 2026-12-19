<?php

declare(strict_types=1);

// The scalar collections core ships for every project; the generator derives the rest from the code.
return [
    'paths' => ['src'],
    'types' => [
        'Icphp\Core\IntList' => 'int',
        'Icphp\Core\StringList' => 'string',
        'Icphp\Core\FloatList' => 'float',
        'Icphp\Core\BoolList' => 'bool',
        'Icphp\Core\IntMap' => 'int',
        'Icphp\Core\StringMap' => 'string',
        'Icphp\Core\PHPStan\FileFlagMap' => 'bool',
    ],
];
