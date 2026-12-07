<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Services;

use App\Models\User;
use App\Modules\Customer\Enums\CustomerStatus;
use App\Modules\Customer\Models\Customer;
use App\Modules\Project\Enums\ProjectStatus;
use App\Modules\Project\Models\Project;
use App\Modules\Report\Services\SalesReportService;
use Spatie\Activitylog\Models\Activity;

class DashboardService
{
    public function __construct(protected SalesReportService $sales)
    {
    }

    /**
     * Aggregate the numbers shown on both the web dashboard and mobile home.
     * CRM numbers are null for users who may not see customers or projects (for
     * example the catalog roles), the same way users_total already works, and when
     * $withCrm is false: the web dashboard passes crm.web_enabled, the staff API
     * crm.api_enabled (decision D1).
     *
     * @return array<string, mixed>
     */
    public function stats(User $user, bool $withCrm = true): array
    {
        $customers = $withCrm && $user->can('customers.view');
        $projects = $withCrm && $user->can('projects.view');

        $projectsByStatus = ! $projects ? collect() : Project::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'customers_total' => $customers ? Customer::query()->count() : null,
            'customers_active' => $customers ? Customer::query()->where('status', CustomerStatus::Active)->count() : null,
            'customers_leads' => $customers ? Customer::query()->where('status', CustomerStatus::Lead)->count() : null,
            'projects_total' => $projects ? (int) $projectsByStatus->sum() : null,
            'projects_by_status' => ! $projects ? collect() : collect(ProjectStatus::cases())
                ->mapWithKeys(fn (ProjectStatus $status) => [
                    $status->value => (int) ($projectsByStatus[$status->value] ?? 0),
                ]),
            'projects_overdue' => ! $projects ? null : Project::query()
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', today())
                ->whereNotIn('status', [ProjectStatus::Completed, ProjectStatus::Cancelled])
                ->count(),
            'my_open_projects' => ! $projects ? null : Project::query()
                ->where('assigned_to', $user->id)
                ->whereNotIn('status', [ProjectStatus::Completed, ProjectStatus::Cancelled])
                ->count(),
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

    /**
     * Projects closest to their deadline, for the dashboard side panel. Empty for
     * users who may not see projects.
     */
    public function upcomingDeadlines(User $user, int $limit = 5, bool $withCrm = true)
    {
        if (! $withCrm || ! $user->can('projects.view')) {
            return collect();
        }

        return Project::query()
            ->with(['customer:id,uuid,name'])
            ->whereNotNull('due_date')
            ->whereNotIn('status', [ProjectStatus::Completed, ProjectStatus::Cancelled])
            ->orderBy('due_date')
            ->limit($limit)
            ->get();
    }
}
