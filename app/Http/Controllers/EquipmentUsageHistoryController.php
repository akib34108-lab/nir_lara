<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\EquipmentUsageRecord;
use App\Models\Projects;
use App\Models\Sites;
use App\Services\EquipmentAccess;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EquipmentUsageHistoryController extends Controller
{
    public function index(Request $request, EquipmentAccess $access): View
    {
        $query = EquipmentUsageRecord::with(['equipment.category', 'project', 'site', 'operator']);
        $access->scopeToTargets($query, $request->user());
        $records = $query
            ->when($request->filled('equipment_id'), fn ($builder) => $builder->where('equipment_id', $request->integer('equipment_id')))
            ->when($request->filled('project_id'), fn ($builder) => $builder->where('project_id', $request->integer('project_id')))
            ->when($request->filled('site_id'), fn ($builder) => $builder->where('site_id', $request->integer('site_id')))
            ->when($request->filled('usage_date'), fn ($builder) => $builder->whereDate('started_at', $request->input('usage_date')))
            ->latest('started_at')
            ->paginate(15)
            ->withQueryString();

        return view('equipment-usage-history.index', [
            'records' => $records,
            'equipment' => Equipment::orderBy('name')->get(),
            'projects' => $access->projects($request->user()),
            'sites' => $access->sites($request->user()),
        ]);
    }

    public function create(Request $request, EquipmentAccess $access): View
    {
        return view('equipment-usage-history.create', [
            'equipment' => Equipment::where('operational_status', 'available')->orderBy('name')->get(),
            'projects' => $access->projects($request->user()),
            'sites' => $access->sites($request->user()),
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request, EquipmentAccess $access): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $this->validateTarget($validated, $request, $access);
        $this->validateMeter($validated);
        $this->saveUsage($validated, $request);

        return redirect()->route('equipment-usage-history.index')->with('success', 'Usage record created.');
    }

    public function show(EquipmentUsageRecord $equipmentUsageHistory, Request $request, EquipmentAccess $access): View
    {
        $this->authorizeTarget($equipmentUsageHistory, $request, $access);
        $equipmentUsageHistory->load(['equipment.category', 'project', 'site', 'operator', 'recordedBy']);

        return view('equipment-usage-history.show', compact('equipmentUsageHistory'));
    }

    public function edit(EquipmentUsageRecord $equipmentUsageHistory, Request $request, EquipmentAccess $access): View
    {
        $this->authorizeTarget($equipmentUsageHistory, $request, $access);

        return view('equipment-usage-history.edit', [
            'equipmentUsageHistory' => $equipmentUsageHistory,
            'equipment' => Equipment::where('operational_status', 'available')
                ->orWhereKey($equipmentUsageHistory->equipment_id)
                ->orderBy('name')
                ->get(),
            'projects' => $access->projects($request->user()),
            'sites' => $access->sites($request->user()),
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function update(Request $request, EquipmentUsageRecord $equipmentUsageHistory, EquipmentAccess $access): RedirectResponse
    {
        $this->authorizeTarget($equipmentUsageHistory, $request, $access);
        $validated = $request->validate($this->rules());
        $this->validateTarget($validated, $request, $access);
        $this->validateMeter($validated);
        $this->saveUsage($validated, $request, $equipmentUsageHistory);

        return redirect()->route('equipment-usage-history.show', $equipmentUsageHistory)->with('success', 'Usage record updated.');
    }

    public function destroy(EquipmentUsageRecord $equipmentUsageHistory, Request $request, EquipmentAccess $access): RedirectResponse
    {
        $this->authorizeTarget($equipmentUsageHistory, $request, $access);
        $equipmentUsageHistory->delete();

        return redirect()->route('equipment-usage-history.index')->with('success', 'Usage record archived; its history is retained.');
    }

    private function saveUsage(array $validated, Request $request, ?EquipmentUsageRecord $record = null): void
    {
        $start = CarbonImmutable::parse($validated['started_at']);
        $end = CarbonImmutable::parse($validated['ended_at']);
        $durationMinutes = intdiv($end->getTimestamp() - $start->getTimestamp(), 60);

        DB::transaction(function () use ($validated, $request, $record, $start, $end, $durationMinutes) {
            $equipment = Equipment::whereKey($validated['equipment_id'])->lockForUpdate()->firstOrFail();
            $requiresAvailableEquipment = !$record || (int) $record->equipment_id !== (int) $equipment->id;
            if ($requiresAvailableEquipment && ($equipment->operational_status !== 'available' || $equipment->currentMaintenance()->exists())) {
                throw ValidationException::withMessages([
                    'equipment_id' => 'Usage cannot be recorded for retired, out-of-service, or currently maintained equipment.',
                ]);
            }

            $overlap = EquipmentUsageRecord::where('equipment_id', $equipment->id)
                ->where('started_at', '<', $end->toDateTimeString())
                ->where('ended_at', '>', $start->toDateTimeString())
                ->when($record, fn ($query) => $query->whereKeyNot($record->id))
                ->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['started_at' => 'This equipment already has a usage record that overlaps this time.']);
            }

            $projectId = isset($validated['project_id']) ? (int) $validated['project_id'] : null;
            $siteId = isset($validated['site_id']) ? (int) $validated['site_id'] : null;
            if ($projectId !== null || $siteId !== null) {
                $hasAssignment = EquipmentAssignment::where('equipment_id', $equipment->id)
                    ->where('status', '!=', 'cancelled')
                    ->when($projectId !== null, fn ($query) => $query->where('project_id', $projectId))
                    ->when($siteId !== null, fn ($query) => $query->where('site_id', $siteId))
                    ->whereDate('assigned_on', '<=', $start->toDateString())
                    ->where(fn ($query) => $query->whereNull('actual_return_on')->orWhereDate('actual_return_on', '>=', $end->toDateString()))
                    ->exists();
                if (!$hasAssignment) {
                    throw ValidationException::withMessages(['project_id' => 'Usage dates must fall within an assignment to the selected project or site.']);
                }
            }

            $data = array_merge($validated, [
                'duration_minutes' => $durationMinutes,
                'recorded_by' => $record?->recorded_by ?? $request->user()->id,
            ]);
            if ($record) {
                $record->update($data);
            } else {
                EquipmentUsageRecord::create($data);
            }
        });
    }

    private function rules(): array
    {
        return [
            'equipment_id' => ['required', 'exists:equipment,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'site_id' => ['nullable', 'exists:sites,id'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date', 'after:started_at'],
            'meter_reading' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'operator_employee_id' => ['nullable', 'exists:employees,id'],
            'notes' => ['nullable', 'string'],
        ];
    }

    private function validateTarget(array $validated, Request $request, EquipmentAccess $access): void
    {
        if (!empty($validated['project_id']) && !empty($validated['site_id'])) {
            throw ValidationException::withMessages(['project_id' => 'Choose a project or a site, not both.']);
        }

        $projectId = isset($validated['project_id']) ? (int) $validated['project_id'] : null;
        $siteId = isset($validated['site_id']) ? (int) $validated['site_id'] : null;
        if (!$access->canAccessTarget($request->user(), $projectId, $siteId)) {
            throw ValidationException::withMessages(['project_id' => 'Choose a project or site you manage.']);
        }
        if ($projectId !== null && !Projects::whereKey($projectId)->exists()) {
            throw ValidationException::withMessages(['project_id' => 'Choose an active project.']);
        }
        if ($siteId !== null && !Sites::whereKey($siteId)->exists()) {
            throw ValidationException::withMessages(['site_id' => 'Choose an active site.']);
        }
    }

    private function validateMeter(array $validated): void
    {
        $equipment = Equipment::findOrFail($validated['equipment_id']);
        if ($equipment->meter_type === 'none' && isset($validated['meter_reading'])) {
            throw ValidationException::withMessages(['meter_reading' => 'This equipment has no configured meter.']);
        }
    }

    private function authorizeTarget(EquipmentUsageRecord $record, Request $request, EquipmentAccess $access): void
    {
        abort_unless($access->canAccessTarget($request->user(), $record->project_id, $record->site_id), 403);
    }
}
