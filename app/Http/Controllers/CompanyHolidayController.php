<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompanyHolidayController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', 'unique:company_holidays,holiday_date'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        DB::table('company_holidays')->insert(array_merge($validated, [
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return back()->with('success', 'Public holiday added.');
    }

    public function destroy(int $companyHoliday): RedirectResponse
    {
        $deleted = DB::table('company_holidays')->where('id', $companyHoliday)->delete();
        abort_unless($deleted, 404);

        return back()->with('success', 'Public holiday removed.');
    }
}
