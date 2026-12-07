<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Modules\Project\Enums\ProjectPriority;
use App\Modules\Project\Enums\ProjectStatus;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Repositories\ProjectRepository;
use App\Modules\Project\Services\ProjectService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ProjectsTable extends Component
{
    use AuthorizesRequests, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $priority = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'priority'], true)) {
            $this->resetPage();
        }
    }

    public function delete(int $projectId, ProjectService $service): void
    {
        $project = Project::query()->findOrFail($projectId);

        $this->authorize('delete', $project);

        $service->delete($project);

        session()->flash('success', 'Project deleted.');
        $this->redirectRoute('projects.index', navigate: false);
    }

    /** Runs on every request, including actions: retired CRM pages answer 404 (D1). */
    public function boot(): void
    {
        abort_unless(config('crm.web_enabled'), 404);
    }

    public function render(ProjectRepository $projects)
    {
        return view('livewire.projects-table', [
            'projects' => $projects->search(
                term: $this->search ?: null,
                status: $this->status ?: null,
                priority: $this->priority ?: null,
            ),
            'statuses' => ProjectStatus::options(),
            'priorities' => ProjectPriority::options(),
        ]);
    }
}
