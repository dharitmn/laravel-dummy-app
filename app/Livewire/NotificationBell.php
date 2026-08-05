<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Modules\Notification\Services\NotificationService;
use Livewire\Component;

class NotificationBell extends Component
{
    public function render(NotificationService $notifications)
    {
        return view('livewire.notification-bell', [
            'unreadCount' => $notifications->unreadCount(auth()->user()),
        ]);
    }
}
