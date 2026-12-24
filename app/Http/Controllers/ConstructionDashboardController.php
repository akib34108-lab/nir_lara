<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDay;
use App\Models\Client;
use App\Models\Employee;
use App\Models\ProjectMilestone;
use App\Models\ProjectProgress;
use App\Models\Projects;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\SiteWorker;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class ConstructionDashboardController extends Controller
{
    private const PROJECT_STATUSES = [
        1 => ['label' => 'Planning', 'class' => 'pending'],
        2 => ['label' => 'Pending In Progress', 'class' => 'pending'],
        3 => ['label' => 'Active', 'class' => 'active'],
        4 => ['label' => 'On Hold', 'class' => 'hold'],
        5 => ['label' => 'Completed', 'class' => 'completed'],
        6 => ['label' => 'Cancelled', 'class' => 'hold'],
    ];

    public function index(): View
    {
        session(['dashboard_context' => 'project_manager']);

        $projects = Projects::query();
        $financialProjects = Projects::query()->where('status', '!=', 6);
        $projectBudgets = (string) (clone $financialProjects)->sum('estimated_budget');

        $purchaseOrders = PurchaseOrder::query()
            ->where('status', '!=', 'Cancelled')
            ->whereHas('purchaseRequest', function (Builder $requestQuery): void {
                $requestQuery->whereHas(
                    'project',
                    fn (Builder $projectQuery) => $projectQuery->where('status', '!=', 6)
                );
            });
        $purchaseOrderCommitments = (string) (clone $purchaseOrders)->sum('grand_total');

        $projectBudgetValue = (float) $projectBudgets;
        $purchaseOrderValue = (float) $purchaseOrderCommitments;
        $remainingBudget = $projectBudgetValue - $purchaseOrderValue;
        $budgetUtilization = $projectBudgetValue > 0
            ? round(min(100, max(0, ($purchaseOrderValue / $projectBudgetValue) * 100)), 1)
            : ($purchaseOrderValue > 0 ? 100 : 0);

        $todayAttendance = AttendanceDay::query()
            ->whereDate('work_date', today())
            ->get(['status', 'is_late']);
        $presentCount = $todayAttendance
            ->whereIn('status', ['present', 'half_day', 'in_progress'])
            ->count();
        $absentCount = $todayAttendance->where('status', 'absent')->count();
        $lateCount = $todayAttendance->where('is_late', true)->count();
        $attendanceRate = $todayAttendance->isNotEmpty()
            ? round(($presentCount / $todayAttendance->count()) * 100, 1)
            : 0;

        $progressProjects = (clone $projects)
            ->whereIn('status', [1, 2, 3, 4])
            ->orderByDesc('updated_at')
            ->limit(3)
            ->get();

        $recentProjects = (clone $projects)
            ->with(['client', 'projectManager'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $recentPurchaseRequests = PurchaseRequest::query()
            ->with(['project', 'items.material'])
            ->withCount('items')
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        $openMilestones = ProjectMilestone::query()
            ->with('project')
            ->where('status', '!=', 'completed')
            ->whereHas('project')
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();

        $recentProgress = ProjectProgress::query()
            ->with('project')
            ->whereHas('project')
            ->orderByDesc('created_at')
            ->limit(4)
            ->get();

        $recentOrders = (clone $purchaseOrders)
            ->with(['purchaseRequest.project', 'supplier'])
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $activities = collect();
        foreach ($recentProgress as $progress) {
            $activities->push([
                'sort_date' => $progress->created_at,
                'icon' => 'mdi-progress-check',
                'title' => 'Project progress updated',
                'description' => ($progress->project?->project_name ?? 'A project')
                    .' reached '.(int) $progress->progress_percentage.'% progress.',
                'date' => $progress->created_at?->format('d M Y, h:i A'),
            ]);
        }
        foreach ($recentPurchaseRequests as $request) {
            $activities->push([
                'sort_date' => $request->created_at,
                'icon' => 'mdi-package-variant',
                'title' => 'Purchase request submitted',
                'description' => $request->request_number.' for '
                    .($request->project?->project_name ?? 'a project').'.',
                'date' => $request->created_at?->format('d M Y, h:i A'),
            ]);
        }
        foreach ($recentProjects as $project) {
            $activities->push([
                'sort_date' => $project->created_at,
                'icon' => 'mdi-domain',
                'title' => 'Project added',
                'description' => $project->project_name.' was added to the portfolio.',
                'date' => $project->created_at?->format('d M Y, h:i A'),
            ]);
        }
        foreach ($recentOrders as $order) {
            $activities->push([
                'sort_date' => $order->created_at,
                'icon' => 'mdi-truck-delivery-outline',
                'title' => 'Purchase order recorded',
                'description' => $order->po_number.' for '
                    .($order->purchaseRequest?->project?->project_name ?? 'a project').'.',
                'date' => $order->created_at?->format('d M Y, h:i A'),
            ]);
        }

        $activities = $activities
            ->sortByDesc('sort_date')
            ->take(4)
            ->values();

        $chartYear = now()->year;
        $monthlyProjectBudgets = array_fill(0, 12, 0.0);
        $projectsAddedThisYear = (clone $financialProjects)
            ->whereYear('created_at', $chartYear)
            ->get(['estimated_budget', 'created_at']);
        foreach ($projectsAddedThisYear as $project) {
            $monthIndex = (int) $project->created_at->format('n') - 1;
            $monthlyProjectBudgets[$monthIndex] += (float) $project->estimated_budget;
        }

        $monthlyPurchaseOrders = array_fill(0, 12, 0.0);
        $ordersThisYear = (clone $purchaseOrders)
            ->whereBetween('order_date', [
                now()->startOfYear()->toDateString(),
                now()->endOfYear()->toDateString(),
            ])
            ->get(['grand_total', 'order_date']);
        foreach ($ordersThisYear as $order) {
            $monthIndex = (int) $order->order_date->format('n') - 1;
            $monthlyPurchaseOrders[$monthIndex] += (float) $order->grand_total;
        }

        $purchaseRequestStatusClasses = [
            'Pending' => 'pending',
            'Approved' => 'active',
            'Partially Approved' => 'pending',
            'Rejected' => 'hold',
            'Cancelled' => 'hold',
        ];

        return view('dashboards.project', [
            'activities' => $activities,
            'activeClients' => Client::query()->where('status', 1)->count(),
            'activeEmployees' => Employee::query()->where('status', 'active')->count(),
            'activeProjects' => (clone $projects)->where('status', 3)->count(),
            'activeSiteWorkers' => SiteWorker::query()->where('status', 'active')->count(),
            'activeSuppliers' => Supplier::query()->where('status', 1)->count(),
            'absentCount' => $absentCount,
            'attendanceRate' => $attendanceRate,
            'budgetUtilization' => $budgetUtilization,
            'completedProjects' => (clone $projects)->where('status', 5)->count(),
            'financialChart' => [
                'labels' => collect(range(0, 11))
                    ->map(fn (int $offset) => now()->startOfYear()->addMonths($offset)->format('M'))
                    ->all(),
                'projectBudgets' => array_map(fn (float $amount) => round($amount, 2), $monthlyProjectBudgets),
                'purchaseOrders' => array_map(fn (float $amount) => round($amount, 2), $monthlyPurchaseOrders),
            ],
            'lateCount' => $lateCount,
            'onHoldProjects' => (clone $projects)->where('status', 4)->count(),
            'openMilestones' => $openMilestones,
            'presentCount' => $presentCount,
            'progressProjects' => $progressProjects,
            'projectStatuses' => self::PROJECT_STATUSES,
            'purchaseOrderCommitments' => $purchaseOrderCommitments,
            'recentProjects' => $recentProjects,
            'recentPurchaseRequests' => $recentPurchaseRequests,
            'purchaseRequestStatusClasses' => $purchaseRequestStatusClasses,
            'remainingBudget' => $remainingBudget,
            'totalProjectBudget' => $projectBudgets,
            'totalProjects' => (clone $projects)->count(),
        ]);
    }
}
