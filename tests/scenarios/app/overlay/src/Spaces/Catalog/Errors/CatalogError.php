<?php

declare(strict_types=1);

namespace App\Spaces\Catalog\Errors;

use Icphp\Actions\Attribute\Status;

enum CatalogError: string
{
    #[Status(404)]
    case UnknownProduct = 'unknown_product';
    #[Status(410)]
    case Discontinued = 'discontinued';
}
