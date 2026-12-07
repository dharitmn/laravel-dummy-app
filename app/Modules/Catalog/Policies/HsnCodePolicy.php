<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Policies;

class HsnCodePolicy extends CatalogPolicy
{
    protected string $resource = 'hsn_codes';
}
