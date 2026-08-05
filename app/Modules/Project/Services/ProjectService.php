<?php

declare(strict_types=1);

namespace App\Modules\Project\Services;

use App\Models\User;
use App\Modules\Notification\Notifications\ProjectAssignedNotification;
use App\Modules\Project\Models\Project;
use App\Modules\Project\Repositories\ProjectRepository;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    public function __construct(protected ProjectRepository $projects)
    {
    }

    public function create(array $data): Project
    {
        return DB::transaction(function () use ($data) {
            $data['created_by'] = auth()->id();

            /** @var Project $project */
            $project = $this->projects->create($data);

            $this->notifyAssignee($project, null);

            return $project;
        });
    }

    public function update(Project $project, array $data): Project
    {
        $previousAssignee = $project->assigned_to;

        /** @var Project $updated */
        $updated = $this->projects->update($project, $data);

        $this->notifyAssignee($updated, $previousAssignee);

        return $updated;
    }

    public function delete(Project $project): void
    {
        $this->projects->delete($project);
    }

    /**
     * Notify the assignee when a project lands on their plate.
     */
    protected function notifyAssignee(Project $project, ?int $previousAssignee): void
    {
        if ($project->assigned_to === null || $project->assigned_to === $previousAssignee) {
            return;
        }

        User::query()->find($project->assigned_to)
            ?->notify(new ProjectAssignedNotification($project));
    }
}
