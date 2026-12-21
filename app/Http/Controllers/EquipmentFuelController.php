<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\EquipmentFuelRecord;
use App\Models\Projects;
use App\Models\Sites;
use App\Services\EquipmentAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EquipmentFuelController extends Controller
{
    public function index(Request $request, EquipmentAccess $access): View
    {
        $query = EquipmentFuelRecord::with(['equipment.category', 'project', 'site']);
        $access->scopeToTargets($query, $request->user());
        $records = $query
            ->when($request->filled('equipment_id'), fn ($builder) => $builder->where('equipment_id', $request->integer('equipment_id')))
            ->when($request->filled('project_id'), fn ($builder) => $builder->where('project_id', $request->integer('project_id')))
            ->when($request->filled('site_id'), fn ($builder) => $builder->where('site_id', $request->integer('site_id')))
            ->latest('fuel_date')
            ->paginate(15)
            ->withQueryString();

        return view('equipment-fuel.index', [
            'records' => $records,
            'equipment' => Equipment::orderBy('name')->get(),
            'projects' => $access->projects($request->user()),
            'sites' => $access->sites($request->user()),
        ]);
    }

    public function create(Request $request, EquipmentAccess $access): View
    {
        return view('equipment-fuel.create', [
            'equipment' => Equipment::where('operational_status', '!=', 'retired')->orderBy('name')->get(),
            'projects' => $access->projects($request->user()),
            'sites' => $access->sites($request->user()),
        ]);
    }

    public function store(Request $request, EquipmentAccess $access): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $this->validateTarget($validated, $request, $access);
        $equipment = Equipment::findOrFail($validated['equipment_id']);
        $this->validateMeter($validated, $equipment);
        $validated['total_cost'] = round((float) $validated['quantity'] * (float) $validated['unit_price'], 2);
        $this->validateCost($validated['total_cost']);
        $this->validateAssignmentPeriod($validated);
        $validated['recorded_by'] = $request->user()->id;
        EquipmentFuelRecord::create($validated);

        return redirect()->route('equipment-fuel.index')->with('success', 'Fuel record created.');
    }

    public function show(EquipmentFuelRecord $equipmentFuel, Request $request, EquipmentAccess $access): View
    {
        $this->authorizeTarget($equipmentFuel, $request, $access);
        $equipmentFuel->load(['equipment.category', 'project', 'site', 'recordedBy']);

        return view('equipment-fuel.show', compact('equipmentFuel'));
    }

    public function edit(EquipmentFuelRecord $equipmentFuel, Request $request, EquipmentAccess $access): View|RedirectResponse
    {
        $this->authorizeTarget($equipmentFuel, $request, $access);

        return view('equipment-fuel.edit', [
            'equipmentFuel' => $equipmentFuel,
            'equipment' => Equipment::where('operational_status', '!=', 'retired')
                ->orWhereKey($equipmentFuel->equipment_id)
                ->orderBy('name')
                ->get(),
            'projects' => $access->projects($request->user()),
            'sites' => $access->sites($request->user()),
        ]);
    }

    public function update(Request $request, EquipmentFuelRecord $equipmentFuel, EquipmentAccess $access): RedirectResponse
    {
        $this->authorizeTarget($equipmentFuel, $request, $access);
        $validated = $request->validate($this->rules());
        $this->validateTarget($validated, $request, $access);
        $equipment = Equipment::findOrFail($validated['equipment_id']);
        $this->validateMeter($validated, $equipment);
        $validated['total_cost'] = round((float) $validated['quantity'] * (float) $validated['unit_price'], 2);
        $this->validateCost($validated['total_cost']);
        $this->validateAssignmentPeriod($validated);
        $equipmentFuel->update($validated);

        return redirect()->route('equipment-fuel.show', $equipmentFuel)->with('success', 'Fuel record updated.');
    }

    public function destroy(EquipmentFuelRecord $equipmentFuel, Request $request, EquipmentAccess $access): RedirectResponse
    {
        $this->authorizeTarget($equipmentFuel, $request, $access);
        $equipmentFuel->delete();

        return redirect()->route('equipment-fuel.index')->with('success', 'Fuel record archived; its history is retained.');
    }

    private function rules(): array
    {
        return [
            'equipment_id' => ['required', 'exists:equipment,id'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'site_id' => ['nullable', 'exists:sites,id'],
            'fuel_type' => ['required', Rule::in(['diesel', 'petrol', 'other'])],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'unit' => ['required', 'string', 'max:50'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'fuel_date' => ['required', 'date'],
            'meter_reading' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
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

    private function validateMeter(array $validated, Equipment $equipment): void
    {
        if ($equipment->meter_type === 'none' && isset($validated['meter_reading'])) {
            throw ValidationException::withMessages(['meter_reading' => 'This equipment has no configured meter.']);
        }
    }

    private function validateCost(float $totalCost): void
    {
        if ($totalCost > 9999999999999.99) {
            throw ValidationException::withMessages(['quantity' => 'The calculated fuel cost exceeds the supported amount.']);
        }
    }

    private function validateAssignmentPeriod(array $validated): void
    {
        $projectId = isset($validated['project_id']) ? (int) $validated['project_id'] : null;
        $siteId = isset($validated['site_id']) ? (int) $validated['site_id'] : null;
        if ($projectId === null && $siteId === null) {
            return;
        }

        $assigned = EquipmentAssignment::where('equipment_id', $validated['equipment_id'])
            ->where('status', '!=', 'cancelled')
            ->when($projectId !== null, fn ($query) => $query->where('project_id', $projectId))
            ->when($siteId !== null, fn ($query) => $query->where('site_id', $siteId))
            ->whereDate('assigned_on', '<=', $validated['fuel_date'])
            ->where(fn ($query) => $query->whereNull('actual_return_on')->orWhereDate('actual_return_on', '>=', $validated['fuel_date']))
            ->exists();
        if (!$assigned) {
            throw ValidationException::withMessages(['project_id' => 'The equipment must be assigned to this project or site on the fuel date.']);
        }
    }

    private function authorizeTarget(EquipmentFuelRecord $record, Request $request, EquipmentAccess $access): void
    {
        abort_unless($access->canAccessTarget($request->user(), $record->project_id, $record->site_id), 403);
    }
}
