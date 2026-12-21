<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Services\EquipmentAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(Request $request, EquipmentAccess $access): View
    {
        $equipment = Equipment::query()
            ->with([
                'category',
                'activeAssignment' => function ($query) use ($request, $access) {
                    if (!$access->hasUnrestrictedAccess($request->user())) {
                        $access->scopeToTargets($query, $request->user());
                    }
                    $query->with(['project', 'site']);
                },
                'currentMaintenance',
            ])
            ->when($request->filled('search'), fn ($query) => $query->where(function ($search) use ($request) {
                $term = '%'.$request->input('search').'%';
                $search->where('name', 'like', $term)
                    ->orWhere('equipment_code', 'like', $term)
                    ->orWhere('serial_number', 'like', $term);
            }))
            ->when($request->filled('category'), fn ($query) => $query->where('equipment_category_id', $request->integer('category')))
            ->when($request->filled('operational_status'), fn ($query) => $query->where('operational_status', $request->input('operational_status')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $categories = EquipmentCategory::orderBy('name')->get();

        return view('equipment.index', compact('equipment', 'categories'));
    }

    public function create(): View
    {
        $categories = EquipmentCategory::where('status', 'active')->orderBy('name')->get();

        return view('equipment.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        if (!EquipmentCategory::whereKey($validated['equipment_category_id'])->where('status', 'active')->exists()) {
            throw ValidationException::withMessages(['equipment_category_id' => 'Choose an active equipment category.']);
        }
        $imagePath = $request->file('image')?->store('equipment', 'public');

        DB::transaction(function () use ($validated, $request, $imagePath) {
            $equipment = Equipment::create(array_merge($validated, [
                'equipment_code' => 'TMP-'.Str::uuid(),
                'image_path' => $imagePath,
            ]));
            $equipment->update(['equipment_code' => 'EQ-'.str_pad((string) $equipment->id, 6, '0', STR_PAD_LEFT)]);
        });

        return redirect()->route('equipment.index')->with('success', 'Equipment created.');
    }

    public function show(Equipment $equipment, Request $request, EquipmentAccess $access): View
    {
        $equipment->load([
            'category',
            'activeAssignment' => function ($query) use ($request, $access) {
                if (!$access->hasUnrestrictedAccess($request->user())) {
                    $access->scopeToTargets($query, $request->user());
                }
                $query->with(['project', 'site']);
            },
            'currentMaintenance',
        ]);
        $assignmentsQuery = $equipment->assignments()->with(['project', 'site', 'responsibleEmployee']);
        $access->scopeToTargets($assignmentsQuery, $request->user());
        $assignments = $assignmentsQuery->latest('assigned_on')->limit(15)->get();
        $maintenanceRecords = $request->user()->can('equipment-maintenance-list')
            ? $equipment->maintenanceRecords()->latest('maintenance_date')->limit(15)->get()
            : collect();
        $fuelQuery = $equipment->fuelRecords()->with(['project', 'site']);
        $access->scopeToTargets($fuelQuery, $request->user());
        $fuelRecords = $fuelQuery->latest('fuel_date')->limit(15)->get();
        $usageQuery = $equipment->usageRecords()->with(['project', 'site', 'operator']);
        $access->scopeToTargets($usageQuery, $request->user());
        $usageRecords = $usageQuery->latest('started_at')->limit(15)->get();

        return view('equipment.show', compact('equipment', 'assignments', 'maintenanceRecords', 'fuelRecords', 'usageRecords'));
    }

    public function edit(Equipment $equipment): View
    {
        $categories = EquipmentCategory::orderBy('name')->get();

        return view('equipment.edit', compact('equipment', 'categories'));
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        $validated = $request->validate($this->rules($equipment));

        if (
            (int) $validated['equipment_category_id'] !== $equipment->equipment_category_id
            && !EquipmentCategory::whereKey($validated['equipment_category_id'])->where('status', 'active')->exists()
        ) {
            return back()->withErrors(['equipment_category_id' => 'Choose an active equipment category.'])->withInput();
        }

        if (
            in_array($validated['operational_status'], ['out_of_service', 'retired'], true)
            && $validated['operational_status'] !== $equipment->operational_status
            && ($equipment->activeAssignment()->exists() || $equipment->currentMaintenance()->exists())
        ) {
            return back()->withErrors([
                'operational_status' => 'Return the equipment and complete active maintenance before changing this status.',
            ])->withInput();
        }

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('equipment', 'public');
        }

        $equipment->update($validated);

        return redirect()->route('equipment.index')->with('success', 'Equipment updated.');
    }

    public function destroy(Equipment $equipment): RedirectResponse
    {
        if (
            $equipment->assignments()->exists()
            || $equipment->maintenanceRecords()->withTrashed()->exists()
            || $equipment->fuelRecords()->withTrashed()->exists()
            || $equipment->usageRecords()->withTrashed()->exists()
        ) {
            return back()->with('error', 'Equipment with operational history cannot be deleted. Retire it instead.');
        }

        $equipment->delete();

        return redirect()->route('equipment.index')->with('success', 'Equipment archived.');
    }

    private function rules(?Equipment $equipment = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'equipment_category_id' => ['required', 'exists:equipment_categories,id'],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('equipment', 'serial_number')->ignore($equipment?->id),
            ],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'description' => ['nullable', 'string'],
            'operational_status' => ['required', Rule::in(['available', 'out_of_service', 'retired'])],
            'meter_type' => ['required', Rule::in(['none', 'operating_hours', 'odometer_km'])],
            'image' => ['nullable', 'image', 'max:5120'],
        ];
    }
}
