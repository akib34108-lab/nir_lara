<?php

namespace App\Services;

use App\Models\Projects;
use App\Models\Sites;
use Illuminate\Support\Str;

class NiraKnowledgeService
{
    public function contextFor(string $message): string
    {
        if (! preg_match('/\b(project|projects|site|sites|building|construction)\b|প্রকল্প|সাইট/iu', $message)) {
            return '';
        }

        $projects = Projects::query()
            ->select([
                'project_code',
                'project_name',
                'description',
                'site_address',
                'city',
                'start_date',
                'expected_end_date',
                'status',
                'progress',
            ])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $sites = Sites::query()
            ->select([
                'project_code',
                'project_name',
                'description',
                'address',
                'area',
                'city',
                'district',
                'division',
                'country',
                'planned_start_date',
                'planned_completion_date',
                'project_status',
                'progress',
            ])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $lines = [];
        foreach ($projects as $project) {
            $lines[] = sprintf(
                'Project: %s (%s); status: %s; progress: %s%%; location: %s%s; schedule: %s to %s; description: %s',
                $project->project_name,
                $project->project_code,
                $project->status,
                $project->progress,
                $project->site_address,
                $project->city ? ', '.$project->city : '',
                $project->start_date,
                $project->expected_end_date,
                Str::limit((string) $project->description, 400, '')
            );
        }

        $siteStatuses = [
            1 => 'Planning',
            2 => 'Active',
            3 => 'On Hold',
            4 => 'Completed',
            5 => 'Cancelled',
        ];
        foreach ($sites as $site) {
            $location = array_filter([
                $site->address,
                $site->area,
                $site->city,
                $site->district,
                $site->division,
                $site->country,
            ]);

            $lines[] = sprintf(
                'Site: %s (%s); status: %s; progress: %s%%; location: %s; schedule: %s to %s; description: %s',
                $site->project_name,
                $site->project_code,
                $siteStatuses[$site->project_status] ?? 'Unknown',
                $site->progress,
                implode(', ', $location),
                $site->planned_start_date ?? 'not specified',
                $site->planned_completion_date ?? 'not specified',
                Str::limit((string) $site->description, 400, '')
            );
        }

        return $lines === []
            ? 'No public project or site records are currently available.'
            : implode("\n", $lines);
    }
}
