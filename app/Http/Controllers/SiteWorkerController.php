<?php

namespace App\Http\Controllers;

use App\Models\SiteWorker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;

class SiteWorkerController extends Controller
{
    public function index(Request $request): View
    {
        $workers = SiteWorker::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->string('search')->toString());
                $query->where(function ($builder) use ($search) {
                    $builder->where('worker_code', 'like', '%'.$search.'%')
                        ->orWhere('name', 'like', '%'.$search.'%')
                        ->orWhere('contractor_name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('hr.site-workers.index', compact('workers'));
    }

    public function create(): View
    {
        return view('hr.site-workers.create');
    }

    public function show(SiteWorker $site_worker): View
    {
        return view('hr.site-workers.show', ['worker' => $site_worker]);
    }

    public function edit(SiteWorker $site_worker): View
    {
        return view('hr.site-workers.edit', ['worker' => $site_worker]);
    }

    public function store(Request $request): RedirectResponse
    {
        $worker = SiteWorker::create(array_merge($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contractor_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'nid_number' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['nullable', 'date'],
            'status' => ['required', 'in:active,inactive'],
        ]), [
            'worker_code' => $this->uniqueCode(),
        ]));

        return redirect()->route('site-workers.index')->with('success', 'Site worker '.$worker->worker_code.' created.');
    }

    public function update(Request $request, SiteWorker $site_worker): RedirectResponse
    {
        $site_worker->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contractor_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'nid_number' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['nullable', 'date'],
            'status' => ['required', 'in:active,inactive'],
        ]));

        return redirect()->route('site-workers.show', $site_worker)->with('success', 'Site worker updated.');
    }

    public function destroy(SiteWorker $site_worker): RedirectResponse
    {
        $hasHistory = $site_worker->attendanceDays()->exists()
            || DB::table('worker_assignments')->where('site_worker_id', $site_worker->id)->exists()
            || DB::table('worker_schedule_assignments')->where('site_worker_id', $site_worker->id)->exists()
            || DB::table('training_records')->where('site_worker_id', $site_worker->id)->exists()
            || DB::table('safety_training_records')->where('site_worker_id', $site_worker->id)->exists();
        if ($hasHistory) {
            return back()->withErrors(['site_worker' => 'Workers with attendance or assignment history cannot be deleted. Set their status to inactive instead.']);
        }

        $site_worker->delete();

        return redirect()->route('site-workers.index')->with('success', 'Site worker deleted.');
    }

    private function uniqueCode(): string
    {
        do {
            $code = 'WORK-'.Str::upper(Str::random(8));
        } while (SiteWorker::where('worker_code', $code)->exists());

        return $code;
    }
}
