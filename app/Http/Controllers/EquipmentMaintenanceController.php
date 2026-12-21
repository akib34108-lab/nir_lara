<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentMaintenanceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EquipmentMaintenanceController extends Controller
{
    public function index(Request $request): View
    {
        $records = EquipmentMaintenanceRecord::with('equipment.category')
            ->when($request->filled('equipment_id'), fn ($query) => $query->where('equipment_id', $request->integer('equipment_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->input('schedule') === 'upcoming', fn ($query) => $query->whereNotNull('next_maintenance_date')->whereDate('next_maintenance_date', '>', today()))
            ->when($request->input('schedule') === 'overdue', fn ($query) => $query->whereNotNull('next_maintenance_date')->whereDate('next_maintenance_date', '<', today())->whereNotIn('status', ['completed', 'cancelled']))
            ->latest('maintenance_date')
            ->paginate(15)
            ->withQueryString();

        return view('equipment-maintenance.index', compact('records'));
    }

    public function create(): View
    {
        return view('equipment-maintenance.create', [
            'equipment' => Equipment::where('operational_status', '!=', 'retired')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $this->saveRecord($validated, $request);

        return redirect()->route('equipment-maintenance.index')->with('success', 'Maintenance record created.');
    }

    public function show(EquipmentMaintenanceRecord $equipmentMaintenance): View
    {
        $equipmentMaintenance->load('equipment.category', 'recordedBy');

        return view('equipment-maintenance.show', compact('equipmentMaintenance'));
    }

    public function edit(EquipmentMaintenanceRecord $equipmentMaintenance): View
    {
        return view('equipment-maintenance.edit', [
            'equipmentMaintenance' => $equipmentMaintenance->load('equipment'),
            'equipment' => Equipment::where('operational_status', '!=', 'retired')
                ->orWhereKey($equipmentMaintenance->equipment_id)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(Request $request, EquipmentMaintenanceRecord $equipmentMaintenance): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $this->saveRecord($validated, $request, $equipmentMaintenance);

        return redirect()->route('equipment-maintenance.show', $equipmentMaintenance)->with('success', 'Maintenance record updated.');
    }

    public function destroy(EquipmentMaintenanceRecord $equipmentMaintenance): RedirectResponse
    {
        if ($equipmentMaintenance->status === 'in_progress') {
            return back()->with('error', 'Complete or cancel active maintenance before archiving it.');
        }

        $equipmentMaintenance->delete();

        return redirect()->route('equipment-maintenance.index')->with('success', 'Maintenance record archived; its history is retained.');
    }

    private function saveRecord(array $validated, Request $request, ?EquipmentMaintenanceRecord $record = null): void
    {
        DB::transaction(function () use ($validated, $request, $record) {
            $equipment = Equipment::whereKey($validated['equipment_id'])->lockForUpdate()->firstOrFail();
            $hasOtherActiveMaintenance = $equipment->maintenanceRecords()
                ->where('status', 'in_progress')
                ->when($record, fn ($query) => $query->whereKeyNot($record->id))
                ->exists();
            if ($validated['status'] === 'in_progress') {
                if ($equipment->operational_status === 'retired' || $equipment->activeAssignment()->exists() || $hasOtherActiveMaintenance) {
                    throw ValidationException::withMessages([
                        'status' => 'Maintenance cannot start while equipment is retired, assigned, or already under maintenance.',
                    ]);
                }
            }

            if ($record) {
                $record->update($validated);
            } else {
                EquipmentMaintenanceRecord::create(array_merge($validated, ['recorded_by' => $request->user()->id]));
            }
        });
    }

    private function rules(): array
    {
        return [
            'equipment_id' => ['required', 'exists:equipment,id'],
            'maintenance_type' => ['required', Rule::in(['scheduled', 'repair', 'emergency_repair'])],
            'maintenance_date' => ['required', 'date'],
            'next_maintenance_date' => ['nullable', 'date', 'after_or_equal:maintenance_date'],
            'service_provider' => ['nullable', 'string', 'max:255'],
            'maintenance_cost' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['scheduled', 'in_progress', 'completed', 'cancelled'])],
            'notes' => ['nullable', 'string'],
        ];
    }
}
