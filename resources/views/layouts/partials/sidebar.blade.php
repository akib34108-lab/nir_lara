@php
    $dashboardContext = session('dashboard_context', 'admin');

    $isAdminDashboard = $dashboardContext === 'admin';
    $isProjectManagerDashboard = $dashboardContext === 'project_manager';
    $isHumanResourceDashboard = $dashboardContext === 'human_resource';
    $isShareholderDashboard = $dashboardContext === 'shareholder';
    $isSystemDashboard = $dashboardContext === 'system';
@endphp

@if($isProjectManagerDashboard)
<div id="right-sidebar" class="settings-panel">
  <div class="tab-content" id="setting-content" style="border: 1px solid rgba(75, 73, 172, 0.25);">
      <div class="tab-pane fade show active scroll-wrapper material-category-grid"
          id="todo-section"
          role="tabpanel"
          aria-labelledby="todo-section">
          @can('category-list')
              <a class="material-category-link"
                href="{{ route('material-categories.index') }}"
                data-tooltip="Material Category">
                  <i class="ti-layers"></i>
              </a>
          @endcan
          @can('supplier-list')
              <a class="material-category-link"
                href="{{ route('suppliers.index') }}"
                data-tooltip="Suppliers List">
                  <i class="ti-truck"></i>
              </a>
          @endcan
          @can('departments-list')
              <a class="material-category-link"
                href="{{ route('departments.index') }}"
                data-tooltip="Departments List">
                  <i class="ti-user"></i>
              </a>
          @endcan
          @can('designations-list')
              <a class="material-category-link"
                href="{{ route('designations.index') }}"
                data-tooltip="Designations List">
                  <i class="ti-id-badge"></i>
              </a>
          @endcan
      </div>
  </div>
</div>
@endif

<nav class="sidebar sidebar-offcanvas" id="sidebar">

  @php($isUsersAccessRoute = request()->routeIs('users-list.*', 'roles.*', 'permissions.*', 'system.activity-logs.*'))
  @php($isMaterialRoute = request()->routeIs('materials.*', 'grns.*', 'inspections.*', 'material-issues.*', 'material-returns.*', 'material-reports.*'))
  @php($isInventoryRoute = request()->routeIs('inventory.*', 'purchase-requests.*', 'purchase-orders.*', 'stock-transfers.*', 'material-consumptions.*', 'stock-adjustments.*'))

  <ul class="nav">
    @if($isSystemDashboard)
    @can('users-list')
        <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('users-list.*') ? 'active' : '' }}"
            href="{{ route('users-list.index') }}">
            <i class="ti-user menu-icon"></i>
            <span class="menu-title">Users List</span>
        </a>
        </li>
    @endcan
    @can('roles-list')
        <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}"
            href="{{ route('roles.index') }}">
            <i class="ti-id-badge menu-icon"></i>
            <span class="menu-title">Roles</span>
        </a>
        </li>
    @endcan
    @can('permissions-list')
        <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('permissions.*') ? 'active' : '' }}"
            href="{{ route('permissions.index') }}">
            <i class="ti-shield menu-icon"></i>
            <span class="menu-title">Permissions</span>
        </a>
        </li>
    @endcan
    @can('activity-log-list')
        <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('system.activity-logs.*') ? 'active' : '' }}"
            href="{{ route('system.activity-logs.index') }}">
            <i class="ti-clipboard menu-icon"></i>
            <span class="menu-title">Activity Logs</span>
        </a>
        </li>
    @endcan
    @can('contact-inquiries-list')
        <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('contact-inquiries.*') ? 'active' : '' }}"
            href="{{ route('contact-inquiries.index') }}">
            <i class="ti-email menu-icon"></i>
            <span class="menu-title">Contact &amp; Inquiry</span>
        </a>
        </li>
    @endcan
    @endif

    @if($isShareholderDashboard)
      @can('sites-list')
      <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('sites.*') ? 'active' : '' }}"
           href="{{ route('sites.index') }}">
          <i class="icon-map menu-icon"></i>
          <span class="menu-title">Sites List</span>
        </a>
      </li>
      @endcan
    @endif

    @if($isAdminDashboard || $isShareholderDashboard)
      @canany(['buildings-list', 'floors-list', 'amenities-list', 'floor-plans-list', 'estimate-budget-list'])
      @php($isPropertyRoute = request()->routeIs('buildings.*', 'floors.*', 'amenities.*', 'floor-plans.*', 'estimate-budgets.*'))
      <li class="nav-item">
        <a class="nav-link {{ $isPropertyRoute ? 'active' : '' }}" data-toggle="collapse" href="#property-management-menu" aria-expanded="{{ $isPropertyRoute ? 'true' : 'false' }}" aria-controls="property-management-menu">
          <i class="ti-home menu-icon"></i>
          <span class="menu-title">Property Manage</span>
          <i class="menu-arrow"></i>
        </a>
        <div class="collapse {{ $isPropertyRoute ? 'show' : '' }}" id="property-management-menu">
          <ul class="nav flex-column sub-menu">
            @can('buildings-list')
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('buildings.*') ? 'active' : '' }}" href="{{ route('buildings.index') }}"><i class="ti-home mr-2"></i>Building List</a></li>
            @endcan
            @can('floors-list')
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('floors.*') ? 'active' : '' }}" href="{{ route('floors.index') }}"><i class="ti-layout mr-2"></i>Floor</a></li>
            @endcan
            @can('floor-plans-list')
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('floor-plans.*') ? 'active' : '' }}" href="{{ route('floor-plans.index') }}"><i class="ti-map-alt mr-2"></i>Floor Plan</a></li>
            @endcan
            @can('amenities-list')
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('amenities.*') ? 'active' : '' }}" href="{{ route('amenities.index') }}"><i class="ti-gift mr-2"></i>Facilities</a></li>
            @endcan
            @can('externalproperty-view')
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('external-properties.*') ? 'active' : '' }}" href="{{ route('external-properties.index') }}"><i class="ti-world mr-2"></i>External Property</a></li>
            @endcan
            @can('estimate-budget-list')
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('estimate-budgets.*') ? 'active' : '' }}" href="{{ route('estimate-budgets.index') }}"><i class="ti-money mr-2"></i>Estimate Budget</a></li>
            @endcan
          </ul>
        </div>
      </li>
      @endcanany
    @endif

    @if($isAdminDashboard || $isShareholderDashboard)
    @canany(['shareholder-view', 'investmentagreement-view', 'investmentinstallment-view'])
        @php($isShareHolderRoute = request()->routeIs('share-holders.*', 'investment-agreements.*', 'investment-installments.*'))

        <li class="nav-item">
            <a class="nav-link {{ $isShareHolderRoute ? 'active' : '' }}"
               data-toggle="collapse"
               href="#shareholder-management-menu"
               aria-expanded="{{ $isShareHolderRoute ? 'true' : 'false' }}"
               aria-controls="shareholder-management-menu">

                <i class="ti-user menu-icon"></i>
                <span class="menu-title">Shareholders</span>
                <i class="menu-arrow"></i>
            </a>

            <div class="collapse {{ $isShareHolderRoute ? 'show' : '' }}"
                 id="shareholder-management-menu">

                <ul class="nav flex-column sub-menu">
                    @can('shareholder-view')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('share-holders.*') ? 'active' : '' }}"
                               href="{{ route('share-holders.index') }}">
                                <i class="ti-user mr-2"></i>
                                Shareholder List
                            </a>
                        </li>
                    @endcan
                    @can('investmentagreement-view')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('investment-agreements.*') ? 'active' : '' }}"
                               href="{{ route('investment-agreements.index') }}">
                                <i class="ti-files mr-2"></i>
                                Agreements
                            </a>
                        </li>
                    @endcan
                    @can('investmentinstallment-view')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('investment-installments.*') ? 'active' : '' }}"
                               href="{{ route('investment-installments.index') }}">
                                <i class="ti-list mr-2"></i>
                                Installments
                            </a>
                        </li>
                    @endcan
                </ul>
            </div>
        </li>
      @endcanany
    @endif

    @if($isAdminDashboard || $isShareholderDashboard)
      @canany(['shareholderpayment-view', 'paymentreceipt-view', 'refund-view'])
        @php($isPaymentRoute = request()->routeIs('shareholder-payments.*', 'payment-receipts.*', 'shareholder-refunds.*'))
        <li class="nav-item">
          <a class="nav-link {{ $isPaymentRoute ? 'active' : '' }}"
             data-toggle="collapse"
             href="#payment-management-menu"
             aria-expanded="{{ $isPaymentRoute ? 'true' : 'false' }}"
             aria-controls="payment-management-menu">
            <i class="ti-wallet menu-icon"></i>
            <span class="menu-title">Payments</span>
            <i class="menu-arrow"></i>
          </a>
          <div class="collapse {{ $isPaymentRoute ? 'show' : '' }}" id="payment-management-menu">
            <ul class="nav flex-column sub-menu">
              @can('shareholderpayment-view')
                <li class="nav-item">
                  <a class="nav-link {{ request()->routeIs('shareholder-payments.*') ? 'active' : '' }}"
                     href="{{ route('shareholder-payments.index') }}"><i class="ti-money mr-2"></i>Payment
                  </a>
                </li>
              @endcan
              @can('paymentreceipt-view')
                <li class="nav-item">
                  <a class="nav-link {{ request()->routeIs('payment-receipts.*') ? 'active' : '' }}"
                     href="{{ route('payment-receipts.index') }}"><i class="ti-receipt mr-2"></i>Payments Receipt
                  </a>
                </li>
              @endcan
              @can('refund-view')
                <li class="nav-item">
                  <a class="nav-link {{ request()->routeIs('shareholder-refunds.*') ? 'active' : '' }}"
                     href="{{ route('shareholder-refunds.index') }}"><i class="ti-back-right mr-2"></i>Refund
                  </a>
                </li>
              @endcan
              @can('reports-view')
                @if($isAdminDashboard || $isProjectManagerDashboard)
                  <li class="nav-item">
                    <a class="nav-link" data-no-auto-active="true"
                       href="{{ route('reports.index', ['category' => 'financial']) }}"><i class="ti-bar-chart mr-2"></i>Financial Reports
                    </a>
                  </li>
                @endif
              @endcan
            </ul>
          </div>
        </li>
      @endcanany
    @endif

    @if($isProjectManagerDashboard || $isAdminDashboard)
      @canany(['clients-list','projects-list'])
      @php($isProjectsPortfolioRoute = request()->routeIs('clients.*', 'projects.*'))
      <li class="nav-item">
        <a class="nav-link {{ $isProjectsPortfolioRoute ? 'active' : '' }}" data-toggle="collapse" href="#projects-menu" aria-expanded="{{ $isProjectsPortfolioRoute ? 'true' : 'false' }}" aria-controls="projects-menu">
          <i class="icon-briefcase menu-icon"></i>
          <span class="menu-title">Projects Portfolio</span>
          <i class="menu-arrow"></i>
        </a>
        <div class="collapse {{ $isProjectsPortfolioRoute ? 'show' : '' }}" id="projects-menu">
          <ul class="nav flex-column sub-menu">
            @can('clients-list')<li class="nav-item"><a class="nav-link {{ request()->routeIs('clients.*') ? 'active' : '' }}" href="{{ route('clients.index') }}"><i class="ti-user mr-2"></i>Clients List</a></li>@endcan
            @can('projects-list')<li class="nav-item"><a class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}" href="{{ route('projects.index') }}"><i class="ti-briefcase mr-2"></i>Projects</a></li>@endcan
            @can('employee-assignments-list')<li class="nav-item"><a class="nav-link {{ request()->routeIs('employee-assignments.*') ? 'active' : '' }}" href="{{ route('employee-assignments.index') }}"><i class="ti-link mr-2"></i>Assignments</a></li>@endcan
            @can('reports-view')<li class="nav-item"><a class="nav-link" data-no-auto-active="true" href="{{ route('reports.index', ['category' => 'project']) }}"><i class="ti-bar-chart mr-2"></i>Project Reports</a></li>@endcan
          </ul>
        </div>
      </li>
      @endcanany
    @endif

    @if($isProjectManagerDashboard || $isHumanResourceDashboard || $isAdminDashboard)
      @canany(['departments-list', 'designations-list', 'employees-list', 'employee-assignments-list', 'site-workers-list', 'site-manager-assignments-list', 'employee-documents-list', 'work-schedules-list', 'leave-manage-settings'])
        @php($isHumanResourceRoute = request()->routeIs('departments.*', 'designations.*', 'employees.*', 'employee-assignments.*', 'site-workers.*', 'site-manager-assignments.*', 'employee-documents.*', 'work-schedules.*', 'hr-settings.*'))
        <li class="nav-item">
          <a class="nav-link {{ $isHumanResourceRoute ? 'active' : '' }}"
             data-toggle="collapse"
             href="#human-resource-menu"
             aria-expanded="{{ $isHumanResourceRoute ? 'true' : 'false' }}"
             aria-controls="human-resource-menu">
            <i class="ti-id-badge menu-icon"></i>
            <span class="menu-title">Human Resource</span>
            <i class="menu-arrow"></i>
          </a>
          <div class="collapse {{ $isHumanResourceRoute ? 'show' : '' }}" id="human-resource-menu">
            <ul class="nav flex-column sub-menu">
              @can('employees-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}" href="{{ route('employees.index') }}"><i class="ti-user mr-2"></i>Employees</a></li>
              @endcan
              @can('site-workers-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site-workers.*') ? 'active' : '' }}" href="{{ route('site-workers.index') }}"><i class="ti-harddrives mr-2"></i>Site Workers</a></li>
              @endcan
              @can('site-manager-assignments-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site-manager-assignments.*') ? 'active' : '' }}" href="{{ route('site-manager-assignments.index') }}"><i class="ti-id-badge mr-2"></i>Site Managers</a></li>
              @endcan
              @can('employee-documents-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('employee-documents.*') ? 'active' : '' }}" href="{{ route('employee-documents.index') }}"><i class="ti-files mr-2"></i>Documents</a></li>
              @endcan
              @canany(['work-schedules-list', 'leave-manage-settings'])
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('work-schedules.*', 'hr-settings.*') ? 'active' : '' }}" href="{{ route('work-schedules.index') }}"><i class="ti-settings mr-2"></i>HR Settings</a></li>
              @endcanany
            </ul>
          </div>
        </li>
      @endcanany

      @canany(['attendance-list', 'leave-list', 'payroll-list', 'recruitment-list', 'training-list', 'safety-training-list'])
        @php($isPayrollRoute = request()->routeIs('attendance.*', 'leave-requests.*', 'leave-types.*', 'payrolls.*', 'job-applications.*', 'trainings.*', 'safety-training-records.*'))
        <li class="nav-item">
          <a class="nav-link {{ $isPayrollRoute ? 'active' : '' }}"
             data-toggle="collapse"
             href="#payroll-menu"
             aria-expanded="{{ $isPayrollRoute ? 'true' : 'false' }}"
             aria-controls="payroll-menu">
            <i class="ti-wallet menu-icon"></i>
            <span class="menu-title">Payroll</span>
            <i class="menu-arrow"></i>
          </a>
          <div class="collapse {{ $isPayrollRoute ? 'show' : '' }}" id="payroll-menu">
            <ul class="nav flex-column sub-menu">
              @can('attendance-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('attendance.*') ? 'active' : '' }}" href="{{ route('attendance.index') }}"><i class="ti-calendar mr-2"></i>Attendance</a></li>
              @endcan
              @can('leave-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('leave-requests.*', 'leave-types.*') ? 'active' : '' }}" href="{{ route('leave-requests.index') }}"><i class="ti-check-box mr-2"></i>Leave</a></li>
              @endcan
              @can('payroll-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('payrolls.*') ? 'active' : '' }}" href="{{ route('payrolls.index') }}"><i class="ti-wallet mr-2"></i>Payroll</a></li>
              @endcan
              @can('recruitment-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('job-applications.*', 'job-vacancies.*') ? 'active' : '' }}" href="{{ route('job-applications.index') }}"><i class="ti-search mr-2"></i>Recruitment</a></li>
              @endcan
              @can('training-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('trainings.*') ? 'active' : '' }}" href="{{ route('trainings.index') }}"><i class="ti-medall mr-2"></i>Training</a></li>
              @endcan
              @can('safety-training-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('safety-training-records.*') ? 'active' : '' }}" href="{{ route('safety-training-records.index') }}"><i class="ti-shield mr-2"></i>Safety Records</a></li>
              @endcan
              @can('reports-view')
                @if($isAdminDashboard || $isProjectManagerDashboard)
                  <li class="nav-item"><a class="nav-link" data-no-auto-active="true" href="{{ route('reports.index', ['category' => 'hr']) }}"><i class="ti-bar-chart mr-2"></i>HR Reports</a></li>
                @endif
              @endcan
            </ul>
          </div>
        </li>
      @endcanany
      @canany(['materials-list', 'grn-list', 'inspection-list', 'material-issue-list', 'material-return-list', 'material-report-view'])
        <li class="nav-item">
          <a class="nav-link {{ $isMaterialRoute ? 'active' : '' }}"
             data-toggle="collapse"
             href="#material-menu"
             aria-expanded="{{ $isMaterialRoute ? 'true' : 'false' }}"
             aria-controls="material-menu">
            <i class="icon-box menu-icon"></i>
            <span class="menu-title">Material</span>
            <i class="menu-arrow"></i>
          </a>
          <div class="collapse {{ $isMaterialRoute ? 'show' : '' }}" id="material-menu">
            <ul class="nav flex-column sub-menu">
              @can('materials-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('materials.*') ? 'active' : '' }}" href="{{ route('materials.index') }}"><i class="ti-package mr-2"></i>Material List</a></li>
              @endcan
              @can('grn-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('grns.*') ? 'active' : '' }}" href="{{ route('grns.index') }}"><i class="ti-truck mr-2"></i>Receiving</a></li>
              @endcan
              @can('inspection-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('inspections.*') ? 'active' : '' }}" href="{{ route('inspections.index') }}"><i class="ti-check-box mr-2"></i>Inspection</a></li>
              @endcan
              @can('material-issue-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('material-issues.*') ? 'active' : '' }}" href="{{ route('material-issues.index') }}"><i class="ti-export mr-2"></i>Material Issue</a></li>
              @endcan
              @can('material-return-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('material-returns.*') ? 'active' : '' }}" href="{{ route('material-returns.index') }}"><i class="ti-import mr-2"></i>Material Returns</a></li>
              @endcan
              @can('material-report-view')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('material-reports.*') ? 'active' : '' }}" href="{{ route('material-reports.index') }}"><i class="ti-bar-chart mr-2"></i>Material Reports</a></li>
              @endcan
            </ul>
          </div>
        </li>
      @endcanany

      @canany(['inventory-list', 'purchase-request-list', 'purchase-order-list', 'stock-transfer-list', 'consumption-list', 'stock-adjustment-list'])
        <li class="nav-item">
          <a class="nav-link {{ $isInventoryRoute ? 'active' : '' }}"
             data-toggle="collapse"
             href="#inventory-menu"
             aria-expanded="{{ $isInventoryRoute ? 'true' : 'false' }}"
             aria-controls="inventory-menu">
            <i class="ti-package menu-icon"></i>
            <span class="menu-title">Inventory</span>
            <i class="menu-arrow"></i>
          </a>
          <div class="collapse {{ $isInventoryRoute ? 'show' : '' }}" id="inventory-menu">
            <ul class="nav flex-column sub-menu">
              @can('inventory-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}" href="{{ route('inventory.index') }}"><i class="ti-package mr-2"></i>Material Inventory</a></li>
              @endcan
              @can('purchase-request-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('purchase-requests.*') ? 'active' : '' }}" href="{{ route('purchase-requests.index') }}"><i class="ti-shopping-cart mr-2"></i>Purchase Requests</a></li>
              @endcan
              @can('purchase-order-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('purchase-orders.*') ? 'active' : '' }}" href="{{ route('purchase-orders.index') }}"><i class="ti-clipboard mr-2"></i>Purchase Orders</a></li>
              @endcan
              @can('stock-transfer-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('stock-transfers.*') ? 'active' : '' }}" href="{{ route('stock-transfers.index') }}"><i class="ti-exchange-vertical mr-2"></i>Stock Transfer</a></li>
              @endcan
              @can('consumption-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('material-consumptions.*') ? 'active' : '' }}" href="{{ route('material-consumptions.index') }}"><i class="ti-stats-up mr-2"></i>Consumption</a></li>
              @endcan
              @can('stock-adjustment-list')
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('stock-adjustments.*') ? 'active' : '' }}" href="{{ route('stock-adjustments.index') }}"><i class="ti-settings mr-2"></i>Stock Adjustment</a></li>
              @endcan
            </ul>
          </div>
        </li>
      @endcanany
    @endif

    @if($isProjectManagerDashboard || $isAdminDashboard)
     @canany(['equipment-list','equipment-category-list','equipment-assignment-list','equipment-maintenance-list','equipment-fuel-list','equipment-usage-list'])
      @php($isEquipmentRoute = request()->routeIs('equipment.*', 'equipment-categories.*', 'equipment-assignments.*', 'equipment-maintenance.*', 'equipment-fuel.*', 'equipment-usage-history.*'))
      <li class="nav-item">
        <a class="nav-link {{ $isEquipmentRoute ? 'active' : '' }}" data-toggle="collapse" href="#equipment-management-menu" aria-expanded="{{ $isEquipmentRoute ? 'true' : 'false' }}" aria-controls="equipment-management-menu">
          <i class="ti-truck menu-icon"></i>
          <span class="menu-title">Equipment</span>
          <i class="menu-arrow"></i>
        </a>
        <div class="collapse {{ $isEquipmentRoute ? 'show' : '' }}" id="equipment-management-menu">
          <ul class="nav flex-column sub-menu">
            @can('equipment-list')<li class="nav-item"><a class="nav-link {{ request()->routeIs('equipment.*') ? 'active' : '' }}" href="{{ route('equipment.index') }}"><i class="ti-truck mr-2"></i>Equipment List</a></li>@endcan
            @can('equipment-category-list')<li class="nav-item"><a class="nav-link {{ request()->routeIs('equipment-categories.*') ? 'active' : '' }}" href="{{ route('equipment-categories.index') }}"><i class="ti-tag mr-2"></i>Category</a></li>@endcan
            @can('equipment-assignment-list')<li class="nav-item"><a class="nav-link {{ request()->routeIs('equipment-assignments.*') ? 'active' : '' }}" href="{{ route('equipment-assignments.index') }}"><i class="ti-link mr-2"></i>Assignment</a></li>@endcan
            @can('equipment-maintenance-list')<li class="nav-item"><a class="nav-link {{ request()->routeIs('equipment-maintenance.*') ? 'active' : '' }}" href="{{ route('equipment-maintenance.index') }}"><i class="ti-settings mr-2"></i>Maintenance</a></li>@endcan
            @can('equipment-fuel-list')<li class="nav-item"><a class="nav-link {{ request()->routeIs('equipment-fuel.*') ? 'active' : '' }}" href="{{ route('equipment-fuel.index') }}"><i class="ti-money mr-2"></i>Fuel Management</a></li>@endcan
            @can('equipment-usage-list')<li class="nav-item"><a class="nav-link {{ request()->routeIs('equipment-usage-history.*') ? 'active' : '' }}" href="{{ route('equipment-usage-history.index') }}"><i class="ti-time mr-2"></i>Usage History</a></li>@endcan
          </ul>
        </div>
      </li>
      @endcanany
    @endif

    @if($isAdminDashboard || $isProjectManagerDashboard)
      @can('reports-view')
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
            <i class="ti-bar-chart menu-icon"></i>
            <span class="menu-title">Reports &amp; Analytics</span>
          </a>
        </li>
      @endcan
    @endif
  </ul>
</nav>