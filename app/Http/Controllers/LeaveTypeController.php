<?php

namespace App\Http\Controllers;

use App\Models\LeaveType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeaveTypeController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        LeaveType::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'alpha_dash', 'max:50', 'unique:leave_types,code'],
            'annual_quota_days' => ['required', 'numeric', 'min:0'],
            'carry_forward_enabled' => ['required', 'boolean'],
            'max_carry_forward_days' => ['nullable', 'numeric', 'min:0'],
            'allow_negative_balance' => ['required', 'boolean'],
        ]));

        return back()->with('success', 'Leave policy created.');
    }

    public function update(Request $request, LeaveType $leaveType): RedirectResponse
    {
        $leaveType->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'alpha_dash', 'max:50', Rule::unique('leave_types', 'code')->ignore($leaveType->id)],
            'annual_quota_days' => ['required', 'numeric', 'min:0'],
            'carry_forward_enabled' => ['required', 'boolean'],
            'max_carry_forward_days' => ['nullable', 'numeric', 'min:0'],
            'allow_negative_balance' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ]));

        return back()->with('success', 'Leave policy updated.');
    }
}
