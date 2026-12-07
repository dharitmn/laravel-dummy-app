<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Policies;

use App\Models\User;
use App\Modules\Catalog\Models\Product;

/**
 * Variants and images are part of the product: managing them needs products.update.
 */
class ProductPolicy extends CatalogPolicy
{
    protected string $resource = 'products';

    public function publish(User $user, Product $product): bool
    {
        return $user->can('products.publish');
    }
}
