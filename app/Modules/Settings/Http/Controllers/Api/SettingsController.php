<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Settings\Http\Requests\UpdateSettingsRequest;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;

class SettingsController extends Controller
{
    use ApiResponses;

    public function __construct(protected SettingsService $settings)
    {
    }

    public function index(): JsonResponse
    {
        return $this->success($this->settings->all());
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $this->settings->update($request->validated()['settings']);

        return $this->success($this->settings->all(), 'Settings saved.');
    }
}
