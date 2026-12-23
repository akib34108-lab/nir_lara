<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeCreator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $employees = Employee::with(['department', 'designation', 'user'])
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

    public function store(Request $request, EmployeeCreator $employeeCreator): RedirectResponse
    {
        $validated = $request->validate(array_merge($employeeCreator->rules(), [
            'create_login_account' => ['sometimes', 'boolean'],
            'account_email' => ['exclude_unless:create_login_account,1', 'required', 'email', 'max:255', 'unique:users,email'],
            'account_password' => ['exclude_unless:create_login_account,1', 'required', 'string', 'min:8', 'confirmed'],
        ]));

        $createLoginAccount = $request->boolean('create_login_account');
        unset($validated['create_login_account'], $validated['account_email'], $validated['account_password']);

        $employee = DB::transaction(function () use ($validated, $request, $createLoginAccount, $employeeCreator) {
            $employee = $employeeCreator->create($validated);

            if ($createLoginAccount) {
                $this->createUserAccount($employee, $request->string('account_email')->toString(), $request->string('account_password')->toString());
            }

            return $employee;
        });

        return redirect()->route('employees.index')->with(
            'success',
            $createLoginAccount ? 'Employee and login account created.' : 'Employee created.'
        );
    }

    public function storeUserAccount(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'account_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'account_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($employee, $validated) {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();

            if ($employee->user()->exists()) {
                throw ValidationException::withMessages([
                    'employee' => 'This employee already has a login account.',
                ]);
            }

            $this->createUserAccount($employee, $validated['account_email'], $validated['account_password']);
        });

        return redirect()->route('employees.show', $employee)->with('success', 'Login account created.');
    }

    public function show(Employee $employee): View
    {
        $employee->load([
            'department',
            'designation',
            'user.roles',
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

    public function update(Request $request, Employee $employee, EmployeeCreator $employeeCreator): RedirectResponse
    {
        $validated = $request->validate($employeeCreator->rules($employee));
        $employeeCreator->ensureDesignationMatchesDepartment($validated);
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

    private function createUserAccount(Employee $employee, string $email, string $password): User
    {
        $user = User::create([
            'name' => trim($employee->first_name.' '.$employee->last_name),
            'email' => $email,
            'password' => $password,
        ]);

        $employee->user()->associate($user);
        $employee->save();

        return $user;
    }
}
