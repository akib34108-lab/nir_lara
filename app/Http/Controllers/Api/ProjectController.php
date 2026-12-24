<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Projects;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\PublicProjectResource;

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
            'client_count' => \App\Models\Client::count(),
        ]);
    }

    public function index()
    {
        $projects = Projects::latest()->paginate(6);

        return ProjectResource::collection($projects)->additional([
            'project_count' => Projects::where('status', 5)->count(),
            'client_count' => \App\Models\Client::count()
        ]);
    }
}
