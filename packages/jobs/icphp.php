<?php

declare(strict_types=1);

return [
    'paths' => ['src', 'tests'],
    'types' => [
        'TransportMap' => ['value' => Symfony\Component\Messenger\Transport\TransportInterface::class],
    ],
];
