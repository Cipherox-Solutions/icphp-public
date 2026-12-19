<?php

declare(strict_types=1);

namespace Icphp\Actions\Effect;

enum ToastLevel: string
{
    case Info = 'info';
    case Success = 'success';
    case Warning = 'warning';
    case Error = 'error';
}
