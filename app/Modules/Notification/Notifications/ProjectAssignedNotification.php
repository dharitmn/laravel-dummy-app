<?php

declare(strict_types=1);

namespace App\Modules\Notification\Notifications;

use App\Modules\Project\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProjectAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected Project $project)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New project assigned: '.$this->project->name)
            ->line("You have been assigned to the project \"{$this->project->name}\".")
            ->action('View project', route('projects.show', $this->project))
            ->line('Due date: '.($this->project->due_date?->toFormattedDateString() ?? 'not set'));
    }

    /**
     * Payload stored in the notifications table and returned by the API.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'project_assigned',
            'title' => 'New project assigned',
            'message' => "You have been assigned to \"{$this->project->name}\".",
            'project_uuid' => $this->project->uuid,
            'project_name' => $this->project->name,
        ];
    }
}
