<?php

namespace App\Http\Controllers;

use App\Models\BudgetCategory;
use App\Models\EstimateBudget;
use App\Models\Sites;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EstimateBudgetController extends Controller
{
    public function index(Request $request)
    {
        $estimateBudgets = EstimateBudget::with(['site', 'items.category'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');
                $query->whereHas('site', function ($siteQuery) use ($search) {
                    $siteQuery->where('project_name', 'like', '%'.$search.'%')
                        ->orWhere('project_code', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('estimate-budgets.index', compact('estimateBudgets'));
    }

    public function create()
    {
        $sites = Sites::query()
            ->whereNotNull('estimated_project_budget')
            ->where('estimated_project_budget', '>', 0)
            ->orderBy('project_name')
            ->get();
        $categories = BudgetCategory::orderBy('name')->get();
        $estimateBudget = null;

        return view('estimate-budgets.create', compact('sites', 'categories', 'estimateBudget'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateBudget($request);
        $site = Sites::findOrFail($validated['site_id']);
        $this->ensureAllocationWithinBudget($validated['items'], $site->estimated_project_budget);

        DB::transaction(function () use ($validated, $site) {
            $estimateBudget = EstimateBudget::create([
                'site_id' => $site->id,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);
            $estimateBudget->items()->createMany($this->itemRecords($validated['items']));
        });

        return redirect()
            ->route('estimate-budgets.index')
            ->with('success', 'Estimate Budget created successfully.');
    }

    public function show(EstimateBudget $estimateBudget)
    {
        $estimateBudget->load(['site', 'items.category', 'creator', 'updater']);

        return view('estimate-budgets.show', compact('estimateBudget'));
    }

    public function edit(EstimateBudget $estimateBudget)
    {
        $estimateBudget->load(['site', 'items.category']);
        $sites = Sites::query()
            ->where(function ($query) use ($estimateBudget) {
                $query->where(function ($budgetQuery) {
                    $budgetQuery->whereNotNull('estimated_project_budget')
                        ->where('estimated_project_budget', '>', 0);
                })->orWhereKey($estimateBudget->site_id);
            })
            ->orderBy('project_name')
            ->get();
        $categories = BudgetCategory::orderBy('name')->get();

        return view('estimate-budgets.edit', compact('sites', 'categories', 'estimateBudget'));
    }

    public function update(Request $request, EstimateBudget $estimateBudget)
    {
        $validated = $this->validateBudget($request);
        $site = Sites::findOrFail($validated['site_id']);
        $this->ensureAllocationWithinBudget($validated['items'], $site->estimated_project_budget);

        DB::transaction(function () use ($validated, $site, $estimateBudget) {
            $estimateBudget->update([
                'site_id' => $site->id,
                'updated_by' => auth()->id(),
            ]);
            $estimateBudget->items()->delete();
            $estimateBudget->items()->createMany($this->itemRecords($validated['items']));
        });

        return redirect()
            ->route('estimate-budgets.show', $estimateBudget)
            ->with('success', 'Estimate Budget updated successfully.');
    }

    public function destroy(EstimateBudget $estimateBudget)
    {
        $estimateBudget->delete();

        return redirect()
            ->route('estimate-budgets.index')
            ->with('success', 'Estimate Budget deleted successfully.');
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);
        $name = trim($validated['name']);

        if (BudgetCategory::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
            throw ValidationException::withMessages([
                'name' => 'A budget category with this name already exists.',
            ]);
        }

        $category = BudgetCategory::create([
            'name' => $name,
            'is_predefined' => false,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'id' => $category->id,
            'name' => $category->name,
        ], 201);
    }

    private function validateBudget(Request $request): array
    {
        return $request->validate([
            'site_id' => [
                'required',
                Rule::exists('sites', 'id')->whereNull('deleted_at'),
            ],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.category_id' => [
                'required',
                'integer',
                'distinct',
                'exists:budget_categories,id',
            ],
            'items.*.estimated_amount' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999999.99',
                'regex:/^\\d{1,13}(?:\\.\\d{1,2})?$/',
            ],
        ], [
            'items.*.category_id.distinct' => 'Each category can only be used once in an estimate.',
            'items.*.estimated_amount.regex' => 'Amounts may have no more than two decimal places.',
        ]);
    }

    private function ensureAllocationWithinBudget(array $items, $projectBudget): void
    {
        $budgetCents = $this->amountToCents((string) $projectBudget);
        if ($budgetCents <= 0) {
            throw ValidationException::withMessages([
                'site_id' => 'The selected Site must have a Project Budget greater than zero.',
            ]);
        }

        $allocatedCents = array_sum(array_map(
            fn (array $item) => $this->amountToCents((string) $item['estimated_amount']),
            $items
        ));

        if ($allocatedCents > $budgetCents) {
            throw ValidationException::withMessages([
                'items' => 'The total allocated amount cannot exceed the Site Project Budget.',
            ]);
        }
    }

    private function amountToCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function itemRecords(array $items): array
    {
        return array_map(fn (array $item) => [
            'category_id' => $item['category_id'],
            'estimated_amount' => $item['estimated_amount'],
        ], $items);
    }
}
