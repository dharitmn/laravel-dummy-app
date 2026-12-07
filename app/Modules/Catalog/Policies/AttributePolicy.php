<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Policies;

class AttributePolicy extends CatalogPolicy
{
    protected string $resource = 'attributes';
}
