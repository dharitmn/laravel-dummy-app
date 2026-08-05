<?php

declare(strict_types=1);

namespace App\Modules\Project\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Project\Http\Requests\StoreProjectRequest;
use App\Modules\Project\Http\Requests\UpdateProjectRequest;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Services\ProjectService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProjectController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected ProjectService $projectService)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Project::class);

        return view('projects.index');
    }

    public function create(): View
    {
        $this->authorize('create', Project::class);

        return view('projects.create', $this->formOptions());
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = $this->projectService->create($request->validated());

        return redirect()->route('projects.show', $project)->with('success', 'Project created.');
    }

    public function show(Project $project): View
    {
        $this->authorize('view', $project);

        return view('projects.show', [
            'project' => $project->load(['customer', 'assignee', 'creator']),
        ]);
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);

        return view('projects.edit', ['project' => $project] + $this->formOptions());
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $this->projectService->update($project, $request->validated());

        return redirect()->route('projects.show', $project)->with('success', 'Project updated.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $this->projectService->delete($project);

        return redirect()->route('projects.index')->with('success', 'Project deleted.');
    }

    /**
     * @return array{customers: \Illuminate\Support\Collection, assignees: \Illuminate\Support\Collection}
     */
    protected function formOptions(): array
    {
        return [
            'customers' => Customer::orderBy('name')->pluck('name', 'id'),
            'assignees' => User::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
        ];
    }
}
