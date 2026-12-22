<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $employees = Employee::with(['department', 'designation'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->string('search')->toString());
                $query->where(function ($builder) use ($search) {
                    $builder->where('employee_code', 'like', '%'.$search.'%')
                        ->orWhere('first_name', 'like', '%'.$search.'%')
                        ->orWhere('last_name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        return view('hr.employees.index', [
            'employees' => $employees,
        ]);
    }

    public function create(): View
    {
        return view('hr.employees.create', [
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'designations' => Designation::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $this->ensureDesignationMatchesDepartment($validated);
        $validated['employee_code'] = $this->uniqueCode();

        Employee::create($validated);

        return redirect()->route('employees.index')->with('success', 'Employee created.');
    }

    public function show(Employee $employee): View
    {
        $employee->load([
            'department',
            'designation',
            'assignments.project',
            'assignments.site',
            'documents',
            'attendanceDays' => fn ($query) => $query->latest('work_date')->limit(30),
            'leaveRequests.leaveType',
        ]);

        return view('hr.employees.show', compact('employee'));
    }

    public function edit(Employee $employee): View
    {
        return view('hr.employees.edit', [
            'employee' => $employee,
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'designations' => Designation::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate($this->rules($employee));
        $this->ensureDesignationMatchesDepartment($validated);
        $employee->update($validated);

        return redirect()->route('employees.show', $employee)->with('success', 'Employee updated.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $hasHistory = $employee->attendanceDays()->exists()
            || $employee->leaveRequests()->exists()
            || DB::table('employee_assignments')->where('employee_id', $employee->id)->exists()
            || DB::table('employee_schedule_assignments')->where('employee_id', $employee->id)->exists()
            || DB::table('employee_documents')->where('employee_id', $employee->id)->exists()
            || DB::table('payroll_lines')->where('employee_id', $employee->id)->exists()
            || DB::table('training_records')->where('employee_id', $employee->id)->exists()
            || DB::table('safety_training_records')->where('employee_id', $employee->id)->exists();
        if ($hasHistory) {
            return back()->withErrors(['employee' => 'Employees with HR history cannot be deleted. Set their status to inactive instead.']);
        }

        $employee->delete();

        return redirect()->route('employees.index')->with('success', 'Employee deleted.');
    }

    private function rules(?Employee $employee = null): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', 'string', 'max:40'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('employees', 'email')->ignore($employee?->id)],
            'phone' => ['required', 'string', 'max:50'],
            'nid_number' => ['nullable', 'string', 'max:100', Rule::unique('employees', 'nid_number')->ignore($employee?->id)],
            'address' => ['nullable', 'string'],
            'joining_date' => ['required', 'date'],
            'department_id' => ['required', 'exists:departments,id'],
            'designation_id' => ['required', 'exists:designations,id'],
            'monthly_salary' => ['required', 'numeric', 'min:0'],
            'overtime_hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'bank_account' => ['nullable', 'string', 'max:100'],
            'emergency_contact' => ['nullable', 'string', 'max:100'],
            'employment_type' => ['required', 'string', 'max:50'],
            'status' => ['required', Rule::in(['active', 'inactive', 'terminated'])],
        ];
    }

    private function ensureDesignationMatchesDepartment(array $validated): void
    {
        abort_unless(
            Designation::whereKey($validated['designation_id'])
                ->where('department_id', $validated['department_id'])
                ->exists(),
            422,
            'The selected designation does not belong to the selected department.'
        );
    }

    private function uniqueCode(): string
    {
        do {
            $code = 'EMP-'.Str::upper(Str::random(8));
        } while (Employee::where('employee_code', $code)->exists());

        return $code;
    }
}
