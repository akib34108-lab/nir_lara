<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PublicProjectDetailsResource extends PublicProjectResource
{
    public function toArray(Request $request): array
    {
        $project = $this->resource;

        $sites = $project->employeeAssignments->pluck('site')
            ->concat($project->workerAssignments->pluck('site'))
            ->concat($project->equipmentAssignments->pluck('site'))
            ->filter()
            ->unique('id')
            ->values()
            ->map(fn ($site): array => [
                'name' => $site->project_name,
                'code' => $site->project_code,
                'address' => $site->address,
                'area' => $site->area,
                'city' => $site->city,
                'district' => $site->district,
                'country' => $site->country,
                'status' => $this->siteStatus($site->project_status),
            ]);

        return array_merge(parent::toArray($request), [
            'project_code' => $project->project_code,
            'description' => $project->description,
            'project_manager_name' => $project->projectManager?->name,
            'client_name' => $project->client?->company_name,
            'status' => $this->projectStatus($project->status),
            'progress' => $project->progress === null ? null : (int) $project->progress,
            'start_date' => $this->formatDate($project->start_date),
            'expected_end_date' => $this->formatDate($project->expected_end_date),
            'actual_end_date' => $this->formatDate($project->actual_end_date),
            'image_url' => null,
            'milestones' => $project->milestones->map(fn ($milestone): array => [
                'name' => $milestone->milestone_name,
                'start_date' => null,
                'due_date' => null,
                'completed_date' => $this->formatDate($milestone->completed_date),
                'status' => $milestone->status
                    ? str_replace('_', ' ', ucfirst($milestone->status))
                    : null,
                'progress' => (float) $milestone->percentage,
            ])->values(),
            'sites' => $sites,
        ]);
    }

    private function projectStatus($status): string
    {
        $statuses = [
            '1' => 'Planning',
            '2' => 'Pending In Progress',
            '3' => 'Active',
            '4' => 'On Hold',
            '5' => 'Completed',
            '6' => 'Cancelled',
            'planning' => 'Planning',
            'pending_in_progress' => 'Pending In Progress',
            'in_progress' => 'In Progress',
            'active' => 'Active',
            'on_hold' => 'On Hold',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
        $key = strtolower(str_replace([' ', '-'], '_', (string) $status));

        return $statuses[$key] ?? 'Unknown';
    }

    private function siteStatus($status): string
    {
        return [
            1 => 'Planning',
            2 => 'Active',
            3 => 'On Hold',
            4 => 'Completed',
            5 => 'Cancelled',
        ][$status] ?? 'Unknown';
    }

    private function formatDate($date): ?string
    {
        return $date ? Carbon::parse($date)->toDateString() : null;
    }
}
