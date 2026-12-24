<?php

namespace App\Http\Controllers;

use App\Models\Milestone;
use App\Models\ProjectMilestone;
use App\Models\ProjectProgress;
use App\Models\Projects;
use App\Services\ProjectNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProjectMilestoneController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create($projectId)
    {
        $project = Projects::with('milestones')->findOrFail($projectId);
        $milestones = Milestone::orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $assignmentIdField = 'project_milestone_id';
        $milestoneStoreUrl = route('projects.milestones.store', $project->id);
        $projectKind = 'Project';

        return view('milestones.create', compact(
            'project',
            'milestones',
            'assignmentIdField',
            'milestoneStoreUrl',
            'projectKind'
        ));
    }

    public function storeCatalog(Request $request): JsonResponse
    {
        $request->merge([
            'milestone_name' => trim((string) $request->input('milestone_name', '')),
        ]);
        $validated = $request->validate([
            'milestone_name' => ['required', 'string', 'max:255', Rule::unique('milestones', 'name')],
        ]);

        $milestone = Milestone::create([
            'name' => $validated['milestone_name'],
            'sort_order' => ((int) Milestone::max('sort_order')) + 1,
        ]);

        return response()->json([
            'id' => $milestone->id,
            'name' => $milestone->name,
        ], 201);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, ProjectNotificationService $notifications, $projectId)
    {
        $project = Projects::findOrFail($projectId);
        $validated = $request->validate([
            'milestones' => ['required', 'array', 'min:1'],
            'milestones.*' => ['required', 'array:project_milestone_id,milestone_id,percentage'],
            'milestones.*.project_milestone_id' => [
                'nullable',
                'integer',
                Rule::exists('project_milestones', 'id')->where('project_id', $project->id),
            ],
            'milestones.*.milestone_id' => ['required', 'integer', 'distinct', 'exists:milestones,id'],
            'milestones.*.percentage' => ['required', 'numeric', 'gt:0', 'lte:100'],
        ]);

        $totalPercentageCents = collect($validated['milestones'])
            ->sum(fn (array $milestone) => (int) round((float) $milestone['percentage'] * 100));
        if ($totalPercentageCents !== 10000) {
            $totalPercentage = number_format($totalPercentageCents / 100, 2);

            return back()->withInput()->withErrors([
                'milestones' => 'Total milestone percentage must be 100%. Current total: '.$totalPercentage.'%.',
            ]);
        }

        $existingMilestones = $project->milestones()->get()->keyBy('id');
        $catalogMilestones = Milestone::whereIn(
            'id',
            collect($validated['milestones'])->pluck('milestone_id')
        )->get()->keyBy('id');

        DB::transaction(function () use ($validated, $project, $existingMilestones, $catalogMilestones, $notifications) {
            $keptMilestoneIds = [];

            foreach ($validated['milestones'] as $row) {
                $catalogMilestone = $catalogMilestones->get((int) $row['milestone_id']);
                $projectMilestoneId = $row['project_milestone_id'] ?? null;
                $projectMilestone = $projectMilestoneId
                    ? $existingMilestones->get((int) $projectMilestoneId)
                    : null;

                $milestoneData = [
                    'milestone_id' => $catalogMilestone->id,
                    'milestone_name' => $catalogMilestone->name,
                    'percentage' => $row['percentage'],
                ];

                if ($projectMilestone) {
                    if ((int) $projectMilestone->milestone_id !== $catalogMilestone->id) {
                        $milestoneData['status'] = 'pending';
                        $milestoneData['completed_date'] = null;
                    }
                    $projectMilestone->update($milestoneData);
                } else {
                    $projectMilestone = $project->milestones()->create($milestoneData + [
                        'created_by' => auth()->id(),
                    ]);
                }

                $keptMilestoneIds[] = $projectMilestone->id;
            }

            $removedMilestoneIds = $existingMilestones->keys()->diff($keptMilestoneIds);
            if ($removedMilestoneIds->isNotEmpty()) {
                $project->milestones()->whereIn('id', $removedMilestoneIds)->delete();
            }

            $previousProgress = (int) $project->progress;
            $progress = min(
                (int) round((float) $project->milestones()->where('status', 'completed')->sum('percentage')),
                100
            );
            $project->update(['progress' => $progress]);

            if ($previousProgress !== $progress) {
                ProjectProgress::create([
                    'project_id' => $project->id,
                    'progress_date' => now()->toDateString(),
                    'progress_percentage' => $progress,
                    'remarks' => 'Progress recalculated after milestone setup.',
                    'created_by' => auth()->id(),
                ]);
                $notifications->progressUpdated($project, (int) auth()->id());
            }
        });

        return redirect()
            ->route('projects.milestones.create', $project->id)
            ->with('success', 'Project milestones updated successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(ProjectMilestone $projectMilestone)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($projectId, $milestoneId)
    {
        $project = Projects::findOrFail($projectId);
        $milestone = ProjectMilestone::where('project_id', $project->id)->findOrFail($milestoneId);
        return view('project-milestones.edit', compact('project','milestone'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        Request $request,
        ProjectNotificationService $notifications,
        $projectId,
        $milestoneId
    )
    {
        $project = Projects::findOrFail($projectId);
        $milestone = ProjectMilestone::where('project_id', $project->id)->findOrFail($milestoneId);

        if ($request->has('status') && ! $request->has('milestone_id')) {
            $validated = $request->validate([
                'status' => ['required', 'in:pending,completed'],
            ]);

            DB::transaction(function () use ($validated, $milestone, $project, $notifications) {
                $previousProgress = (int) $project->progress;
                $milestone->update([
                    'status' => $validated['status'],
                    'completed_date' => $validated['status'] === 'completed' ? now() : null,
                ]);

                $progress = $this->recalculateProgress($project);

                if ($previousProgress !== (int) $progress) {
                    ProjectProgress::create([
                        'project_id' => $project->id,
                        'progress_date' => now()->toDateString(),
                        'progress_percentage' => $progress,
                        'remarks' => $validated['status'] === 'completed'
                            ? 'Milestone completed: ' . $milestone->milestone_name
                            : 'Milestone reopened: ' . $milestone->milestone_name,
                        'created_by' => auth()->id(),
                    ]);
                    $notifications->progressUpdated($project, (int) auth()->id());
                }
            });

            return redirect()
                ->route('projects.index')
                ->with('success', 'Milestone marked as ' . $validated['status'] . '.');
        }

        $validated = $request->validate([
            'milestone_id' => ['required', 'integer', 'exists:milestones,id'],
            'percentage' => ['required', 'numeric', 'gt:0', 'lte:100'],
        ]);
        $catalogMilestone = Milestone::findOrFail($validated['milestone_id']);

        $otherPercentage = $project->milestones()
            ->where('id', '!=', $milestone->id)
            ->sum('percentage');

        $newTotal = $otherPercentage + $validated['percentage'];

        if (round($newTotal, 2) != 100) {
            return back()
                ->withInput()
                ->withErrors([
                    'percentage' => 'Total milestone percentage must be 100%. Current total: ' . $newTotal . '%',
                ]);
        }

        DB::transaction(function () use ($validated, $milestone, $project, $catalogMilestone, $notifications) {
            $previousProgress = (int) $project->progress;
            $milestone->update([
                'milestone_id' => $catalogMilestone->id,
                'milestone_name' => $catalogMilestone->name,
                'percentage' => $validated['percentage'],
            ]);
            $progress = $this->recalculateProgress($project);

            if ($previousProgress !== $progress) {
                ProjectProgress::create([
                    'project_id' => $project->id,
                    'progress_date' => now()->toDateString(),
                    'progress_percentage' => $progress,
                    'remarks' => 'Progress recalculated after milestone update: ' . $milestone->milestone_name,
                    'created_by' => auth()->id(),
                ]);
                $notifications->progressUpdated($project, (int) auth()->id());
            }
        });

        return redirect()
            ->route('projects.show', $project->id)
            ->with('success', 'Milestone updated successfully.');
    }

    private function recalculateProgress($project)
    {
        $progress = min(
            $project->milestones()->where('status', 'completed')->sum('percentage'),
            100
        );

        $project->update(['progress' => $progress]);

        return $progress;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(
        ProjectNotificationService $notifications,
        $projectId,
        $milestoneId
    )
    {
        $project = Projects::findOrFail($projectId);
        $milestone = ProjectMilestone::where('project_id', $project->id)
            ->findOrFail($milestoneId);

        DB::transaction(function () use ($project, $milestone, $notifications) {
            $previousProgress = (int) $project->progress;
            $milestone->delete();
            $progress = $this->recalculateProgress($project);

            if ($previousProgress !== (int) $progress) {
                ProjectProgress::create([
                    'project_id' => $project->id,
                    'progress_date' => now()->toDateString(),
                    'progress_percentage' => $progress,
                    'remarks' => 'Progress recalculated after milestone deletion: '.$milestone->milestone_name,
                    'created_by' => auth()->id(),
                ]);
                $notifications->progressUpdated($project, (int) auth()->id());
            }
        });

        return redirect()
            ->route('projects.show', $project->id)
            ->with('success', 'Milestone deleted successfully.');
    }
}
