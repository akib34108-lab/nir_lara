<?php
namespace App\Http\Controllers;

use App\Models\Projects;
use App\Models\ProjectProgress;
use App\Services\ProjectNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectProgressController extends Controller
{
    public function store(Request $request, Projects $project, ProjectNotificationService $notifications)
    {
        $validated = $request->validate([
            'progress_date' => 'required|date',
            'progress_percentage' => 'required|integer|min:0|max:100',
            'remarks' => 'nullable|string',
        ]);
        $actorId = (int) $request->user()->id;
        DB::transaction(function () use ($validated, $project, $notifications, $actorId) {
            $progressChanged = (int) $project->progress !== (int) $validated['progress_percentage'];

            ProjectProgress::create([
                'project_id' => $project->id,
                'progress_date' => $validated['progress_date'],
                'progress_percentage' => $validated['progress_percentage'],
                'remarks' => $validated['remarks'] ?? null,
                'created_by' => $actorId,
            ]);
            $project->update([
                'progress' => $validated['progress_percentage'],
            ]);

            if ($progressChanged) {
                $notifications->progressUpdated($project, $actorId);
            }
        });
        return redirect()
            ->back()
            ->with('success', 'Project progress updated successfully.');
    }
}