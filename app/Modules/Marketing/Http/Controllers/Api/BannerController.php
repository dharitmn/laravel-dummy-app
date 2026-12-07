<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Marketing\Http\Resources\BannerResource;
use App\Modules\Marketing\Services\BannerService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;

/**
 * Public: the banners to show now, in order. No account needed.
 */
class BannerController extends Controller
{
    use ApiResponses;

    public function index(BannerService $banners): JsonResponse
    {
        return $this->success(BannerResource::collection($banners->live())->resolve());
    }
}
