<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TeamMemberResource;
use App\Models\User;

class TeamMemberController extends Controller
{
    public function index()
    {
        $teamMembers = User::query()
            ->select(['id', 'name', 'email'])
            ->latest()
            ->paginate(25);

        return TeamMemberResource::collection($teamMembers);
    }
}
