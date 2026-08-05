<?php

declare(strict_types=1);

namespace App\Modules\Notification\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Notification\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(protected NotificationService $notifications)
    {
    }

    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $this->notifications->paginate(
                $request->user(),
                $request->boolean('unread'),
            ),
        ]);
    }

    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        $this->notifications->markAsRead($request->user(), $id);

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $this->notifications->markAllAsRead($request->user());

        return back()->with('success', 'All notifications marked as read.');
    }
}
