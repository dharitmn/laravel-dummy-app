<?php

declare(strict_types=1);

namespace App\Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Repositories\CustomerRepository;
use App\Modules\Dashboard\Services\DashboardService;
use App\Modules\Notification\Services\NotificationService;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Repositories\ProjectRepository;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MobileAppController extends Controller
{
    use AuthorizesRequests;

    public function dashboard(Request $request, DashboardService $dashboard): View
    {
        return view('mobile.dashboard', [
            'stats' => $dashboard->stats($request->user()),
            'deadlines' => $dashboard->upcomingDeadlines(3),
        ]);
    }

    public function customers(Request $request, CustomerRepository $customers): View
    {
        $this->authorize('viewAny', Customer::class);

        return view('mobile.customers.index', [
            'customers' => $customers->search(
                term: $request->string('q')->toString() ?: null,
                status: $request->string('status')->toString() ?: null,
                perPage: 20,
            ),
        ]);
    }

    public function customer(Customer $customer): View
    {
        $this->authorize('view', $customer);

        return view('mobile.customers.show', [
            'customer' => $customer->load(['projects' => fn ($q) => $q->latest()]),
        ]);
    }

    public function projects(Request $request, ProjectRepository $projects): View
    {
        $this->authorize('viewAny', Project::class);

        return view('mobile.projects.index', [
            'projects' => $projects->search(
                term: $request->string('q')->toString() ?: null,
                status: $request->string('status')->toString() ?: null,
                assignedTo: $request->boolean('mine') ? $request->user()->id : null,
                perPage: 20,
            ),
        ]);
    }

    public function project(Project $project): View
    {
        $this->authorize('view', $project);

        return view('mobile.projects.show', [
            'project' => $project->load(['customer', 'assignee']),
        ]);
    }

    public function notifications(Request $request, NotificationService $notifications): View
    {
        return view('mobile.notifications', [
            'notifications' => $notifications->paginate($request->user(), perPage: 20),
        ]);
    }

    public function markNotificationRead(Request $request, string $id, NotificationService $notifications): RedirectResponse
    {
        $notifications->markAsRead($request->user(), $id);

        return back();
    }
}
