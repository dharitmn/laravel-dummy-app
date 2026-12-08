<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Services;

use App\Models\User;
use App\Modules\Report\Services\SalesReportService;
use Spatie\Activitylog\Models\Activity;

class DashboardService
{
    public function __construct(protected SalesReportService $sales)
    {
    }

    /**
     * The numbers on the admin dashboard and in the staff API. Each figure is null for
     * users without the matching permission. The CRM figures were removed in Phase 7
     * (decision D12); the CRM tables and data are kept.
     *
     * @return array<string, mixed>
     */
    public function stats(User $user): array
    {
        return [
            'users_total' => $user->can('users.view') ? User::query()->count() : null,
            // Today's orders and fulfilment queue (Phase 5); null without orders.view.
            'commerce' => $user->can('orders.view') ? $this->sales->today() : null,
        ];
    }

    /**
     * Recent activity feed (admin/manager only, backed by spatie/activitylog).
     */
    public function recentActivity(User $user, int $limit = 10)
    {
        if (! $user->can('activity.view')) {
            return collect();
        }

        return Activity::query()
            ->with('causer')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (Activity $activity) => [
                'description' => $activity->description,
                'log_name' => $activity->log_name,
                'causer' => $activity->causer?->name,
                'subject_type' => $activity->subject_type ? class_basename($activity->subject_type) : null,
                'created_at' => $activity->created_at,
            ]);
    }
}
