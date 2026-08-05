<?php

declare(strict_types=1);

namespace App\Modules\Notification\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Notification\Http\Resources\NotificationResource;
use App\Modules\Notification\Services\NotificationService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponses;

    public function __construct(protected NotificationService $notifications)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->notifications->paginate(
            $request->user(),
            $request->boolean('unread'),
            min($request->integer('per_page', 15), 100),
        );

        return $this->paginated(NotificationResource::collection($paginator));
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return $this->success([
            'count' => $this->notifications->unreadCount($request->user()),
        ]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        if (! $this->notifications->markAsRead($request->user(), $id)) {
            return $this->error('Notification not found.', 404);
        }

        return $this->success(null, 'Notification marked as read.');
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $this->notifications->markAllAsRead($request->user());

        return $this->success(null, 'All notifications marked as read.');
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        if (! $this->notifications->delete($request->user(), $id)) {
            return $this->error('Notification not found.', 404);
        }

        return $this->noContent('Notification deleted.');
    }
}
