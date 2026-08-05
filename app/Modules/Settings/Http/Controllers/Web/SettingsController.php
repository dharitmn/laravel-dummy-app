<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Settings\Http\Requests\UpdateSettingsRequest;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(protected SettingsService $settings)
    {
    }

    public function index(): View
    {
        return view('settings.index', [
            'groups' => $this->settings->grouped(),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $this->settings->update($request->validated()['settings']);

        return back()->with('success', 'Settings saved.');
    }
}
