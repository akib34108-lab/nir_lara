<?php

namespace App\Services;

use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeCreator
{
    public function rules(?Employee $employee = null): array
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

    public function create(array $attributes): Employee
    {
        $this->ensureDesignationMatchesDepartment($attributes);
        $attributes['employee_code'] = $this->uniqueCode();

        return Employee::create($attributes);
    }

    public function ensureDesignationMatchesDepartment(array $attributes): void
    {
        if (! Designation::whereKey($attributes['designation_id'])
            ->where('department_id', $attributes['department_id'])
            ->exists()) {
            throw ValidationException::withMessages([
                'designation_id' => 'The selected designation does not belong to the selected department.',
            ]);
        }
    }

    private function uniqueCode(): string
    {
        do {
            $code = 'EMP-'.Str::upper(Str::random(8));
        } while (Employee::where('employee_code', $code)->exists());

        return $code;
    }
}
