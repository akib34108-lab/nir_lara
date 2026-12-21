<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\EquipmentMaintenanceRecord;
use App\Models\Projects;
use App\Models\Sites;
use App\Services\EquipmentAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EquipmentAssignmentController extends Controller
{
    public function index(Request $request, EquipmentAccess $access): View
    {
        $query = EquipmentAssignment::with(['equipment.category', 'project', 'site', 'responsibleEmployee']);
        $access->scopeToTargets($query, $request->user());
        $assignments = $query
            ->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->input('status')))
            ->when($request->filled('equipment_id'), fn ($builder) => $builder->where('equipment_id', $request->integer('equipment_id')))
            ->latest('assigned_on')
            ->paginate(15)
            ->withQueryString();

        return view('equipment-assignments.index', compact('assignments'));
    }

    public function create(Request $request, EquipmentAccess $access): View
    {
        $equipment = Equipment::with('category')
            ->where('operational_status', 'available')
            ->whereDoesntHave('activeAssignment')
            ->whereDoesntHave('currentMaintenance')
            ->orderBy('name')
            ->get();

        return view('equipment-assignments.create', [
            'equipment' => $equipment,
            'projects' => $access->projects($request->user()),
            'sites' => $access->sites($request->user()),
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request, EquipmentAccess $access): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $this->validateTarget($validated, $request, $access);

        DB::transaction(function () use ($validated, $request) {
            $equipment = Equipment::whereKey($validated['equipment_id'])->lockForUpdate()->firstOrFail();
            if (!$equipment->canBeAssigned()) {
                throw ValidationException::withMessages([
                    'equipment_id' => 'This equipment is unavailable, already assigned, or under maintenance.',
                ]);
            }

            EquipmentAssignment::create(array_merge($validated, [
                'status' => 'active',
                'assigned_by' => $request->user()->id,
            ]));
        });

        return redirect()->route('equipment-assignments.index')->with('success', 'Equipment assigned.');
    }

    public function show(EquipmentAssignment $equipmentAssignment, Request $request, EquipmentAccess $access): View
    {
        $this->authorizeTarget($equipmentAssignment, $request, $access);
        $equipmentAssignment->load(['equipment.category', 'project', 'site', 'responsibleEmployee', 'assignedBy', 'returnedBy']);

        return view('equipment-assignments.show', compact('equipmentAssignment'));
    }

    public function edit(EquipmentAssignment $equipmentAssignment, Request $request, EquipmentAccess $access): View|RedirectResponse
    {
        $this->authorizeTarget($equipmentAssignment, $request, $access);
        if ($equipmentAssignment->status !== 'active') {
            return redirect()->route('equipment-assignments.show', $equipmentAssignment)
                ->with('error', 'Only active assignments can be edited.');
        }

        return view('equipment-assignments.edit', [
            'assignment' => $equipmentAssignment->load('equipment'),
            'projects' => $access->projects($request->user()),
            'sites' => $access->sites($request->user()),
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function update(Request $request, EquipmentAssignment $equipmentAssignment, EquipmentAccess $access): RedirectResponse
    {
        $this->authorizeTarget($equipmentAssignment, $request, $access);
        if ($equipmentAssignment->status !== 'active') {
            return back()->with('error', 'Only active assignments can be edited.');
        }

        $validated = $request->validate($this->rules(false));
        $this->validateTarget($validated, $request, $access);
        $equipmentAssignment->update($validated);

        return redirect()->route('equipment-assignments.show', $equipmentAssignment)->with('success', 'Equipment assignment updated.');
    }

    public function returnEquipment(Request $request, EquipmentAssignment $equipmentAssignment, EquipmentAccess $access): RedirectResponse
    {
        $this->authorizeTarget($equipmentAssignment, $request, $access);
        $validated = $request->validate([
            'actual_return_on' => ['required', 'date', 'after_or_equal:'.$equipmentAssignment->assigned_on->toDateString()],
        ]);

        DB::transaction(function () use ($request, $equipmentAssignment, $validated) {
            $assignment = EquipmentAssignment::whereKey($equipmentAssignment->id)->lockForUpdate()->firstOrFail();
            if ($assignment->status !== 'active') {
                throw ValidationException::withMessages(['actual_return_on' => 'Only active assignments can be returned.']);
            }

            $assignment->update([
                'actual_return_on' => $validated['actual_return_on'],
                'status' => 'returned',
                'returned_by' => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Equipment return recorded.');
    }

    public function destroy(Request $request, EquipmentAssignment $equipmentAssignment, EquipmentAccess $access): RedirectResponse
    {
        $this->authorizeTarget($equipmentAssignment, $request, $access);
        if ($equipmentAssignment->status !== 'active') {
            return back()->with('error', 'Only an active assignment can be cancelled.');
        }

        $equipmentAssignment->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $request->user()->id,
        ]);

        return redirect()->route('equipment-assignments.index')->with('success', 'Assignment cancelled and retained in history.');
    }

    private function rules(bool $includeEquipment = true): array
    {
        return array_merge($includeEquipment ? [
            'equipment_id' => ['required', 'exists:equipment,id'],
        ] : [], [
            'project_id' => ['nullable', 'required_without:site_id', 'exists:projects,id'],
            'site_id' => ['nullable', 'required_without:project_id', 'exists:sites,id'],
            'responsible_employee_id' => ['nullable', 'exists:employees,id'],
            'assigned_on' => ['required', 'date'],
            'expected_return_on' => ['nullable', 'date', 'after_or_equal:assigned_on'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function validateTarget(array $validated, Request $request, EquipmentAccess $access): void
    {
        if (!empty($validated['project_id']) && !empty($validated['site_id'])) {
            throw ValidationException::withMessages(['project_id' => 'Choose one project or site, not both.']);
        }

        $projectId = isset($validated['project_id']) ? (int) $validated['project_id'] : null;
        $siteId = isset($validated['site_id']) ? (int) $validated['site_id'] : null;
        if (!$access->canAccessTarget($request->user(), $projectId, $siteId)) {
            throw ValidationException::withMessages(['project_id' => 'You cannot assign equipment to this project or site.']);
        }
        if ($projectId !== null && !Projects::whereKey($projectId)->exists()) {
            throw ValidationException::withMessages(['project_id' => 'Choose an active project.']);
        }
        if ($siteId !== null && !Sites::whereKey($siteId)->exists()) {
            throw ValidationException::withMessages(['site_id' => 'Choose an active site.']);
        }
    }

    private function authorizeTarget(EquipmentAssignment $assignment, Request $request, EquipmentAccess $access): void
    {
        abort_unless($access->canAccessTarget($request->user(), $assignment->project_id, $assignment->site_id), 403);
    }
}
