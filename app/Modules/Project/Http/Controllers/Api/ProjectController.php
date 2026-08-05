<?php

declare(strict_types=1);

namespace App\Modules\Project\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Models\Customer;
use App\Modules\Project\Http\Requests\StoreProjectRequest;
use App\Modules\Project\Http\Requests\UpdateProjectRequest;
use App\Modules\Project\Http\Resources\ProjectResource;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Repositories\ProjectRepository;
use App\Modules\Project\Services\ProjectService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    use ApiResponses, AuthorizesRequests;

    public function __construct(
        protected ProjectService $projectService,
        protected ProjectRepository $projects,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Project::class);

        // Mobile filters by customer UUID; resolve it to the internal id.
        $customerId = null;
        if ($request->filled('customer')) {
            $customerId = Customer::query()
                ->where('uuid', $request->string('customer'))
                ->value('id') ?? 0;
        }

        $paginator = $this->projects->search(
            term: $request->string('search')->toString() ?: null,
            status: $request->string('status')->toString() ?: null,
            priority: $request->string('priority')->toString() ?: null,
            customerId: $customerId,
            assignedTo: $request->boolean('mine') ? $request->user()->id : null,
            perPage: min($request->integer('per_page', 15), 100),
        );

        return $this->paginated(ProjectResource::collection($paginator));
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = $this->projectService->create($request->validated());

        return $this->created(new ProjectResource($project->load(['customer', 'assignee'])));
    }

    public function show(Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        return $this->success(new ProjectResource($project->load(['customer', 'assignee'])));
    }

    public function update(UpdateProjectRequest $request, Project $project): JsonResponse
    {
        $project = $this->projectService->update($project, $request->validated());

        return $this->success(new ProjectResource($project->load(['customer', 'assignee'])), 'Project updated.');
    }

    public function destroy(Project $project): JsonResponse
    {
        $this->authorize('delete', $project);

        $this->projectService->delete($project);

        return $this->noContent('Project deleted.');
    }
}
