<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Policies;

use App\Models\User;
use App\Modules\Marketing\Models\Banner;

class BannerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('banners.view');
    }

    public function create(User $user): bool
    {
        return $user->can('banners.create');
    }

    public function update(User $user, Banner $banner): bool
    {
        return $user->can('banners.update');
    }

    public function delete(User $user, Banner $banner): bool
    {
        return $user->can('banners.delete');
    }
}
