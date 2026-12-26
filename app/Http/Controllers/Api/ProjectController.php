<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\PublicProjectDetailsResource;
use App\Http\Resources\PublicProjectResource;
use App\Models\Client;
use App\Models\Projects;

class ProjectController extends Controller
{
    public function publicIndex()
    {
        $projects = Projects::query()
            ->select(['id', 'project_name', 'site_address', 'city'])
            ->latest()
            ->paginate(6);

        return PublicProjectResource::collection($projects)->additional([
            'project_count' => Projects::where('status', 5)->count(),
            'client_count' => Client::count(),
        ]);
    }

    public function publicShow(Projects $project): PublicProjectDetailsResource
    {
        $siteColumns = [
            'id',
            'project_name',
            'project_code',
            'address',
            'area',
            'city',
            'district',
            'country',
            'project_status',
        ];

        $project->load([
            'client:id,company_name',
            'projectManager:id,name',
            'milestones' => fn ($query) => $query
                ->select(['id', 'project_id', 'milestone_name', 'percentage', 'status', 'completed_date'])
                ->orderBy('id'),
            'employeeAssignments' => fn ($query) => $query
                ->select(['id', 'project_id', 'site_id'])
                ->with(['site' => fn ($siteQuery) => $siteQuery->select($siteColumns)]),
            'workerAssignments' => fn ($query) => $query
                ->select(['id', 'project_id', 'site_id'])
                ->with(['site' => fn ($siteQuery) => $siteQuery->select($siteColumns)]),
            'equipmentAssignments' => fn ($query) => $query
                ->select(['id', 'project_id', 'site_id'])
                ->with(['site' => fn ($siteQuery) => $siteQuery->select($siteColumns)]),
        ]);

        return new PublicProjectDetailsResource($project);
    }

    public function index()
    {
        $projects = Projects::latest()->paginate(6);

        return ProjectResource::collection($projects)->additional([
            'project_count' => Projects::where('status', 5)->count(),
            'client_count' => Client::count(),
        ]);
    }
}
