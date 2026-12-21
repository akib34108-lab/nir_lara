<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EquipmentCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = EquipmentCategory::query()
            ->withCount('equipment')
            ->when($request->filled('search'), fn ($query) => $query->where(function ($search) use ($request) {
                $search->where('name', 'like', '%'.$request->input('search').'%')
                    ->orWhere('category_code', 'like', '%'.$request->input('search').'%');
            }))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('equipment-categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('equipment-categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_code' => ['nullable', 'string', 'max:50', 'unique:equipment_categories,category_code'],
            'name' => ['required', 'string', 'max:255', 'unique:equipment_categories,name'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        EquipmentCategory::create($validated);

        return redirect()->route('equipment-categories.index')->with('success', 'Equipment category created.');
    }

    public function show(EquipmentCategory $equipmentCategory): View
    {
        $equipment = $equipmentCategory->equipment()->latest()->paginate(15);

        return view('equipment-categories.show', compact('equipmentCategory', 'equipment'));
    }

    public function edit(EquipmentCategory $equipmentCategory): View
    {
        return view('equipment-categories.edit', compact('equipmentCategory'));
    }

    public function update(Request $request, EquipmentCategory $equipmentCategory): RedirectResponse
    {
        $validated = $request->validate([
            'category_code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('equipment_categories', 'category_code')->ignore($equipmentCategory->id),
            ],
            'name' => ['required', 'string', 'max:255', Rule::unique('equipment_categories', 'name')->ignore($equipmentCategory->id)],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $equipmentCategory->update($validated);

        return redirect()->route('equipment-categories.index')->with('success', 'Equipment category updated.');
    }

    public function destroy(EquipmentCategory $equipmentCategory): RedirectResponse
    {
        if (Equipment::withTrashed()->where('equipment_category_id', $equipmentCategory->id)->exists()) {
            return back()->with('error', 'This category cannot be deleted because it has equipment records.');
        }

        $equipmentCategory->delete();

        return redirect()->route('equipment-categories.index')->with('success', 'Equipment category deleted.');
    }
}
