<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Policies;

class BrandPolicy extends CatalogPolicy
{
    protected string $resource = 'brands';
}
