<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Projects;
use App\Http\Resources\ProjectResource;

class ProjectController extends Controller
{
    public function index()
    {
        $projects = Projects::latest()->paginate(6);

        return ProjectResource::collection($projects)->additional([
            'project_count' => Projects::where('status', 5)->count(),
            'client_count' => \App\Models\Client::count()
        ]);
    }
}
