<?php

namespace App\Services;

use App\Models\Projects;
use App\Notifications\SystemNotification;

class ProjectNotificationService
{
    public function projectCreated(Projects $project, ?int $actorId): void
    {
        $this->notifyManager(
            $project,
            $actorId,
            'New project created',
            'Project "'.$project->project_name.'" was created and assigned to you.'
        );
    }

    public function managerAssigned(Projects $project, ?int $actorId): void
    {
        $this->notifyManager(
            $project,
            $actorId,
            'Project assigned to you',
            'You have been assigned to project "'.$project->project_name.'".'
        );
    }

    public function progressUpdated(Projects $project, ?int $actorId): void
    {
        $this->notifyManager(
            $project,
            $actorId,
            'Project progress updated',
            'Progress for "'.$project->project_name.'" is now '.$project->progress.'%.'
        );
    }

    private function notifyManager(
        Projects $project,
        ?int $actorId,
        string $title,
        string $message
    ): void {
        $manager = $project->projectManager()->first();

        if (! $manager || (int) $manager->getKey() === $actorId) {
            return;
        }

        $manager->notify(new SystemNotification(
            $title,
            $message,
            route('projects.show', $project, false)
        ));
    }
}
