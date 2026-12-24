<?php

namespace App\Http\Controllers;

use App\Models\Milestone;
use App\Models\SiteMilestone;
use App\Models\SiteProgress;
use App\Models\Sites;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SiteMilestoneController extends Controller
{
    public function create(Sites $site)
    {
        $project = $site->load('milestones');
        $milestones = Milestone::orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $assignmentIdField = 'site_milestone_id';
        $milestoneStoreUrl = route('sites.milestones.store', $site->id);
        $projectKind = 'Share-Based Project';

        return view('milestones.create', compact(
            'project',
            'milestones',
            'assignmentIdField',
            'milestoneStoreUrl',
            'projectKind'
        ));
    }

    public function store(Request $request, Sites $site)
    {
        $validated = $request->validate([
            'milestones' => ['required', 'array', 'min:1'],
            'milestones.*' => ['required', 'array:site_milestone_id,milestone_id,percentage'],
            'milestones.*.site_milestone_id' => [
                'nullable',
                'integer',
                Rule::exists('site_milestones', 'id')->where('site_id', $site->id),
            ],
            'milestones.*.milestone_id' => ['required', 'integer', 'distinct', 'exists:milestones,id'],
            'milestones.*.percentage' => ['required', 'numeric', 'gt:0', 'lte:100'],
        ]);

        $totalPercentageCents = collect($validated['milestones'])
            ->sum(fn (array $milestone) => (int) round((float) $milestone['percentage'] * 100));
        if ($totalPercentageCents !== 10000) {
            return back()->withInput()->withErrors([
                'milestones' => 'Total milestone percentage must be 100%. Current total: '
                    .number_format($totalPercentageCents / 100, 2).'%.',
            ]);
        }

        $existingMilestones = $site->milestones()->get()->keyBy('id');
        $catalogMilestones = Milestone::whereIn(
            'id',
            collect($validated['milestones'])->pluck('milestone_id')
        )->get()->keyBy('id');

        DB::transaction(function () use ($validated, $site, $existingMilestones, $catalogMilestones) {
            $keptMilestoneIds = [];

            foreach ($validated['milestones'] as $row) {
                $catalogMilestone = $catalogMilestones->get((int) $row['milestone_id']);
                $siteMilestoneId = $row['site_milestone_id'] ?? null;
                $siteMilestone = $siteMilestoneId
                    ? $existingMilestones->get((int) $siteMilestoneId)
                    : null;
                $milestoneData = [
                    'milestone_id' => $catalogMilestone->id,
                    'milestone_name' => $catalogMilestone->name,
                    'percentage' => $row['percentage'],
                ];

                if ($siteMilestone) {
                    if ((int) $siteMilestone->milestone_id !== $catalogMilestone->id) {
                        $milestoneData['status'] = 'pending';
                        $milestoneData['completed_date'] = null;
                    }
                    $siteMilestone->update($milestoneData);
                } else {
                    $siteMilestone = $site->milestones()->create($milestoneData + [
                        'created_by' => auth()->id(),
                    ]);
                }

                $keptMilestoneIds[] = $siteMilestone->id;
            }

            $removedMilestoneIds = $existingMilestones->keys()->diff($keptMilestoneIds);
            if ($removedMilestoneIds->isNotEmpty()) {
                $site->milestones()->whereIn('id', $removedMilestoneIds)->delete();
            }

            $previousProgress = (int) $site->progress;
            $progress = $this->recalculateProgress($site);
            if ($previousProgress !== $progress) {
                SiteProgress::create([
                    'site_id' => $site->id,
                    'progress_date' => now()->toDateString(),
                    'progress_percentage' => $progress,
                    'remarks' => 'Progress recalculated after milestone setup.',
                    'created_by' => auth()->id(),
                ]);
            }
        });

        return redirect()
            ->route('sites.milestones.create', $site->id)
            ->with('success', 'Share-based project milestones updated successfully.');
    }

    public function update(Request $request, Sites $site, int $siteMilestone)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,completed'],
        ]);
        $milestone = $site->milestones()->findOrFail($siteMilestone);

        DB::transaction(function () use ($validated, $milestone, $site) {
            $previousProgress = (int) $site->progress;
            $milestone->update([
                'status' => $validated['status'],
                'completed_date' => $validated['status'] === 'completed' ? now()->toDateString() : null,
            ]);
            $progress = $this->recalculateProgress($site);

            if ($previousProgress !== $progress) {
                SiteProgress::create([
                    'site_id' => $site->id,
                    'progress_date' => now()->toDateString(),
                    'progress_percentage' => $progress,
                    'remarks' => $validated['status'] === 'completed'
                        ? 'Milestone completed: '.$milestone->milestone_name
                        : 'Milestone reopened: '.$milestone->milestone_name,
                    'created_by' => auth()->id(),
                ]);
            }
        });

        return redirect()
            ->route('projects.index')
            ->with('success', 'Milestone marked as '.$validated['status'].'.');
    }

    private function recalculateProgress(Sites $site): int
    {
        $progress = min(
            (int) round((float) $site->milestones()->where('status', 'completed')->sum('percentage')),
            100
        );
        $site->update(['progress' => $progress]);

        return $progress;
    }
}
