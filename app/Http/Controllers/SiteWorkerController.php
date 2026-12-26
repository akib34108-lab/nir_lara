<?php

namespace App\Http\Controllers;

use App\Models\SiteWorker;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
        return view('hr.site-workers.create', [
            'accountUsers' => $this->availableAccountUsers(),
        ]);
    }

    public function show(SiteWorker $site_worker): View
    {
        return view('hr.site-workers.show', ['worker' => $site_worker]);
    }

    public function edit(SiteWorker $site_worker): View
    {
        return view('hr.site-workers.edit', [
            'worker' => $site_worker,
            'accountUsers' => $this->availableAccountUsers($site_worker),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id'),
                Rule::unique('site_workers', 'user_id'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'contractor_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'nid_number' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['nullable', 'date'],
            'status' => ['required', 'in:active,inactive'],
        ]);
        $this->ensureAvailableAccount($validated['user_id'] ?? null);

        $worker = SiteWorker::create(array_merge($validated, [
            'worker_code' => $this->uniqueCode(),
        ]));

        return redirect()->route('site-workers.index')->with('success', 'Site worker '.$worker->worker_code.' created.');
    }

    public function update(Request $request, SiteWorker $site_worker): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id'),
                Rule::unique('site_workers', 'user_id')->ignore($site_worker->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'contractor_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'nid_number' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['nullable', 'date'],
            'status' => ['required', 'in:active,inactive'],
        ]);
        $this->ensureAvailableAccount($validated['user_id'] ?? null, $site_worker);
        $site_worker->update($validated);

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

    private function availableAccountUsers(?SiteWorker $current = null)
    {
        return User::query()
            ->whereDoesntHave('employee')
            ->whereDoesntHave('shareholder')
            ->where(function ($query) use ($current) {
                $query->whereDoesntHave('siteWorker');

                if ($current?->user_id) {
                    $query->orWhereKey($current->user_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    private function ensureAvailableAccount(?int $userId, ?SiteWorker $current = null): void
    {
        if (! $userId) {
            return;
        }

        $user = User::query()->findOrFail($userId);
        $linkedWorker = $user->siteWorker;

        if (
            $user->employee()->exists()
            || $user->shareholder()->exists()
            || ($linkedWorker && (! $current || $linkedWorker->isNot($current)))
        ) {
            throw ValidationException::withMessages([
                'user_id' => 'This account is already linked to another profile.',
            ]);
        }
    }
}
