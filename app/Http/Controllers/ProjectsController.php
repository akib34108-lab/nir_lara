<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ActivityLog;
use App\Models\EmployeeAssignment;
use App\Models\EquipmentAssignment;
use App\Models\ProjectMilestone;
use App\Models\ProjectProgress;
use App\Models\Projects;
use App\Models\Sites;
use App\Models\User;
use App\Models\WorkerAssignment;
use App\Services\ProjectNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $projects = Projects::with('milestones')->latest()->paginate(10);
        $propertyProjects = Sites::withCount('buildings')
            ->with('milestones')
            ->latest()
            ->paginate(10, ['*'], 'property_page');

        return view('projects.index', compact('projects', 'propertyProjects'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $nextId = (Projects::withTrashed()->max('id') ?? 0) + 1;
        $nextProjectCode = 'PR-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);
        $clients = Client::latest()->get();
        $projectManagers = User::role('Project Manager')->get();
        return view('projects.create', compact('nextProjectCode', 'clients', 'projectManagers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, ProjectNotificationService $notifications)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'project_manager_id' => 'required|exists:users,id',
            'project_code' => 'required|string|max:255|unique:projects,project_code',
            'project_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'site_address' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'start_date' => 'required|date',
            'expected_end_date' => 'required|date|after_or_equal:start_date',
            'actual_end_date' => 'nullable|date|after_or_equal:start_date',
            'estimated_budget' => 'required|numeric|min:0',
            'status' => 'required|integer|in:1,2,3,4,5,6',
            'progress' => 'required|integer|min:0|max:100',

        ]);

        $project = DB::transaction(function () use ($validated, $request, $notifications) {
            $project = Projects::create($validated);
            $notifications->projectCreated($project, (int) $request->user()->id);

            return $project;
        });

        return redirect()->route('projects.index')
            ->with('success', 'Project created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Projects $project)
    {
        $project->load([
            'client',
            'projectManager',
            'milestones' => fn ($query) => $query->with('milestone')->orderBy('id'),
            'progressHistory' => fn ($query) => $query
                ->with('creator')
                ->latest('progress_date')
                ->latest('id'),
            'employeeAssignments' => fn ($query) => $query
                ->with(['employee.designation', 'site'])
                ->latest('starts_on'),
            'workerAssignments' => fn ($query) => $query
                ->with(['worker', 'site'])
                ->latest('starts_on'),
            'equipmentAssignments' => fn ($query) => $query->with('site'),
        ]);

        $sites = $project->employeeAssignments->pluck('site')
            ->concat($project->workerAssignments->pluck('site'))
            ->concat($project->equipmentAssignments->pluck('site'))
            ->filter()
            ->unique('id')
            ->values();

        $activitySubjects = [
            Projects::class => [$project->getKey()],
            ProjectMilestone::class => $project->milestones->modelKeys(),
            ProjectProgress::class => $project->progressHistory->modelKeys(),
            EmployeeAssignment::class => $project->employeeAssignments->modelKeys(),
            WorkerAssignment::class => $project->workerAssignments->modelKeys(),
            EquipmentAssignment::class => $project->equipmentAssignments->modelKeys(),
        ];

        $recentActivities = ActivityLog::query()
            ->with('causer')
            ->where(function ($query) use ($activitySubjects) {
                foreach ($activitySubjects as $subjectType => $subjectIds) {
                    if ($subjectIds === []) {
                        continue;
                    }

                    $query->orWhere(function ($subjectQuery) use ($subjectType, $subjectIds) {
                        $subjectQuery->where('subject_type', $subjectType)
                            ->whereIn('subject_id', array_map('strval', $subjectIds));
                    });
                }
            })
            ->latest('created_at')
            ->latest('id')
            ->limit(10)
            ->get();

        return view('projects.show', compact('project', 'sites', 'recentActivities'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Projects $project)
    {
        $clients = Client::latest()->get();
        $projectManagers = User::role('Project Manager')->get();
        return view('projects.edit', compact('project', 'clients', 'projectManagers'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Projects $project, ProjectNotificationService $notifications)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'project_manager_id' => 'required|exists:users,id',
            'project_code' => 'required|string|max:255|unique:projects,project_code,' . $project->id,
            'project_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'site_address' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'start_date' => 'required|date',
            'expected_end_date' => 'required|date|after_or_equal:start_date',
            'actual_end_date' => 'nullable|date|after_or_equal:start_date',
            'estimated_budget' => 'required|numeric|min:0',
            'status' => 'required|integer|in:1,2,3,4,5,6',
            'progress' => 'required|integer|min:0|max:100',
        ]);

        $actorId = (int) $request->user()->id;
        $previousManagerId = (int) $project->project_manager_id;
        $previousProgress = (int) $project->progress;

        DB::transaction(function () use (
            $validated,
            $project,
            $notifications,
            $actorId,
            $previousManagerId,
            $previousProgress
        ) {
            $project->update($validated);

            if ($previousManagerId !== (int) $validated['project_manager_id']) {
                $notifications->managerAssigned($project, $actorId);
            }

            if ($previousProgress !== (int) $validated['progress']) {
                ProjectProgress::create([
                    'project_id' => $project->id,
                    'progress_date' => now()->toDateString(),
                    'progress_percentage' => $validated['progress'],
                    'remarks' => 'Progress updated from project details.',
                    'created_by' => $actorId,
                ]);
                $notifications->progressUpdated($project, $actorId);
            }
        });

        return redirect()->route('projects.index')
                         ->with('success', 'Project updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Projects $project)
    {
        $project->delete();
        return redirect()->route('projects.index')->with('success', 'Project deleted successfully.');
    }

    public function destroyPropertyProject(Sites $site)
    {
        $site->delete();

        return redirect()->route('projects.index')
            ->with('success', 'Property project deleted successfully.');
    }
}
