@php
    $isEditing = isset($estimateBudget) && $estimateBudget;
    $selectedSiteId = old('site_id', $estimateBudget->site_id ?? '');
    $selectedSite = $sites->firstWhere('id', $selectedSiteId);
    $projectBudget = (float) ($selectedSite?->estimated_project_budget ?? 0);
    $itemRows = old('items', $isEditing
        ? $estimateBudget->items->map(fn ($item) => [
            'category_id' => $item->category_id,
            'estimated_amount' => $item->estimated_amount,
        ])->all()
        : [[]]);
@endphp

@if($errors->any())
    <div class="alert alert-danger">
        <strong>Please correct the following:</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<form method="POST"
      action="{{ $isEditing ? route('estimate-budgets.update', $estimateBudget) : route('estimate-budgets.store') }}"
      id="estimate-budget-form">
    @csrf
    @if($isEditing) @method('PUT') @endif

    <div class="form-group">
        <label for="site_id">Site / Project</label>
        <select id="site_id" name="site_id" class="form-control" required>
            <option value="">Select a Site</option>
            @foreach($sites as $site)
                <option value="{{ $site->id }}"
                        data-budget="{{ $site->estimated_project_budget }}"
                        {{ (string) $selectedSiteId === (string) $site->id ? 'selected' : '' }}>
                    {{ $site->project_code }} - {{ $site->project_name }}
                </option>
            @endforeach
        </select>
        @error('site_id')<small class="text-danger">{{ $message }}</small>@enderror
        @if($sites->isEmpty())
            <small class="text-muted">Create a Site with a Project Budget greater than zero before adding an estimate.</small>
        @endif
    </div>

    <div class="row mb-4">
        <div class="col-12 col-sm-6 col-xl mb-2">
            <div class="card border h-100"><div class="card-body py-3">
                <small class="text-muted d-block">Project Budget</small>
                <strong id="project-budget-display">{{ number_format($projectBudget, 2) }}</strong>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl mb-2">
            <div class="card border h-100"><div class="card-body py-3">
                <small class="text-muted d-block">Total Allocated</small>
                <strong id="allocated-display">0.00</strong>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl mb-2">
            <div class="card border h-100"><div class="card-body py-3">
                <small class="text-muted d-block">Remaining Budget</small>
                <strong id="remaining-display">0.00</strong>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl mb-2">
            <div class="card border h-100"><div class="card-body py-3">
                <small class="text-muted d-block">Total Allocation</small>
                <strong id="percentage-display">0.00%</strong>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl mb-2">
            <div class="card border h-100"><div class="card-body py-3">
                <small class="text-muted d-block">Remaining Budget %</small>
                <strong id="remaining-percentage-display">0.00%</strong>
            </div></div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <div>
            <h5 class="mb-1">Category Allocations</h5>
            <small class="text-muted">Each category can be used once; all percentages use the Site's current Project Budget.</small>
        </div>
        <div class="mt-2 mt-md-0">
            @can('estimate-budget-create')
                <button type="button" class="btn btn-outline-secondary mr-2" data-toggle="modal" data-target="#addBudgetCategoryModal">
                    <i class="ti-plus"></i> Add Category
                </button>
            @endcan
            <button type="button" id="add-allocation" class="btn btn-outline-primary"><i class="ti-plus"></i> Add Allocation</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th style="min-width: 220px;">Expenditure Category</th>
                    <th style="min-width: 180px;">Estimated Amount</th>
                    <th style="min-width: 120px;">Project Budget %</th>
                    <th style="width: 90px;">Action</th>
                </tr>
            </thead>
            <tbody id="allocations-container">
                @foreach($itemRows as $index => $item)
                    <tr class="allocation-row">
                        <td>
                            <select name="items[{{ $index }}][category_id]" class="form-control category-select" required>
                                <option value="">Select a category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ (string) ($item['category_id'] ?? '') === (string) $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="number" name="items[{{ $index }}][estimated_amount]" class="form-control amount-input"
                                   value="{{ $item['estimated_amount'] ?? '' }}" min="0" max="9999999999999.99" step="0.01" required>
                        </td>
                        <td class="text-right"><span class="row-percentage">0.00%</span></td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-allocation" aria-label="Remove allocation">
                                <i class="ti-trash"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @error('items')<div class="text-danger mb-3">{{ $message }}</div>@enderror

    <div id="allocation-warning" class="alert alert-warning d-none" role="alert">
        Total allocations exceed the Site Project Budget. Reduce one or more category amounts before saving.
    </div>

    <div class="mt-4">
        <button type="submit" class="btn btn-primary">Save Estimate Budget</button>
        <a href="{{ route('estimate-budgets.index') }}" class="btn btn-light">Cancel</a>
    </div>
</form>

@can('estimate-budget-create')
    <div class="modal fade" id="addBudgetCategoryModal" tabindex="-1" role="dialog" aria-labelledby="addBudgetCategoryModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form id="add-budget-category-form" action="{{ route('estimate-budgets.categories.store') }}" method="POST">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addBudgetCategoryModalLabel">Add Expenditure Category</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <label for="new-category-name">Category Name</label>
                        <input id="new-category-name" name="name" type="text" class="form-control" maxlength="150" required>
                        <div id="category-error" class="text-danger mt-2" role="alert"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                        <button id="save-budget-category" type="submit" class="btn btn-primary">Add Category</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endcan

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('estimate-budget-form');
    const siteSelect = document.getElementById('site_id');
    const container = document.getElementById('allocations-container');
    const categoryOptions = @json($categories->map(fn ($category) => ['id' => $category->id, 'name' => $category->name])->values());

    const money = (value) => new Intl.NumberFormat('en-BD', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(value);

    const selectedBudget = () => {
        const selected = siteSelect.options[siteSelect.selectedIndex];
        return selected && selected.dataset.budget ? Number(selected.dataset.budget) : 0;
    };

    const reindexRows = () => {
        Array.from(container.querySelectorAll('.allocation-row')).forEach((row, index) => {
            row.querySelector('.category-select').name = `items[${index}][category_id]`;
            row.querySelector('.amount-input').name = `items[${index}][estimated_amount]`;
        });
    };

    const calculate = () => {
        const budget = selectedBudget();
        let total = 0;
        container.querySelectorAll('.allocation-row').forEach((row) => {
            const amount = Math.max(0, Number(row.querySelector('.amount-input').value) || 0);
            total += amount;
            row.querySelector('.row-percentage').textContent =
                `${budget > 0 ? (amount / budget * 100).toFixed(2) : '0.00'}%`;
        });

        const percentage = budget > 0 ? total / budget * 100 : 0;
        document.getElementById('project-budget-display').textContent = money(budget);
        document.getElementById('allocated-display').textContent = money(total);
        document.getElementById('remaining-display').textContent = money(budget - total);
        document.getElementById('percentage-display').textContent = `${percentage.toFixed(2)}%`;
        document.getElementById('remaining-percentage-display').textContent =
            `${(budget > 0 ? (budget - total) / budget * 100 : 0).toFixed(2)}%`;
        document.getElementById('allocation-warning').classList.toggle('d-none', total <= budget);
    };

    const addRow = (categoryId = '') => {
        const row = document.createElement('tr');
        row.className = 'allocation-row';
        const categoryCell = document.createElement('td');
        const select = document.createElement('select');
        select.className = 'form-control category-select';
        select.required = true;
        select.add(new Option('Select a category', ''));
        categoryOptions.forEach((category) => select.add(new Option(category.name, category.id)));
        select.value = String(categoryId);
        categoryCell.appendChild(select);

        const amountCell = document.createElement('td');
        const amount = document.createElement('input');
        amount.type = 'number';
        amount.className = 'form-control amount-input';
        amount.min = '0';
        amount.max = '9999999999999.99';
        amount.step = '0.01';
        amount.required = true;
        amountCell.appendChild(amount);

        const percentageCell = document.createElement('td');
        percentageCell.className = 'text-right';
        percentageCell.innerHTML = '<span class="row-percentage">0.00%</span>';

        const actionCell = document.createElement('td');
        actionCell.className = 'text-center';
        actionCell.innerHTML = '<button type="button" class="btn btn-sm btn-outline-danger remove-allocation" aria-label="Remove allocation"><i class="ti-trash"></i></button>';
        row.append(categoryCell, amountCell, percentageCell, actionCell);
        container.appendChild(row);
        reindexRows();
        calculate();
    };

    document.getElementById('add-allocation').addEventListener('click', () => addRow());
    siteSelect.addEventListener('change', calculate);
    container.addEventListener('input', calculate);
    container.addEventListener('change', calculate);
    container.addEventListener('click', (event) => {
        const button = event.target.closest('.remove-allocation');
        if (!button) return;
        const row = button.closest('.allocation-row');
        if (container.querySelectorAll('.allocation-row').length === 1) {
            row.querySelector('.category-select').value = '';
            row.querySelector('.amount-input').value = '';
        } else {
            row.remove();
        }
        reindexRows();
        calculate();
    });

    form.addEventListener('submit', (event) => {
        const total = Array.from(container.querySelectorAll('.amount-input'))
            .reduce((sum, input) => sum + (Number(input.value) || 0), 0);
        if (total > selectedBudget()) {
            event.preventDefault();
            document.getElementById('allocation-warning').classList.remove('d-none');
        }
    });

    @can('estimate-budget-create')
    const categoryForm = document.getElementById('add-budget-category-form');
    categoryForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const error = document.getElementById('category-error');
        const saveButton = document.getElementById('save-budget-category');
        error.textContent = '';
        saveButton.disabled = true;

        try {
            const response = await fetch(categoryForm.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value
                },
                body: JSON.stringify({name: document.getElementById('new-category-name').value})
            });
            const result = await response.json();
            if (!response.ok) {
                error.textContent = Object.values(result.errors || {}).flat().join(' ');
                if (!error.textContent) error.textContent = result.message || 'The category could not be saved.';
                return;
            }

            categoryOptions.push(result);
            container.querySelectorAll('.category-select').forEach((select) => {
                select.add(new Option(result.name, result.id));
            });
            const emptySelect = Array.from(container.querySelectorAll('.category-select'))
                .find((select) => !select.value);
            if (emptySelect) emptySelect.value = String(result.id);
            categoryForm.reset();
            window.jQuery('#addBudgetCategoryModal').modal('hide');
        } catch (requestError) {
            error.textContent = 'The category could not be saved. Please try again.';
        } finally {
            saveButton.disabled = false;
        }
    });
    @endcan

    calculate();
});
</script>
@endpush
