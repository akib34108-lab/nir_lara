<body>
  <div class="container-scroller">
    <!-- partial:partials/_navbar.html -->
    @php
      $logoDashboardRoute = match (session('dashboard_context')) {
        'shareholder' => route('shareholder'),
        'project_manager' => route('projects'),
        'system' => route('system'),
        default => route('home'),
      };
    @endphp
    <nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
      <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-center">
        <a class="navbar-brand brand-logo mr-5" href="{{ $logoDashboardRoute }}"><img src="{{asset('assets/images/logo.svg')}}" class="mr-2" alt="logo"/></a>
        <a class="navbar-brand brand-logo-mini" href="{{ $logoDashboardRoute }}"><img src="{{asset('assets/images/logo-mini.svg')}}" style="width: 100%;" alt="logo"/></a>
      </div>
      <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
        <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
          <span class="icon-menu"></span>
        </button>
        <ul class="navbar-nav mr-lg-2">
          <li class="nav-item nav-search d-none d-lg-block">
            <form method="GET" action="{{ route('global-search.index') }}" role="search">
              <div class="input-group">
                <div class="input-group-prepend hover-cursor">
                  <button type="submit" class="input-group-text border-0" id="navbar-search-submit" aria-label="Search">
                    <i class="icon-search"></i>
                  </button>
                </div>
                <input type="search" name="q" class="form-control" id="navbar-search-input"
                       value="{{ request()->routeIs('global-search.index') ? request('q') : '' }}"
                       placeholder="Search across modules..." aria-label="Search" aria-describedby="navbar-search-submit"
                       minlength="2" maxlength="100" required>
              </div>
            </form>
          </li>
        </ul>
        <ul class="navbar-nav navbar-nav-right">
          @auth
          @php
            $unreadNotificationCount = Auth::user()->unreadNotifications()->count();
            $latestNotifications = Auth::user()->notifications()->latest()->limit(5)->get();
          @endphp
          <li class="nav-item dropdown">
            <a class="nav-link count-indicator dropdown-toggle" id="notificationDropdown" href="javascript:void(0)" data-toggle="dropdown" aria-expanded="false">
              <i class="icon-bell mx-0"></i>
              @if ($unreadNotificationCount > 0)
                <span class="count">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
              @endif
            </a>
            <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list" aria-labelledby="notificationDropdown">
              <div class="dropdown-header d-flex justify-content-between align-items-center">
                <span>Notifications</span>
                <span class="badge badge-primary">{{ $unreadNotificationCount }} unread</span>
              </div>
              @forelse ($latestNotifications as $notification)
                @php($isUnread = $notification->read_at === null)
                <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                  @csrf
                  <button type="submit" class="dropdown-item preview-item text-left {{ $isUnread ? 'bg-light' : '' }}">
                    <span class="preview-thumbnail">
                      <span class="preview-icon {{ $isUnread ? 'bg-primary' : 'bg-secondary' }}">
                        <i class="ti-bell mx-0 text-white"></i>
                      </span>
                    </span>
                    <span class="preview-item-content">
                      <span class="preview-subject d-block {{ $isUnread ? 'font-weight-bold' : 'font-weight-normal' }}">
                        {{ $notification->data['title'] ?? 'Notification' }}
                      </span>
                      <span class="d-block font-weight-light small-text mb-0 text-muted">
                        {{ $notification->data['message'] ?? '' }}
                      </span>
                      <small class="text-muted">
                        {{ $notification->created_at->diffForHumans() }}
                      </small>
                    </span>
                  </button>
                </form>
              @empty
                <div class="dropdown-item text-center text-muted py-3">
                  No notifications yet.
                </div>
              @endforelse
              @if ($unreadNotificationCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                  @csrf
                  <button type="submit" class="dropdown-item text-primary text-center">
                    Mark all as read
                  </button>
                </form>
              @endif
              <a class="dropdown-item text-center font-weight-bold" href="{{ route('notifications.index') }}">
                View all notifications
              </a>
            </div>
          </li>
          @endauth
          <li class="nav-item nav-profile dropdown">
            <a class="nav-link dropdown-toggle" href="javascript:void(0)" data-toggle="dropdown" id="profileDropdown">
              <img src="{{asset('assets/images/faces/face28.jpg')}}" alt="profile"/>
            </a>
            <div class="dropdown-menu dropdown-menu-right navbar-dropdown" aria-labelledby="profileDropdown">
              @auth
              <a class="dropdown-item" href="{{ route('profile.show') }}">
                <i class="ti-id-badge text-primary"></i>
                {{ Auth::user()->getRoleNames()->first() }}
              </a>
              <a class="dropdown-item">
                <i class="ti-settings text-primary"></i>
                Settings
              </a>
              <form method="POST" action="{{ route('logout') }}">
                  @csrf
                  <button type="submit" class="dropdown-item">
                      <i class="ti-power-off text-primary"></i>
                      Logout
                  </button>
              </form>
              @else
              <a class="dropdown-item" href="{{ route('login') }}">
                <i class="ti-user text-primary"></i>
                Login
              </a>
              @endauth
            </div>
          </li>
          <li class="nav-item nav-settings d-none d-lg-flex">
            <a class="nav-link" href="javascript:void(0)">
              <i class="icon-ellipsis"></i>
            </a>
          </li>
        </ul>
        <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
          <span class="icon-menu"></span>
        </button>
      </div>
    </nav>
    <!-- partial -->
    <div class="container-fluid page-body-wrapper">
      <!-- partial:partials/_settings-panel.html -->
      <div class="theme-setting-wrapper">
        <div id="settings-trigger"><i class="ti-settings"></i></div>
        <div id="theme-settings" class="settings-panel">
          <i class="settings-close ti-close"></i>
          <p class="settings-heading">SIDEBAR SKINS</p>
          <div class="sidebar-bg-options selected" id="sidebar-light-theme"><div class="img-ss rounded-circle bg-light border mr-3"></div>Light</div>
          <div class="sidebar-bg-options" id="sidebar-dark-theme"><div class="img-ss rounded-circle bg-dark border mr-3"></div>Dark</div>
          <p class="settings-heading mt-2">HEADER SKINS</p>
          <div class="color-tiles mx-0 px-4">
            <div class="tiles success"></div>
            <div class="tiles warning"></div>
            <div class="tiles danger"></div>
            <div class="tiles info"></div>
            <div class="tiles dark"></div>
            <div class="tiles default"></div>
          </div>
        </div>
      </div>