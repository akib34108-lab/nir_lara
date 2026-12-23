<?php

namespace App\Http\Controllers;

use App\Models\AttendanceDay;
use App\Models\Employee;
use App\Models\EquipmentAssignment;
use App\Models\EstimateBudget;
use App\Models\InvestmentAgreement;
use App\Models\InvestmentInstallment;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Models\ProjectMilestone;
use App\Models\ProjectProgress;
use App\Models\Projects;
use App\Models\ShareholderPayment;
use App\Models\ShareholderRefund;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    private const REPORTS = [
        'project' => [
            'project-summary' => 'Project Summary',
            'project-milestones' => 'Project Milestones',
            'project-progress' => 'Project Progress',
            'project-equipment' => 'Project Equipment',
        ],
        'hr' => [
            'employee-directory' => 'Employee Directory',
            'attendance' => 'Attendance Report',
            'leave' => 'Leave Report',
            'payroll' => 'Payroll Report',
        ],
        'financial' => [
            'investment-payments' => 'Investment Payments',
            'investment-installments' => 'Investment Installments',
            'refunds' => 'Shareholder Refunds',
            'investment-agreements' => 'Investment Agreements',
            'estimate-budgets' => 'Estimate Budgets',
        ],
        'inventory' => [],
    ];

    public function index(Request $request)
    {
        $category = $this->category($request);
        $type = $this->type($category, $request);
        $filters = [
            'from' => $request->input('date_from'),
            'to' => $request->input('date_to'),
            'project' => $request->input('project'),
        ];

        if ($category === 'inventory') {
            return redirect()->route('material-reports.index', $request->only(['date_from', 'date_to', 'project', 'type']));
        }

        [$columns, $rows] = $this->getReportData($category, $type, $filters);

        return view('reports.index', [
            'category' => $category,
            'type' => $type,
            'reports' => self::REPORTS,
            'filters' => $filters,
            'projects' => Projects::orderBy('project_name')->get(['id', 'project_name']),
            'columns' => $columns,
            'rows' => $rows,
        ]);
    }

    public function export(Request $request)
    {
        $category = $this->category($request);
        if ($category === 'inventory') {
            return redirect()->route('material-reports.export', array_merge($request->query(), ['format' => $request->input('format', 'xlsx')]));
        }
        $type = $this->type($category, $request);
        $filters = [
            'from' => $request->input('date_from'),
            'to' => $request->input('date_to'),
            'project' => $request->input('project'),
        ];
        [$columns, $rows] = $this->getReportData($category, $type, $filters);

        $format = $request->string('format')->lower()->value();
        $filename = str_replace('_', '-', $type).'-'.now()->format('Y-m-d');

        if ($format === 'pdf') {
            abort(404);
        }

        $delimiter = $format === 'xlsx' ? "\t" : ',';
        $extension = $format === 'xlsx' ? 'xls' : 'csv';
        $headers = [
            'Content-Type' => $format === 'xlsx'
                ? 'application/vnd.ms-excel'
                : 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.'.$extension.'"',
        ];

        return response()->streamDownload(function () use ($columns, $rows, $delimiter) {
            $output = fopen('php://output', 'w');
            if ($delimiter === ',') {
                fputs($output, "\xEF\xBB\xBF");
                fputcsv($output, array_keys($columns));
                foreach ($rows as $row) {
                    fputcsv($output, array_map(fn ($key) => $row[$key] ?? '', array_keys($columns)));
                }
            } else {
                fwrite($output, '<table border="1"><thead><tr>');
                foreach ($columns as $label) {
                    fwrite($output, '<th>'.e($label).'</th>');
                }
                fwrite($output, '</tr></thead><tbody>');
                foreach ($rows as $row) {
                    fwrite($output, '<tr>');
                    foreach (array_keys($columns) as $key) {
                        fwrite($output, '<td>'.e((string) ($row[$key] ?? '')).'</td>');
                    }
                    fwrite($output, '</tr>');
                }
                fwrite($output, '</tbody></table>');
            }
            fclose($output);
        }, $filename.'.'.$extension, $headers);
    }

    public function pdf(Request $request)
    {
        $category = $this->category($request);
        if ($category === 'inventory') {
            return redirect()->route('material-reports.pdf', $request->query());
        }
        $type = $this->type($category, $request);
        $filters = [
            'from' => $request->input('date_from'),
            'to' => $request->input('date_to'),
            'project' => $request->input('project'),
        ];
        [$columns, $rows] = $this->getReportData($category, $type, $filters);
        $title = self::REPORTS[$category][$type] ?? 'Report';

        return Pdf::loadView('reports.pdf', compact('title', 'filters', 'columns', 'rows'))
            ->setPaper('a4', 'landscape')
            ->download(str_replace('_', '-', $type).'-'.now()->format('Y-m-d').'.pdf');
    }

    public function print(Request $request)
    {
        $category = $this->category($request);
        if ($category === 'inventory') {
            return redirect()->route('material-reports.print', $request->query());
        }
        $type = $this->type($category, $request);
        $filters = [
            'from' => $request->input('date_from'),
            'to' => $request->input('date_to'),
            'project' => $request->input('project'),
        ];
        [$columns, $rows] = $this->getReportData($category, $type, $filters);
        $title = self::REPORTS[$category][$type] ?? 'Report';

        return view('reports.print', compact('title', 'filters', 'columns', 'rows'));
    }

    private function category(Request $request): string
    {
        $category = $request->string('category')->lower()->value();
        return array_key_exists($category, self::REPORTS) ? $category : 'project';
    }

    private function type(string $category, Request $request): string
    {
        $types = self::REPORTS[$category] ?? [];
        $type = $request->string('type')->value();
        return array_key_exists($type, $types) ? $type : (array_key_first($types) ?: '');
    }

    private function getReportData(string $category, string $type, array $filters): array
    {
        if ($category === 'project') {
            return $this->projectReport($type, $filters);
        }
        if ($category === 'hr') {
            return $this->hrReport($type, $filters);
        }
        return $this->financialReport($type, $filters);
    }

    private function projectReport(string $type, array $filters): array
    {
        if ($type === 'project-milestones') {
            $rows = ProjectMilestone::with('project')
                ->when($filters['project'], fn ($q) => $q->where('project_id', $filters['project']))
                ->when($filters['from'], fn ($q) => $q->whereDate('completed_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('completed_date', '<=', $filters['to']))
                ->latest()->get()
                ->map(fn ($r) => [
                    'project' => $r->project?->project_name ?? 'N/A',
                    'milestone' => $r->milestone_name,
                    'percentage' => number_format((float) $r->percentage, 2).'%',
                    'status' => $r->status,
                    'completed_date' => $r->completed_date ? date('Y-m-d', strtotime($r->completed_date)) : '',
                ]);
            return [['project' => 'Project', 'milestone' => 'Milestone', 'percentage' => 'Percentage', 'status' => 'Status', 'completed_date' => 'Completed Date'], $rows];
        }

        if ($type === 'project-progress') {
            $rows = ProjectProgress::with('project')
                ->when($filters['project'], fn ($q) => $q->where('project_id', $filters['project']))
                ->when($filters['from'], fn ($q) => $q->whereDate('progress_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('progress_date', '<=', $filters['to']))
                ->latest('progress_date')->get()
                ->map(fn ($r) => [
                    'project' => $r->project?->project_name ?? 'N/A',
                    'date' => $r->progress_date,
                    'progress' => number_format((float) $r->progress_percentage, 2).'%',
                    'remarks' => $r->remarks,
                ]);
            return [['project' => 'Project', 'date' => 'Date', 'progress' => 'Progress', 'remarks' => 'Remarks'], $rows];
        }

        if ($type === 'project-equipment') {
            $rows = EquipmentAssignment::with(['equipment', 'project', 'responsibleEmployee'])
                ->when($filters['project'], fn ($q) => $q->where('project_id', $filters['project']))
                ->when($filters['from'], fn ($q) => $q->whereDate('assigned_on', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('assigned_on', '<=', $filters['to']))
                ->latest('assigned_on')->get()
                ->map(fn ($r) => [
                    'project' => $r->project?->project_name ?? 'N/A',
                    'equipment' => $r->equipment?->name ?? 'N/A',
                    'employee' => $r->responsibleEmployee ? trim($r->responsibleEmployee->first_name.' '.$r->responsibleEmployee->last_name) : 'N/A',
                    'assigned_on' => optional($r->assigned_on)->format('Y-m-d'),
                    'status' => $r->status,
                ]);
            return [['project' => 'Project', 'equipment' => 'Equipment', 'employee' => 'Responsible Employee', 'assigned_on' => 'Assigned On', 'status' => 'Status'], $rows];
        }

        $rows = Projects::with(['progressHistory', 'milestones'])
            ->when($filters['project'], fn ($q) => $q->whereKey($filters['project']))
            ->when($filters['from'], fn ($q) => $q->whereDate('start_date', '>=', $filters['from']))
            ->when($filters['to'], fn ($q) => $q->whereDate('start_date', '<=', $filters['to']))
            ->orderBy('project_name')->get()
            ->map(fn ($r) => [
                'code' => $r->project_code,
                'project' => $r->project_name,
                'start_date' => $r->start_date,
                'end_date' => $r->expected_end_date,
                'budget' => number_format((float) $r->estimated_budget, 2),
                'progress' => number_format((float) $r->progress, 2).'%',
                'status' => $r->status,
            ]);
        return [['code' => 'Code', 'project' => 'Project', 'start_date' => 'Start Date', 'end_date' => 'Expected End', 'budget' => 'Estimated Budget', 'progress' => 'Progress', 'status' => 'Status'], $rows];
    }

    private function hrReport(string $type, array $filters): array
    {
        if ($type === 'attendance') {
            $rows = AttendanceDay::with(['employee', 'worker', 'sessions.project'])
                ->when($filters['from'], fn ($q) => $q->whereDate('work_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('work_date', '<=', $filters['to']))
                ->when($filters['project'], fn ($q) => $q->whereHas('sessions', fn ($s) => $s->where('project_id', $filters['project'])))
                ->latest('work_date')->get()
                ->map(function ($r) {
                    $person = $r->employee ? trim($r->employee->first_name.' '.$r->employee->last_name) : ($r->worker?->name ?? 'N/A');
                    $projectNames = $r->sessions->pluck('project.project_name')->filter()->unique()->implode(', ');
                    return ['date' => optional($r->work_date)->format('Y-m-d'), 'person' => $person, 'project' => $projectNames ?: 'N/A', 'status' => $r->status, 'worked_minutes' => $r->worked_minutes, 'overtime_minutes' => $r->overtime_minutes];
                });
            return [['date' => 'Date', 'person' => 'Employee / Worker', 'project' => 'Project', 'status' => 'Status', 'worked_minutes' => 'Worked Minutes', 'overtime_minutes' => 'Overtime Minutes'], $rows];
        }

        if ($type === 'leave') {
            $rows = LeaveRequest::with(['employee', 'leaveType'])
                ->when($filters['from'], fn ($q) => $q->whereDate('starts_on', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('ends_on', '<=', $filters['to']))
                ->when($filters['project'], fn ($q) => $q->whereHas('employee.assignments', fn ($a) => $a->where('project_id', $filters['project'])))
                ->latest()->get()
                ->map(fn ($r) => [
                    'employee' => $r->employee ? trim($r->employee->first_name.' '.$r->employee->last_name) : 'N/A',
                    'leave_type' => $r->leaveType?->name ?? 'N/A',
                    'from' => optional($r->starts_on)->format('Y-m-d'),
                    'to' => optional($r->ends_on)->format('Y-m-d'),
                    'days' => $r->requested_days,
                    'status' => $r->status,
                ]);
            return [['employee' => 'Employee', 'leave_type' => 'Leave Type', 'from' => 'Start Date', 'to' => 'End Date', 'days' => 'Days', 'status' => 'Status'], $rows];
        }

        if ($type === 'payroll') {
            $rows = PayrollRun::with(['lines.employee'])
                ->latest('period_year')->latest('period_month')->get()
                ->flatMap(fn ($run) => $run->lines
                    ->filter(function ($line) use ($run, $filters) {
                        $period = sprintf('%04d-%02d', $run->period_year, $run->period_month);
                        if ($filters['from'] && substr((string) $filters['from'], 0, 7) > $period) {
                            return false;
                        }
                        if ($filters['to'] && substr((string) $filters['to'], 0, 7) < $period) {
                            return false;
                        }
                        return true;
                    })
                    ->when($filters['project'], fn ($lines) => $lines->filter(fn ($line) => $line->employee && $line->employee->assignments()->where('project_id', $filters['project'])->exists()))
                    ->map(fn ($line) => [
                        'period' => $run->period_year.'-'.$run->period_month,
                        'employee' => $line->employee ? trim($line->employee->first_name.' '.$line->employee->last_name) : 'N/A',
                        'base_salary' => number_format((float) $line->base_salary, 2),
                        'overtime' => number_format((float) $line->overtime_amount, 2),
                        'deductions' => number_format((float) $line->deductions, 2),
                        'net_amount' => number_format((float) $line->net_amount, 2),
                        'status' => $run->status,
                    ]));
            return [['period' => 'Period', 'employee' => 'Employee', 'base_salary' => 'Base Salary', 'overtime' => 'Overtime', 'deductions' => 'Deductions', 'net_amount' => 'Net Amount', 'status' => 'Status'], $rows];
        }

        $rows = Employee::with(['department', 'designation'])
            ->when($filters['from'], fn ($q) => $q->whereDate('joining_date', '>=', $filters['from']))
            ->when($filters['to'], fn ($q) => $q->whereDate('joining_date', '<=', $filters['to']))
            ->when($filters['project'], fn ($q) => $q->whereHas('assignments', fn ($a) => $a->where('project_id', $filters['project'])))
            ->orderBy('employee_code')->get()
            ->map(fn ($r) => [
                'code' => $r->employee_code,
                'name' => trim($r->first_name.' '.$r->last_name),
                'department' => $r->department?->name,
                'designation' => $r->designation?->name,
                'joining_date' => optional($r->joining_date)->format('Y-m-d'),
                'employment_type' => $r->employment_type,
                'status' => $r->status,
            ]);
        return [['code' => 'Employee Code', 'name' => 'Name', 'department' => 'Department', 'designation' => 'Designation', 'joining_date' => 'Joining Date', 'employment_type' => 'Employment Type', 'status' => 'Status'], $rows];
    }

    private function financialReport(string $type, array $filters): array
    {
        if ($type === 'investment-payments') {
            $rows = ShareholderPayment::with(['shareholder', 'agreement'])
                ->when($filters['from'], fn ($q) => $q->whereDate('payment_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('payment_date', '<=', $filters['to']))
                ->latest('payment_date')->get()
                ->map(fn ($r) => ['reference' => $r->payment_reference, 'date' => optional($r->payment_date)->format('Y-m-d'), 'shareholder' => $r->shareholder?->name ?? 'N/A', 'agreement' => $r->agreement?->agreement_no ?? 'N/A', 'amount' => number_format((float) $r->amount, 2), 'method' => $r->payment_method]);
            return [['reference' => 'Reference', 'date' => 'Date', 'shareholder' => 'Shareholder', 'agreement' => 'Agreement', 'amount' => 'Amount', 'method' => 'Method'], $rows];
        }

        if ($type === 'investment-installments') {
            $rows = InvestmentInstallment::with(['agreement.shareholder'])
                ->when($filters['from'], fn ($q) => $q->whereDate('due_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('due_date', '<=', $filters['to']))
                ->orderBy('due_date')->get()
                ->map(fn ($r) => ['agreement' => $r->agreement?->agreement_no ?? 'N/A', 'shareholder' => $r->agreement?->shareholder?->name ?? 'N/A', 'installment' => $r->installment_no, 'due_date' => optional($r->due_date)->format('Y-m-d'), 'amount' => number_format((float) $r->amount, 2), 'paid' => number_format((float) $r->paidAmount(), 2), 'status' => $r->status]);
            return [['agreement' => 'Agreement', 'shareholder' => 'Shareholder', 'installment' => 'Installment', 'due_date' => 'Due Date', 'amount' => 'Amount', 'paid' => 'Paid', 'status' => 'Status'], $rows];
        }

        if ($type === 'refunds') {
            $rows = ShareholderRefund::with(['shareholder', 'agreement'])
                ->when($filters['from'], fn ($q) => $q->whereDate('refund_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('refund_date', '<=', $filters['to']))
                ->latest('refund_date')->get()
                ->map(fn ($r) => ['reference' => $r->refund_reference, 'date' => optional($r->refund_date)->format('Y-m-d'), 'shareholder' => $r->shareholder?->name ?? 'N/A', 'agreement' => $r->agreement?->agreement_no ?? 'N/A', 'amount' => number_format((float) $r->amount, 2), 'method' => $r->refund_method, 'status' => $r->status]);
            return [['reference' => 'Reference', 'date' => 'Date', 'shareholder' => 'Shareholder', 'agreement' => 'Agreement', 'amount' => 'Amount', 'method' => 'Method', 'status' => 'Status'], $rows];
        }

        if ($type === 'estimate-budgets') {
            $rows = EstimateBudget::with('site')
                ->when($filters['from'], fn ($q) => $q->whereDate('created_at', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('created_at', '<=', $filters['to']))
                ->latest()->get()
                ->map(fn ($r) => ['site' => $r->site?->name ?? 'N/A', 'allocated' => number_format($r->totalAllocatedAmount(), 2), 'budget' => number_format((float) ($r->site?->estimated_project_budget ?? 0), 2), 'remaining' => number_format($r->remainingAmount(), 2), 'created_at' => optional($r->created_at)->format('Y-m-d')]);
            return [['site' => 'Site', 'allocated' => 'Allocated', 'budget' => 'Budget', 'remaining' => 'Remaining', 'created_at' => 'Created Date'], $rows];
        }

        $rows = InvestmentAgreement::with(['shareholder', 'allocationSite'])
            ->when($filters['from'], fn ($q) => $q->whereDate('agreement_date', '>=', $filters['from']))
            ->when($filters['to'], fn ($q) => $q->whereDate('agreement_date', '<=', $filters['to']))
            ->latest('agreement_date')->get()
            ->map(fn ($r) => ['agreement' => $r->agreement_no, 'date' => optional($r->agreement_date)->format('Y-m-d'), 'shareholder' => $r->shareholder?->name ?? 'N/A', 'site' => $r->allocationSite?->name ?? 'N/A', 'total' => number_format((float) $r->total_amount, 2), 'down_payment' => number_format((float) $r->down_payment, 2), 'status' => $r->status]);
        return [['agreement' => 'Agreement', 'date' => 'Date', 'shareholder' => 'Shareholder', 'site' => 'Site', 'total' => 'Total', 'down_payment' => 'Down Payment', 'status' => 'Status'], $rows];
    }
}
