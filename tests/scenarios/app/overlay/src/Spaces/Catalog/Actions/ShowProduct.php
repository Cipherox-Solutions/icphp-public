<?php

declare(strict_types=1);

namespace App\Spaces\Catalog\Actions;

use App\Spaces\Catalog\Dto\Product;
use App\Spaces\Catalog\Dto\ProductRequest;
use App\Spaces\Catalog\Errors\CatalogError;
use Icphp\Actions\All;
use Icphp\Actions\Attribute\Action;
use Icphp\Actions\Attribute\Expose;
use Icphp\Actions\Attribute\PublicAccess;
use Icphp\Actions\Attribute\Space;
use Icphp\Actions\Effect\Effects;
use Icphp\Core\Attribute\Reads;

/** Anyone may look a product up: `sku-1` exists, `sku-old` is discontinued, anything else is unknown. */
#[Action('Show one product.')]
#[Space('catalog')]
#[PublicAccess]
#[Reads]
#[Expose(All::class)]
final readonly class ShowProduct
{
    public function __invoke(ProductRequest $request, Effects $effects): ShowProductResult
    {
        if ($request->sku === 'sku-old') {
            return ShowProductResult::err(CatalogError::Discontinued);
        }
        if ($request->sku !== 'sku-1') {
            return ShowProductResult::err(CatalogError::UnknownProduct);
        }
        $effects->toast('Product loaded.');

        return ShowProductResult::ok(new Product('sku-1', 'Sample product', 1250));
    }
}
