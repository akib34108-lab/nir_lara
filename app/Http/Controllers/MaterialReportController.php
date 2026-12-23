<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceivedNote;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MaterialConsumption;
use App\Models\MaterialInventory;
use App\Models\MaterialIssue;
use App\Models\Projects;
use App\Models\PurchaseOrder;
use App\Models\StockAdjustment;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\Warehouse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class MaterialReportController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->input('type', 'current-stock');
        $filters = [
            'from' => $request->input('date_from'),
            'to' => $request->input('date_to'),
            'project' => $request->input('project'),
            'material' => $request->input('material'),
            'category' => $request->input('category'),
            'supplier' => $request->input('supplier'),
            'warehouse' => $request->input('warehouse'),
        ];
        $rows = $this->getRows($type, $filters, true);

        $options = [
            'projects' => Projects::orderBy('project_name')->get(),
            'materials' => Material::orderBy('name')->get(),
            'categories' => MaterialCategory::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('company_name')->get(),
            'warehouses' => Warehouse::where('status', 1)->orderBy('name')->get(),
        ];

        return view('material-reports.index', compact('type', 'rows', 'filters', 'options'));
    }

    public function export(Request $request)
    {
        $type = $request->input('type', 'current-stock');
        $filters = $this->filters($request);
        $rows = $this->getRows($type, $filters, false);
        [$columns, $exportRows] = $this->exportData($type, $rows);
        $format = $request->string('format')->lower()->value();
        $filename = str_replace('_', '-', $type).'-'.now()->format('Y-m-d');
        $extension = $format === 'xlsx' ? 'xls' : 'csv';

        return response()->streamDownload(function () use ($columns, $exportRows, $format) {
            $output = fopen('php://output', 'w');
            if ($format === 'xlsx') {
                fwrite($output, '<table border="1"><thead><tr>');
                foreach ($columns as $label) {
                    fwrite($output, '<th>'.e($label).'</th>');
                }
                fwrite($output, '</tr></thead><tbody>');
                foreach ($exportRows as $row) {
                    fwrite($output, '<tr>');
                    foreach (array_keys($columns) as $key) {
                        fwrite($output, '<td>'.e((string) ($row[$key] ?? '')).'</td>');
                    }
                    fwrite($output, '</tr>');
                }
                fwrite($output, '</tbody></table>');
            } else {
                fputs($output, "\xEF\xBB\xBF");
                fputcsv($output, array_values($columns));
                foreach ($exportRows as $row) {
                    fputcsv($output, array_map(fn ($key) => $row[$key] ?? '', array_keys($columns)));
                }
            }
            fclose($output);
        }, $filename.'.'.$extension, [
            'Content-Type' => $format === 'xlsx' ? 'application/vnd.ms-excel' : 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.'.$extension.'"',
        ]);
    }

    public function pdf(Request $request)
    {
        $type = $request->input('type', 'current-stock');
        $filters = $this->filters($request);
        $rows = $this->getRows($type, $filters, false);
        [$columns, $exportRows] = $this->exportData($type, $rows);
        $title = 'Material Report - '.str_replace('-', ' ', ucwords($type));

        return Pdf::loadView('reports.pdf', [
            'title' => $title,
            'filters' => $filters,
            'columns' => $columns,
            'rows' => $exportRows,
        ])->setPaper('a4', 'landscape')->download(str_replace('_', '-', $type).'-'.now()->format('Y-m-d').'.pdf');
    }

    public function print(Request $request)
    {
        $type = $request->input('type', 'current-stock');
        $filters = $this->filters($request);
        $rows = $this->getRows($type, $filters, false);
        [$columns, $exportRows] = $this->exportData($type, $rows);
        $title = 'Material Report - '.str_replace('-', ' ', ucwords($type));

        return view('reports.print', compact('title', 'filters', 'columns', 'exportRows'));
    }

    private function filters(Request $request): array
    {
        return [
            'from' => $request->input('date_from'),
            'to' => $request->input('date_to'),
            'project' => $request->input('project'),
            'material' => $request->input('material'),
            'category' => $request->input('category'),
            'supplier' => $request->input('supplier'),
            'warehouse' => $request->input('warehouse'),
        ];
    }

    private function getRows(string $type, array $filters, bool $paginate)
    {
        if ($type === 'current-stock') {
            $query = MaterialInventory::with(['material.category', 'warehouse'])
                ->when($filters['warehouse'], fn ($q) => $q->where('warehouse_id', $filters['warehouse']))
                ->when($filters['material'], fn ($q) => $q->where('material_id', $filters['material']))
                ->when($filters['category'], fn ($q) => $q->whereHas('material', fn ($mq) => $mq->where('category_id', $filters['category'])));
            return $paginate ? $query->paginate(20)->withQueryString() : $query->get();
        }
        if ($type === 'low-stock') {
            return MaterialInventory::with(['material.category', 'warehouse'])->get()
                ->filter(fn ($inventory) => (float) $inventory->quantity - (float) $inventory->reserved_quantity <= (float) $inventory->material->minimum_stock_level);
        }
        if ($type === 'purchase-history') {
            $query = PurchaseOrder::with(['supplier', 'purchaseRequest.project', 'items.material'])
                ->when($filters['supplier'], fn ($q) => $q->where('supplier_id', $filters['supplier']))
                ->when($filters['from'], fn ($q) => $q->whereDate('order_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('order_date', '<=', $filters['to']));
            return $paginate ? $query->latest()->paginate(20)->withQueryString() : $query->latest()->get();
        }
        if ($type === 'receiving') {
            $query = GoodsReceivedNote::with(['purchaseOrder', 'warehouse', 'items.material'])
                ->when($filters['warehouse'], fn ($q) => $q->where('warehouse_id', $filters['warehouse']))
                ->when($filters['from'], fn ($q) => $q->whereDate('received_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('received_date', '<=', $filters['to']));
            return $paginate ? $query->latest()->paginate(20)->withQueryString() : $query->latest()->get();
        }
        if ($type === 'issues') {
            $query = MaterialIssue::with(['project', 'warehouse', 'items.material'])
                ->when($filters['project'], fn ($q) => $q->where('project_id', $filters['project']))
                ->when($filters['warehouse'], fn ($q) => $q->where('warehouse_id', $filters['warehouse']))
                ->when($filters['from'], fn ($q) => $q->whereDate('issue_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('issue_date', '<=', $filters['to']));
            return $paginate ? $query->latest()->paginate(20)->withQueryString() : $query->latest()->get();
        }
        if ($type === 'consumption') {
            $query = MaterialConsumption::with(['project', 'warehouse', 'material'])
                ->when($filters['project'], fn ($q) => $q->where('project_id', $filters['project']))
                ->when($filters['material'], fn ($q) => $q->where('material_id', $filters['material']))
                ->when($filters['warehouse'], fn ($q) => $q->where('warehouse_id', $filters['warehouse']))
                ->when($filters['from'], fn ($q) => $q->whereDate('consumption_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('consumption_date', '<=', $filters['to']));
            return $paginate ? $query->latest()->paginate(20)->withQueryString() : $query->latest()->get();
        }
        if ($type === 'transfers') {
            $query = StockTransfer::with(['sourceWarehouse', 'destinationWarehouse', 'items.material'])
                ->when($filters['warehouse'], fn ($q) => $q->where(fn ($w) => $w->where('source_warehouse_id', $filters['warehouse'])->orWhere('destination_warehouse_id', $filters['warehouse'])))
                ->when($filters['from'], fn ($q) => $q->whereDate('transfer_date', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('transfer_date', '<=', $filters['to']));
            return $paginate ? $query->latest()->paginate(20)->withQueryString() : $query->latest()->get();
        }
        if ($type === 'adjustments') {
            $query = StockAdjustment::with(['warehouse', 'material', 'creator'])
                ->when($filters['warehouse'], fn ($q) => $q->where('warehouse_id', $filters['warehouse']))
                ->when($filters['material'], fn ($q) => $q->where('material_id', $filters['material']))
                ->when($filters['from'], fn ($q) => $q->whereDate('created_at', '>=', $filters['from']))
                ->when($filters['to'], fn ($q) => $q->whereDate('created_at', '<=', $filters['to']));
            return $paginate ? $query->latest()->paginate(20)->withQueryString() : $query->latest()->get();
        }
        $query = Projects::with(['purchaseRequests.purchaseOrders.items.material'])
            ->when($filters['project'], fn ($q) => $q->whereKey($filters['project']));
        return $paginate ? $query->paginate(20)->withQueryString() : $query->get();
    }

    private function exportData(string $type, $rows): array
    {
        if ($type === 'current-stock') {
            $columns = ['material' => 'Material', 'category' => 'Category', 'warehouse' => 'Warehouse', 'available' => 'Available', 'reserved' => 'Reserved', 'minimum' => 'Minimum', 'value' => 'Value'];
            $data = collect($rows)->map(fn ($r) => ['material' => $r->material->name, 'category' => $r->material->category->name, 'warehouse' => $r->warehouse->name, 'available' => number_format($r->quantity-$r->reserved_quantity, 3), 'reserved' => number_format($r->reserved_quantity, 3), 'minimum' => number_format($r->material->minimum_stock_level, 3), 'value' => number_format(($r->quantity-$r->reserved_quantity)*$r->average_cost, 2)]);
        } elseif ($type === 'low-stock') {
            $columns = ['material' => 'Material', 'warehouse' => 'Warehouse', 'available' => 'Available', 'minimum' => 'Minimum'];
            $data = collect($rows)->map(fn ($r) => ['material' => $r->material->name, 'warehouse' => $r->warehouse->name, 'available' => number_format($r->quantity-$r->reserved_quantity, 3), 'minimum' => number_format($r->material->minimum_stock_level, 3)]);
        } elseif ($type === 'purchase-history') {
            $columns = ['po' => 'PO', 'supplier' => 'Supplier', 'date' => 'Date', 'status' => 'Status', 'grand_total' => 'Grand Total'];
            $data = collect($rows)->map(fn ($r) => ['po' => $r->po_number, 'supplier' => $r->supplier->company_name, 'date' => optional($r->order_date)->format('Y-m-d'), 'status' => $r->status, 'grand_total' => number_format($r->grand_total, 2)]);
        } elseif ($type === 'receiving') {
            $columns = ['grn' => 'GRN', 'po' => 'PO', 'warehouse' => 'Warehouse', 'date' => 'Date', 'status' => 'Status'];
            $data = collect($rows)->map(fn ($r) => ['grn' => $r->grn_number, 'po' => $r->purchaseOrder?->po_number ?? '', 'warehouse' => $r->warehouse->name, 'date' => optional($r->received_date)->format('Y-m-d'), 'status' => $r->status]);
        } elseif ($type === 'issues') {
            $columns = ['issue' => 'Issue', 'project' => 'Project', 'warehouse' => 'Warehouse', 'date' => 'Date', 'status' => 'Status'];
            $data = collect($rows)->map(fn ($r) => ['issue' => $r->issue_number, 'project' => $r->project->project_name, 'warehouse' => $r->warehouse->name, 'date' => optional($r->issue_date)->format('Y-m-d'), 'status' => $r->status]);
        } elseif ($type === 'consumption') {
            $columns = ['date' => 'Date', 'project' => 'Project', 'material' => 'Material', 'issued' => 'Issued', 'consumed' => 'Consumed', 'wasted' => 'Wasted', 'remaining' => 'Remaining'];
            $data = collect($rows)->map(fn ($r) => ['date' => optional($r->consumption_date)->format('Y-m-d'), 'project' => $r->project->project_name, 'material' => $r->material->name, 'issued' => number_format($r->issued_quantity, 3), 'consumed' => number_format($r->consumed_quantity, 3), 'wasted' => number_format($r->wasted_quantity, 3), 'remaining' => number_format($r->remaining_quantity, 3)]);
        } elseif ($type === 'transfers') {
            $columns = ['transfer' => 'Transfer', 'source' => 'Source', 'destination' => 'Destination', 'date' => 'Date', 'status' => 'Status'];
            $data = collect($rows)->map(fn ($r) => ['transfer' => $r->transfer_number, 'source' => $r->sourceWarehouse->name, 'destination' => $r->destinationWarehouse->name, 'date' => optional($r->transfer_date)->format('Y-m-d'), 'status' => $r->status]);
        } elseif ($type === 'adjustments') {
            $columns = ['adjustment' => 'Adjustment', 'warehouse' => 'Warehouse', 'material' => 'Material', 'difference' => 'Difference', 'reason' => 'Reason', 'status' => 'Status'];
            $data = collect($rows)->map(fn ($r) => ['adjustment' => $r->adjustment_number, 'warehouse' => $r->warehouse->name, 'material' => $r->material->name, 'difference' => number_format($r->difference, 3), 'reason' => $r->reason, 'status' => $r->status]);
        } else {
            $columns = ['project' => 'Project', 'purchase_requests' => 'Purchase Requests', 'purchase_orders' => 'Purchase Orders', 'material_cost' => 'Material Cost'];
            $data = collect($rows)->map(function ($project) {
                $orders = $project->purchaseRequests->flatMap(fn ($request) => $request->purchaseOrders);
                $cost = $orders->flatMap(fn ($order) => $order->items)->sum('subtotal');
                return ['project' => $project->project_name, 'purchase_requests' => $project->purchaseRequests->count(), 'purchase_orders' => $orders->count(), 'material_cost' => number_format($cost, 2)];
            });
        }
        return [$columns, $data];
    }
}
