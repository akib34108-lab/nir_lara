<?php

use App\Http\Controllers\SitesController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ConstructionDashboardController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\BuildingAmenityController;
use App\Http\Controllers\FloorController;
use App\Http\Controllers\AmenityController;
use App\Http\Controllers\FloorPlanController;
use App\Http\Controllers\ExternalPropertyController;
use App\Http\Controllers\EstimateBudgetController;
use App\Http\Controllers\ShareHoldersController;
use App\Http\Controllers\InvestmentAgreementController;
use App\Http\Controllers\ShareholderPaymentController;
use App\Http\Controllers\ShareholderPaymentReceiptController;
use App\Http\Controllers\ShareholderRefundController;
use App\Http\Controllers\ShareholderDashboardController;
use App\Http\Controllers\SystemDashboardController;
use App\Http\Controllers\SystemActivityLogController;
use App\Http\Controllers\UserNotificationController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\SiteMilestoneController;
use App\Http\Controllers\InvestmentInstallmentController;
use App\Http\Controllers\GoodsReceivedNoteController;
use App\Http\Controllers\MaterialCategoryController;
use App\Http\Controllers\MaterialConsumptionController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MaterialInspectionController;
use App\Http\Controllers\MaterialInventoryController;
use App\Http\Controllers\MaterialIssueController;
use App\Http\Controllers\MaterialReportController;
use App\Http\Controllers\MaterialReturnController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\CompanyHolidayController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\EmployeeAssignmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeDocumentController;
use App\Http\Controllers\EquipmentAssignmentController;
use App\Http\Controllers\EquipmentCategoryController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\EquipmentFuelController;
use App\Http\Controllers\EquipmentMaintenanceController;
use App\Http\Controllers\EquipmentUsageHistoryController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProjectMilestoneController;
use App\Http\Controllers\ProjectProgressController;
use App\Http\Controllers\ProjectsController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PurchaseRequestController;
use App\Http\Controllers\RecruitmentController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SafetyTrainingController;
use App\Http\Controllers\SiteManagerAssignmentController;
use App\Http\Controllers\SiteWorkerController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\UserListController;
use App\Http\Controllers\WorkScheduleController;
use App\Http\Controllers\ContactInquiryController;
use App\Models\JobApplication;
use App\Models\JobInterview;
use App\Models\JobVacancy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes();

Route::middleware(['auth'])->group(function () {

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/search', [GlobalSearchController::class, 'index'])->name('global-search.index');
    Route::get('/notifications', [UserNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [UserNotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');
    Route::delete('/notifications', [UserNotificationController::class, 'destroyAll'])
        ->name('notifications.destroy-all');
    Route::post('/notifications/{notification}/read', [UserNotificationController::class, 'markAsRead'])
        ->name('notifications.read');
    Route::post('/notifications/{notification}/open', [UserNotificationController::class, 'open'])
        ->name('notifications.open');
    Route::delete('/notifications/{notification}', [UserNotificationController::class, 'destroy'])
        ->name('notifications.destroy');

    // Dashboard
    Route::get('/', function (
        ShareholderDashboardController $shareholderDashboard,
        ConstructionDashboardController $constructionDashboard,
        SystemDashboardController $systemDashboard
    ) {
    if (auth()->user()->can('central-view')) {
        session(['dashboard_context' => 'admin']);
        return view('dashboards.admin');
    } elseif (auth()->user()->can('projects-list')) {
        return $constructionDashboard->index();
    } elseif (auth()->user()->can('employees-list')) {
        session(['dashboard_context' => 'human_resource']);
        $recruitmentSummary = null;
        if (auth()->user()->can('recruitment-list')) {
            $recruitmentSummary = [
                'published_vacancies' => JobVacancy::where('status', 'published')->count(),
                'application_total' => JobApplication::count(),
                'interview_total' => JobInterview::count(),
                'application_statuses' => JobApplication::query()
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status'),
            ];
        }

        return view('dashboards.hr', compact('recruitmentSummary'));
    } elseif (auth()->user()->can('sites-list')) {
        return $shareholderDashboard->index();
    } elseif (auth()->user()->can('users-list')) {
        return $systemDashboard->index();
    } else {
        abort(403, 'Unauthorized Access');
    }
    })->middleware('auth')->name('home');

    Route::get('/cms', [ConstructionDashboardController::class, 'index'])
        ->middleware('permission:projects-list')
        ->name('projects');

    Route::get('/shms', [ShareholderDashboardController::class, 'index'])
        ->middleware('permission:sites-list')
        ->name('shareholder');

    Route::get('/system', [SystemDashboardController::class, 'index'])
        ->middleware('permission:users-list')
        ->name('system');

    Route::get('/system/activity-logs', [SystemActivityLogController::class, 'index'])
        ->middleware('permission:activity-log-list')
        ->name('system.activity-logs.index');

    Route::resource('sites', SitesController::class)
        ->middlewareFor('index', 'permission:sites-list')
        ->middlewareFor(['create', 'store'], 'permission:sites-create')
        ->middlewareFor('show', 'permission:sites-view|projects-view')
        ->middlewareFor(['edit', 'update'], 'permission:sites-edit')
        ->middlewareFor('destroy', 'permission:sites-delete');

    Route::resource('buildings', BuildingController::class)
        ->middlewareFor('index', 'permission:buildings-list')
        ->middlewareFor(['create', 'store'], 'permission:buildings-create')
        ->middlewareFor('show', 'permission:buildings-view')
        ->middlewareFor(['edit', 'update'], 'permission:buildings-edit')
        ->middlewareFor('destroy', 'permission:buildings-delete');

    Route::get('floors', [FloorController::class, 'index'])
        ->middleware('permission:floors-list')
        ->name('floors.index');

    Route::resource('buildings.floors', FloorController::class)
        ->except(['index'])
        ->shallow()
        ->middlewareFor(['create', 'store'], 'permission:floors-create')
        ->middlewareFor('show', 'permission:floors-view')
        ->middlewareFor(['edit', 'update'], 'permission:floors-edit')
        ->middlewareFor('destroy', 'permission:floors-delete');

    Route::resource('amenities', AmenityController::class)
        ->middlewareFor('index', 'permission:amenities-list')
        ->middlewareFor(['create', 'store'], 'permission:amenities-create')
        ->middlewareFor('show', 'permission:amenities-view')
        ->middlewareFor(['edit', 'update'], 'permission:amenities-edit')
        ->middlewareFor('destroy', 'permission:amenities-delete');

    Route::resource('contact-inquiries', ContactInquiryController::class)
        ->only(['index', 'show', 'update', 'destroy'])
        ->parameters(['contact-inquiries' => 'contactInquiry'])
        ->middlewareFor('index', 'permission:contact-inquiries-list')
        ->middlewareFor('show', 'permission:contact-inquiries-view')
        ->middlewareFor('update', 'permission:contact-inquiries-edit')
        ->middlewareFor('destroy', 'permission:contact-inquiries-delete');
    Route::post('contact-inquiries/{contactInquiry}/reply', [ContactInquiryController::class, 'reply'])
        ->middleware('permission:contact-inquiries-edit')
        ->name('contact-inquiries.reply');

    Route::post('buildings/{building}/amenities', [BuildingAmenityController::class, 'store'])
        ->middleware('permission:buildings-edit')
        ->name('buildings.amenities.store');
    Route::put('buildings/{building}/amenities/{amenity}', [BuildingAmenityController::class, 'update'])
        ->middleware('permission:buildings-edit')
        ->name('buildings.amenities.update');
    Route::delete('buildings/{building}/amenities/{amenity}', [BuildingAmenityController::class, 'destroy'])
        ->middleware('permission:buildings-edit')
        ->name('buildings.amenities.destroy');

    Route::get('floor-plans', [FloorPlanController::class, 'index'])
        ->middleware('permission:floor-plans-list')
        ->name('floor-plans.index');
    Route::get('floor-plans/create', [FloorPlanController::class, 'create'])
        ->middleware('permission:floor-plans-create')
        ->name('floor-plans.create');
    Route::post('floor-plans', [FloorPlanController::class, 'store'])
        ->middleware('permission:floor-plans-create')
        ->name('floor-plans.store');
    Route::get('floor-plans/{floorPlan}', [FloorPlanController::class, 'show'])
        ->middleware('permission:floor-plans-view')
        ->name('floor-plans.show');
    Route::get('floor-plans/{floorPlan}/preview', [FloorPlanController::class, 'preview'])
        ->middleware('permission:floor-plans-view')
        ->name('floor-plans.preview');
    Route::get('floor-plans/{floorPlan}/download', [FloorPlanController::class, 'download'])
        ->middleware('permission:floor-plans-view')
        ->name('floor-plans.download');
    Route::get('floor-plans/{floorPlan}/edit', [FloorPlanController::class, 'edit'])
        ->middleware('permission:floor-plans-edit')
        ->name('floor-plans.edit');
    Route::put('floor-plans/{floorPlan}', [FloorPlanController::class, 'update'])
        ->middleware('permission:floor-plans-edit')
        ->name('floor-plans.update');
    Route::delete('floor-plans/{floorPlan}', [FloorPlanController::class, 'destroy'])
        ->middleware('permission:floor-plans-delete')
        ->name('floor-plans.destroy');

    Route::resource('external-properties', ExternalPropertyController::class)
    ->middlewareFor('index', 'permission:externalproperty-view')
    ->middlewareFor(['create', 'store'], 'permission:externalproperty-create')
    ->middlewareFor('show', 'permission:externalproperty-view')
    ->middlewareFor(['edit', 'update'], 'permission:externalproperty-edit')
    ->middlewareFor('destroy', 'permission:externalproperty-delete');

    Route::post('estimate-budgets/categories', [EstimateBudgetController::class, 'storeCategory'])
        ->middleware('permission:estimate-budget-create')
        ->name('estimate-budgets.categories.store');
    Route::resource('estimate-budgets', EstimateBudgetController::class)
        ->middlewareFor(['index', 'show'], 'permission:estimate-budget-list')
        ->middlewareFor(['create', 'store'], 'permission:estimate-budget-create')
        ->middlewareFor(['edit', 'update'], 'permission:estimate-budget-edit')
        ->middlewareFor('destroy', 'permission:estimate-budget-delete');

    Route::resource('share-holders', ShareHoldersController::class)
    ->middlewareFor('index', 'permission:shareholder-view')
    ->middlewareFor(['create', 'store'], 'permission:shareholder-create')
    ->middlewareFor('show', 'permission:shareholder-view')
    ->middlewareFor(['edit', 'update'], 'permission:shareholder-edit')
    ->middlewareFor('destroy', 'permission:shareholder-delete');

    Route::get('investment-agreements/allocation/{flat}', [InvestmentAgreementController::class, 'allocation'])
        ->middleware('permission:investmentagreement-create')
        ->name('investment-agreements.allocation');
    Route::resource('investment-agreements', InvestmentAgreementController::class)
        ->middlewareFor('index', 'permission:investmentagreement-view')
        ->middlewareFor(['create', 'store'], 'permission:investmentagreement-create')
        ->middlewareFor('show', 'permission:investmentagreement-view')
        ->middlewareFor(['edit', 'update'], 'permission:investmentagreement-edit')
        ->middlewareFor('destroy', 'permission:investmentagreement-delete');

    Route::resource('investment-installments', InvestmentInstallmentController::class)
        ->middlewareFor('index', 'permission:investmentinstallment-view')
        ->middlewareFor(['create', 'store'], 'permission:investmentinstallment-create')
        ->middlewareFor('show', 'permission:investmentinstallment-view')
        ->middlewareFor(['edit', 'update'], 'permission:investmentinstallment-edit')
        ->middlewareFor('destroy', 'permission:investmentinstallment-delete');

    Route::resource('shareholder-payments', ShareholderPaymentController::class)
        ->middlewareFor('index', 'permission:shareholderpayment-view')
        ->middlewareFor(['create', 'store'], 'permission:shareholderpayment-create')
        ->middlewareFor('show', 'permission:shareholderpayment-view')
        ->middlewareFor(['edit', 'update'], 'permission:shareholderpayment-edit')
        ->middlewareFor('destroy', 'permission:shareholderpayment-delete');

    Route::get('payment-receipts', [ShareholderPaymentReceiptController::class, 'index'])
        ->middleware('permission:paymentreceipt-view')
        ->name('payment-receipts.index');
    Route::post('shareholder-payments/{shareholderPayment}/receipts', [ShareholderPaymentReceiptController::class, 'store'])
        ->middleware('permission:paymentreceipt-create')
        ->name('payment-receipts.store');
    Route::get('payment-receipts/{paymentReceipt}', [ShareholderPaymentReceiptController::class, 'show'])
        ->middleware('permission:paymentreceipt-view')
        ->name('payment-receipts.show');
    Route::get('payment-receipts/{paymentReceipt}/print', [ShareholderPaymentReceiptController::class, 'print'])
        ->middleware('permission:paymentreceipt-view')
        ->name('payment-receipts.print');

    Route::resource('shareholder-refunds', ShareholderRefundController::class)
        ->except(['destroy'])
        ->middlewareFor('index', 'permission:refund-view')
        ->middlewareFor(['create', 'store'], 'permission:refund-create')
        ->middlewareFor('show', 'permission:refund-view')
        ->middlewareFor(['edit', 'update'], 'permission:refund-edit');
    Route::patch('shareholder-refunds/{shareholderRefund}/cancel', [ShareholderRefundController::class, 'cancel'])
        ->middleware('permission:refund-edit')
        ->name('shareholder-refunds.cancel');

    Route::resource('clients', ClientController::class)
        ->middlewareFor('index', 'permission:clients-list')
        ->middlewareFor(['create', 'store'], 'permission:clients-create')
        ->middlewareFor('show', 'permission:clients-view')
        ->middlewareFor(['edit', 'update'], 'permission:clients-edit')
        ->middlewareFor('destroy', 'permission:clients-delete');

    Route::resource('users-list', UserListController::class)
        ->middlewareFor('index', 'permission:users-list');
    Route::put('users-list/{user}/role', [UserListController::class, 'assignRole'])
        ->middleware('permission:users-edit')
        ->name('users-list.assignRole');

    Route::resource('roles', RoleController::class)
        ->middlewareFor('index', 'permission:roles-list')
        ->middlewareFor(['create', 'store'], 'permission:roles-create')
        ->middlewareFor('show', 'permission:roles-view')
        ->middlewareFor(['edit', 'update'], 'permission:roles-edit')
        ->middlewareFor('destroy', 'permission:roles-delete');

    Route::resource('permissions', PermissionController::class)
        ->except(['create', 'edit', 'show'])
        ->middlewareFor('index', 'permission:permissions-list')
        ->middlewareFor('store', 'permission:permissions-create')
        ->middlewareFor('update', 'permission:permissions-edit')
        ->middlewareFor('destroy', 'permission:permissions-delete');

    Route::resource('projects', ProjectsController::class)
        ->middlewareFor('index', 'permission:projects-list')
        ->middlewareFor(['create', 'store'], 'permission:projects-create')
        ->middlewareFor('show', 'permission:projects-view')
        ->middlewareFor(['edit', 'update'], 'permission:projects-edit')
        ->middlewareFor('destroy', 'permission:projects-delete');

    Route::resource('equipment', EquipmentController::class)
        ->middlewareFor('index', 'permission:equipment-list')
        ->middlewareFor(['create', 'store'], 'permission:equipment-create')
        ->middlewareFor('show', 'permission:equipment-view')
        ->middlewareFor(['edit', 'update'], 'permission:equipment-edit')
        ->middlewareFor('destroy', 'permission:equipment-delete');

    Route::resource('equipment-categories', EquipmentCategoryController::class)
        ->middlewareFor('index', 'permission:equipment-category-list')
        ->middlewareFor(['create', 'store'], 'permission:equipment-category-create')
        ->middlewareFor('show', 'permission:equipment-category-list')
        ->middlewareFor(['edit', 'update'], 'permission:equipment-category-edit')
        ->middlewareFor('destroy', 'permission:equipment-category-delete');

    Route::resource('equipment-assignments', EquipmentAssignmentController::class)
        ->middlewareFor('index', 'permission:equipment-assignment-list')
        ->middlewareFor(['create', 'store'], 'permission:equipment-assignment-create')
        ->middlewareFor('show', 'permission:equipment-assignment-list')
        ->middlewareFor(['edit', 'update'], 'permission:equipment-assignment-edit')
        ->middlewareFor('destroy', 'permission:equipment-assignment-delete');
    Route::post('equipment-assignments/{equipment_assignment}/return', [EquipmentAssignmentController::class, 'returnEquipment'])
        ->middleware('permission:equipment-assignment-edit')
        ->name('equipment-assignments.return');

    Route::resource('equipment-maintenance', EquipmentMaintenanceController::class)
        ->middlewareFor('index', 'permission:equipment-maintenance-list')
        ->middlewareFor(['create', 'store'], 'permission:equipment-maintenance-create')
        ->middlewareFor('show', 'permission:equipment-maintenance-list')
        ->middlewareFor(['edit', 'update'], 'permission:equipment-maintenance-edit')
        ->middlewareFor('destroy', 'permission:equipment-maintenance-delete');

    Route::resource('equipment-fuel', EquipmentFuelController::class)
        ->middlewareFor('index', 'permission:equipment-fuel-list')
        ->middlewareFor(['create', 'store'], 'permission:equipment-fuel-create')
        ->middlewareFor('show', 'permission:equipment-fuel-list')
        ->middlewareFor(['edit', 'update'], 'permission:equipment-fuel-edit')
        ->middlewareFor('destroy', 'permission:equipment-fuel-delete');

    Route::resource('equipment-usage-history', EquipmentUsageHistoryController::class)
        ->middlewareFor('index', 'permission:equipment-usage-list')
        ->middlewareFor(['create', 'store'], 'permission:equipment-usage-create')
        ->middlewareFor('show', 'permission:equipment-usage-list')
        ->middlewareFor(['edit', 'update'], 'permission:equipment-usage-edit')
        ->middlewareFor('destroy', 'permission:equipment-usage-delete');

    Route::delete('projects/property-projects/{site}', [ProjectsController::class, 'destroyPropertyProject'])
        ->middleware('permission:projects-delete')
        ->name('projects.property-projects.destroy');

    Route::post('/projects/{project}/progress', [ProjectProgressController::class, 'store'])
        ->name('projects.progress.store')
        ->middleware('permission:projects-edit');

    Route::post('milestones/catalog', [ProjectMilestoneController::class, 'storeCatalog'])
        ->middleware('permission:milestones-create')
        ->name('milestones.catalog.store');

    Route::get('sites/{site}/milestones/create', [SiteMilestoneController::class, 'create'])
        ->middleware('permission:milestones-create')
        ->name('sites.milestones.create');
    Route::post('sites/{site}/milestones', [SiteMilestoneController::class, 'store'])
        ->middleware('permission:milestones-create')
        ->name('sites.milestones.store');
    Route::put('sites/{site}/milestones/{siteMilestone}', [SiteMilestoneController::class, 'update'])
        ->middleware('permission:projects-edit')
        ->name('sites.milestones.update');

    Route::resource('projects.milestones', ProjectMilestoneController::class)
        ->except(['index', 'show'])
        ->middlewareFor('create', 'permission:milestones-create')
        ->middlewareFor('store', 'permission:milestones-create')
        ->middlewareFor('edit', 'permission:milestones-edit')
        ->middlewareFor('update', 'permission:milestones-edit')
        ->middlewareFor('destroy', 'permission:milestones-delete');

    Route::resource('materials', MaterialController::class)
        ->except(['show'])
        ->middlewareFor('index', 'permission:materials-list')
        ->middlewareFor(['create', 'store'], 'permission:materials-create')
        ->middlewareFor(['edit', 'update'], 'permission:materials-edit')
        ->middlewareFor('destroy', 'permission:materials-delete');

    Route::resource('material-categories', MaterialCategoryController::class)
        ->except(['show'])
        ->middlewareFor('index', 'permission:category-list')
        ->middlewareFor(['create', 'store'], 'permission:category-create')
        ->middlewareFor(['edit', 'update'], 'permission:category-edit')
        ->middlewareFor('destroy', 'permission:category-delete');

    Route::resource('suppliers', SupplierController::class)
        ->except(['show'])
        ->middlewareFor('index', 'permission:supplier-list')
        ->middlewareFor(['create', 'store'], 'permission:supplier-create')
        ->middlewareFor(['edit', 'update'], 'permission:supplier-edit')
        ->middlewareFor('destroy', 'permission:supplier-delete');

    Route::resource('purchase-requests', PurchaseRequestController::class)
        ->middlewareFor('index', 'permission:purchase-request-list')
        ->middlewareFor(['create', 'store'], 'permission:purchase-request-create')
        ->middlewareFor('show', 'permission:purchase-request-list')
        ->middlewareFor(['edit', 'update'], 'permission:purchase-request-edit')
        ->middlewareFor('destroy', 'permission:purchase-request-delete');

    Route::post('purchase-requests/{purchase_request}/approve', [PurchaseRequestController::class, 'approve'])
        ->middleware('permission:purchase-request-approve')
        ->name('purchase-requests.approve');
    Route::post('purchase-requests/{purchase_request}/reject', [PurchaseRequestController::class, 'reject'])
        ->middleware('permission:purchase-request-reject')
        ->name('purchase-requests.reject');
    Route::post('purchase-requests/{purchase_request}/cancel', [PurchaseRequestController::class, 'cancel'])
        ->middleware('permission:purchase-request-create')
        ->name('purchase-requests.cancel');

    Route::resource('purchase-orders', PurchaseOrderController::class)
        ->middlewareFor('index', 'permission:purchase-order-list')
        ->middlewareFor(['create', 'store'], 'permission:purchase-order-create')
        ->middlewareFor('show', 'permission:purchase-order-list')
        ->middlewareFor(['edit', 'update'], 'permission:purchase-order-edit')
        ->middlewareFor('destroy', 'permission:purchase-order-delete');
    Route::post('purchase-orders/{purchase_order}/submit-approval', [PurchaseOrderController::class, 'submitApproval'])
        ->middleware('permission:purchase-order-create')
        ->name('purchase-orders.submit-approval');
    Route::post('purchase-orders/{purchase_order}/approve', [PurchaseOrderController::class, 'approve'])
        ->middleware('permission:purchase-order-approve')
        ->name('purchase-orders.approve');
    Route::post('purchase-orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel'])
        ->middleware('permission:purchase-order-edit')
        ->name('purchase-orders.cancel');
    Route::get('purchase-requests/{purchase_request}/purchase-orders/create', [PurchaseOrderController::class, 'createForRequest'])
        ->middleware('permission:purchase-order-create')
        ->name('purchase-requests.purchase-orders.create');
    Route::post('purchase-requests/{purchase_request}/purchase-orders', [PurchaseOrderController::class, 'storeForRequest'])
        ->middleware('permission:purchase-order-create')
        ->name('purchase-requests.purchase-orders.store');

    Route::resource('grns', GoodsReceivedNoteController::class)
        ->except(['edit', 'update'])
        ->middlewareFor('index', 'permission:grn-list')
        ->middlewareFor(['create', 'store'], 'permission:grn-create')
        ->middlewareFor('show', 'permission:grn-list')
        ->middlewareFor('destroy', 'permission:grn-delete');
    Route::post('grns/{grn}/confirm', [GoodsReceivedNoteController::class, 'confirm'])
        ->middleware('permission:grn-confirm')
        ->name('grns.confirm');
    Route::post('warehouses', [GoodsReceivedNoteController::class, 'storeWarehouse'])
        ->middleware('permission:inventory-list')
        ->name('warehouses.store');

    Route::resource('inspections', MaterialInspectionController::class)
        ->only(['index', 'create', 'store'])
        ->middlewareFor('index', 'permission:inspection-list')
        ->middlewareFor(['create', 'store'], 'permission:inspection-create');

    Route::get('inventory', [MaterialInventoryController::class, 'index'])
        ->middleware('permission:inventory-list')
        ->name('inventory.index');
    Route::get('inventory/low-stock', [MaterialInventoryController::class, 'lowStock'])
        ->middleware('permission:inventory-view')
        ->name('inventory.low-stock');
    Route::get('inventory/movements', [MaterialInventoryController::class, 'movements'])
        ->middleware('permission:inventory-view')
        ->name('inventory.movements');
    Route::get('inventory/{inventory}', [MaterialInventoryController::class, 'show'])
        ->middleware('permission:inventory-view')
        ->name('inventory.show');

    Route::resource('material-issues', MaterialIssueController::class)
        ->except(['edit', 'update'])
        ->middlewareFor('index', 'permission:material-issue-list')
        ->middlewareFor(['create', 'store'], 'permission:material-issue-create')
        ->middlewareFor('show', 'permission:material-issue-list')
        ->middlewareFor('destroy', 'permission:material-issue-create');
    Route::post('material-issues/{material_issue}/confirm', [MaterialIssueController::class, 'confirm'])
        ->middleware('permission:material-issue-approve')
        ->name('material-issues.confirm');

    Route::resource('material-returns', MaterialReturnController::class)
        ->except(['edit', 'update'])
        ->middlewareFor('index', 'permission:material-return-list')
        ->middlewareFor(['create', 'store'], 'permission:material-return-create')
        ->middlewareFor('show', 'permission:material-return-list')
        ->middlewareFor('destroy', 'permission:material-return-create');
    Route::post('material-returns/{material_return}/process', [MaterialReturnController::class, 'process'])
        ->middleware('permission:material-return-approve')
        ->name('material-returns.process');

    Route::resource('stock-transfers', StockTransferController::class)
        ->except(['edit', 'update'])
        ->middlewareFor('index', 'permission:stock-transfer-list')
        ->middlewareFor(['create', 'store'], 'permission:stock-transfer-create')
        ->middlewareFor('show', 'permission:stock-transfer-list')
        ->middlewareFor('destroy', 'permission:stock-transfer-create');
    Route::post('stock-transfers/{stock_transfer}/dispatch', [StockTransferController::class, 'dispatch'])
        ->middleware('permission:stock-transfer-approve')
        ->name('stock-transfers.dispatch');
    Route::post('stock-transfers/{stock_transfer}/receive', [StockTransferController::class, 'receive'])
        ->middleware('permission:stock-transfer-receive')
        ->name('stock-transfers.receive');
    Route::post('stock-transfers/{stock_transfer}/cancel', [StockTransferController::class, 'cancel'])
        ->middleware('permission:stock-transfer-approve')
        ->name('stock-transfers.cancel');

    Route::resource('material-consumptions', MaterialConsumptionController::class)
        ->except(['edit', 'update'])
        ->middlewareFor('index', 'permission:consumption-list')
        ->middlewareFor(['create', 'store'], 'permission:consumption-create')
        ->middlewareFor('show', 'permission:consumption-list')
        ->middlewareFor('destroy', 'permission:consumption-create');

    Route::resource('stock-adjustments', StockAdjustmentController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->middlewareFor('index', 'permission:stock-adjustment-list')
        ->middlewareFor(['create', 'store'], 'permission:stock-adjustment-create')
        ->middlewareFor('show', 'permission:stock-adjustment-list');
    Route::post('stock-adjustments/{stock_adjustment}/approve', [StockAdjustmentController::class, 'approve'])
        ->middleware('permission:stock-adjustment-approve')
        ->name('stock-adjustments.approve');
    Route::post('stock-adjustments/{stock_adjustment}/reject', [StockAdjustmentController::class, 'reject'])
        ->middleware('permission:stock-adjustment-approve')
        ->name('stock-adjustments.reject');

    Route::get('material-reports', [MaterialReportController::class, 'index'])
        ->middleware('permission:material-report-view')
        ->name('material-reports.index');
    Route::get('material-reports/export', [MaterialReportController::class, 'export'])
        ->middleware('permission:material-report-export')
        ->name('material-reports.export');
    Route::get('material-reports/pdf', [MaterialReportController::class, 'pdf'])
        ->middleware('permission:material-report-export')
        ->name('material-reports.pdf');
    Route::get('material-reports/print', [MaterialReportController::class, 'print'])
        ->middleware('permission:material-report-view')
        ->name('material-reports.print');

    Route::get('reports', [ReportsController::class, 'index'])
        ->middleware('permission:reports-view')
        ->name('reports.index');
    Route::get('reports/export', [ReportsController::class, 'export'])
        ->middleware('permission:reports-export')
        ->name('reports.export');
    Route::get('reports/pdf', [ReportsController::class, 'pdf'])
        ->middleware('permission:reports-export')
        ->name('reports.pdf');
    Route::get('reports/print', [ReportsController::class, 'print'])
        ->middleware('permission:reports-view')
        ->name('reports.print');

    Route::resource('departments', DepartmentController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middlewareFor('index', 'permission:departments-list')
        ->middlewareFor('store', 'permission:departments-create')
        ->middlewareFor('update', 'permission:departments-edit')
        ->middlewareFor('destroy', 'permission:departments-delete');

    Route::resource('designations', DesignationController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->middlewareFor('index', 'permission:designations-list')
        ->middlewareFor('store', 'permission:designations-create')
        ->middlewareFor('update', 'permission:designations-edit')
        ->middlewareFor('destroy', 'permission:designations-delete');

    Route::resource('employees', EmployeeController::class)
        ->middlewareFor('index', 'permission:employees-list')
        ->middlewareFor('create', 'permission:employees-create')
        ->middlewareFor('store', 'permission:employees-create')
        ->middlewareFor('show', 'permission:employees-view')
        ->middlewareFor(['edit', 'update'], 'permission:employees-edit')
        ->middlewareFor('destroy', 'permission:employees-delete');
    Route::post('employees/{employee}/user-account', [EmployeeController::class, 'storeUserAccount'])
        ->middleware('permission:employees-edit')
        ->name('employees.user-account.store');

    Route::resource('site-workers', SiteWorkerController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
        ->middlewareFor('index', 'permission:site-workers-list')
        ->middlewareFor(['create', 'store'], 'permission:site-workers-create')
        ->middlewareFor('show', 'permission:site-workers-list')
        ->middlewareFor(['edit', 'update'], 'permission:site-workers-edit')
        ->middlewareFor('destroy', 'permission:site-workers-delete');

    Route::get('employee-assignments', [EmployeeAssignmentController::class, 'index'])
        ->middleware('permission:employee-assignments-list')
        ->name('employee-assignments.index');
    Route::post('employee-assignments', [EmployeeAssignmentController::class, 'store'])
        ->middleware('permission:employee-assignments-create')
        ->name('employee-assignments.store');
    Route::put('employee-assignments/{personType}/{assignment}/end', [EmployeeAssignmentController::class, 'end'])
        ->middleware('permission:employee-assignments-edit')
        ->name('employee-assignments.end');

    Route::resource('site-manager-assignments', SiteManagerAssignmentController::class)
        ->only(['index', 'store', 'update'])
        ->parameters(['site-manager-assignments' => 'siteManagerAssignment'])
        ->middlewareFor('index', 'permission:site-manager-assignments-list')
        ->middlewareFor('store', 'permission:site-manager-assignments-create')
        ->middlewareFor('update', 'permission:site-manager-assignments-edit');

    Route::resource('work-schedules', WorkScheduleController::class)
        ->only(['index', 'create', 'store', 'update'])
        ->parameters(['work-schedules' => 'workSchedule'])
        ->middlewareFor('index', 'permission:work-schedules-list')
        ->middlewareFor(['create', 'store', 'update'], 'permission:work-schedules-manage');
    Route::post('employee-schedule-assignments', [WorkScheduleController::class, 'assign'])
        ->middleware('permission:work-schedules-manage')
        ->name('employee-schedule-assignments.store');
    Route::post('company-holidays', [CompanyHolidayController::class, 'store'])
        ->middleware('permission:work-schedules-manage')
        ->name('company-holidays.store');
    Route::delete('company-holidays/{companyHoliday}', [CompanyHolidayController::class, 'destroy'])
        ->middleware('permission:work-schedules-manage')
        ->name('company-holidays.destroy');

    Route::get('attendance', [AttendanceController::class, 'index'])
        ->middleware('permission:attendance-list')
        ->name('attendance.index');
    Route::post('attendance/sessions', [AttendanceController::class, 'store'])
        ->middleware('permission:attendance-create')
        ->name('attendance.sessions.store');
    Route::post('attendance/{attendanceDay}/verify', [AttendanceController::class, 'verify'])
        ->middleware('permission:attendance-edit|attendance-verify-project')
        ->name('attendance.verify');
    Route::post('attendance/{attendanceDay}/reopen', [AttendanceController::class, 'reopen'])
        ->middleware('permission:attendance-correct')
        ->name('attendance.reopen');
    Route::delete('attendance-sessions/{attendanceSession}', [AttendanceController::class, 'destroySession'])
        ->middleware('permission:attendance-correct')
        ->name('attendance.sessions.destroy');

    Route::get('leave-requests', [LeaveRequestController::class, 'index'])
        ->middleware('permission:leave-list')
        ->name('leave-requests.index');
    Route::post('leave-requests', [LeaveRequestController::class, 'store'])
        ->middleware('permission:leave-create')
        ->name('leave-requests.store');
    Route::get('leave-requests/{leaveRequest}', [LeaveRequestController::class, 'show'])
        ->middleware('permission:leave-list')
        ->name('leave-requests.show');
    Route::post('leave-requests/{leaveRequest}/project-decision', [LeaveRequestController::class, 'projectDecision'])
        ->middleware('permission:leave-approve-project')
        ->name('leave-requests.project-decision');
    Route::post('leave-requests/{leaveRequest}/hr-decision', [LeaveRequestController::class, 'hrDecision'])
        ->middleware('permission:leave-approve-hr')
        ->name('leave-requests.hr-decision');
    Route::post('leave-requests/{leaveRequest}/override', [LeaveRequestController::class, 'override'])
        ->middleware('permission:leave-override')
        ->name('leave-requests.override');
    Route::post('leave-types', [LeaveTypeController::class, 'store'])
        ->middleware('permission:leave-manage-settings')
        ->name('leave-types.store');
    Route::put('leave-types/{leaveType}', [LeaveTypeController::class, 'update'])
        ->middleware('permission:leave-manage-settings')
        ->name('leave-types.update');
    Route::post('leave-entitlements', [LeaveRequestController::class, 'saveEntitlement'])
        ->middleware('permission:leave-manage-settings')
        ->name('leave-entitlements.store');

    Route::resource('payrolls', PayrollController::class)
        ->only(['index', 'store', 'show'])
        ->middlewareFor('index', 'permission:payroll-list')
        ->middlewareFor('store', 'permission:payroll-create')
        ->middlewareFor('show', 'permission:payroll-list');
    Route::put('payroll-lines/{payrollLine}/deduction', [PayrollController::class, 'updateDeduction'])
        ->middleware('permission:payroll-edit')
        ->name('payroll-lines.deduction');
    Route::post('payrolls/{payroll}/submit', [PayrollController::class, 'submit'])
        ->middleware('permission:payroll-edit')
        ->name('payrolls.submit');
    Route::post('payrolls/{payroll}/approve', [PayrollController::class, 'approve'])
        ->middleware('permission:payroll-approve')
        ->name('payrolls.approve');
    Route::post('payroll-lines/{payrollLine}/payments', [PayrollController::class, 'authorizePayment'])
        ->middleware('permission:payroll-payment-authorize')
        ->name('payroll-lines.payments.store');

    Route::resource('employee-documents', EmployeeDocumentController::class)
        ->only(['index', 'store', 'destroy'])
        ->parameters(['employee-documents' => 'employeeDocument'])
        ->middlewareFor('index', 'permission:employee-documents-list')
        ->middlewareFor('store', 'permission:employee-documents-create')
        ->middlewareFor('destroy', 'permission:employee-documents-delete');
    Route::get('employee-documents/{employeeDocument}/download', [EmployeeDocumentController::class, 'download'])
        ->middleware('permission:employee-documents-download')
        ->name('employee-documents.download');

    Route::get('job-vacancies', [RecruitmentController::class, 'vacancies'])
        ->middleware('permission:recruitment-list')
        ->name('job-vacancies.index');
    Route::get('job-vacancies/create', [RecruitmentController::class, 'createVacancy'])
        ->middleware('permission:recruitment-create')
        ->name('job-vacancies.create');
    Route::post('job-vacancies', [RecruitmentController::class, 'storeVacancy'])
        ->middleware('permission:recruitment-create')
        ->name('job-vacancies.store');
    Route::get('job-vacancies/{jobVacancy}', [RecruitmentController::class, 'showVacancy'])
        ->middleware('permission:recruitment-list')
        ->name('job-vacancies.show');
    Route::get('job-vacancies/{jobVacancy}/edit', [RecruitmentController::class, 'editVacancy'])
        ->middleware('permission:recruitment-edit')
        ->name('job-vacancies.edit');
    Route::put('job-vacancies/{jobVacancy}', [RecruitmentController::class, 'updateVacancy'])
        ->middleware('permission:recruitment-edit')
        ->name('job-vacancies.update');
    Route::delete('job-vacancies/{jobVacancy}', [RecruitmentController::class, 'destroyVacancy'])
        ->middleware('permission:recruitment-delete')
        ->name('job-vacancies.destroy');

    Route::post('job-applications/{jobApplication}/employee', [RecruitmentController::class, 'createEmployee'])
        ->middleware('permission:recruitment-edit')
        ->name('job-applications.employee.store');
    Route::post('job-applications/{jobApplication}/interviews', [RecruitmentController::class, 'storeInterview'])
        ->middleware('permission:recruitment-edit')
        ->name('job-applications.interviews.store');
    Route::put('job-applications/{jobApplication}/interviews/{interview}', [RecruitmentController::class, 'updateInterview'])
        ->middleware('permission:recruitment-edit')
        ->name('job-applications.interviews.update');
    Route::delete('job-applications/{jobApplication}/interviews/{interview}', [RecruitmentController::class, 'destroyInterview'])
        ->middleware('permission:recruitment-edit')
        ->name('job-applications.interviews.destroy');

    Route::resource('job-applications', RecruitmentController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy'])
        ->parameters(['job-applications' => 'jobApplication'])
        ->middlewareFor('index', 'permission:recruitment-list')
        ->middlewareFor('store', 'permission:recruitment-create')
        ->middlewareFor('update', 'permission:recruitment-edit')
        ->middlewareFor('destroy', 'permission:recruitment-delete');
    Route::get('job-applications/{jobApplication}/cv', [RecruitmentController::class, 'download'])
        ->middleware('permission:recruitment-list')
        ->name('job-applications.cv');

    Route::resource('trainings', TrainingController::class)
        ->only(['index', 'store', 'update'])
        ->middlewareFor('index', 'permission:training-list')
        ->middlewareFor('store', 'permission:training-create')
        ->middlewareFor('update', 'permission:training-edit');
    Route::post('trainings/{training}/participants', [TrainingController::class, 'recordParticipant'])
        ->middleware('permission:training-edit')
        ->name('trainings.participants.store');
    Route::resource('safety-training-records', SafetyTrainingController::class)
        ->only(['index', 'store'])
        ->parameters(['safety-training-records' => 'safetyTrainingRecord'])
        ->middlewareFor('index', 'permission:safety-training-list')
        ->middlewareFor('store', 'permission:safety-training-create');
});
