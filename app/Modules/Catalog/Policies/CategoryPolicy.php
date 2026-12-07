<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Policies;

class CategoryPolicy extends CatalogPolicy
{
    protected string $resource = 'categories';
}
