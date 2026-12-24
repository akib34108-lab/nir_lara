@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-lg-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        @if(session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif

                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                            <div>
                                <h4 class="card-title mb-1">Notifications</h4>
                                <p class="text-muted mb-0">Your recent system updates and alerts.</p>
                            </div>
                            <div class="d-flex flex-wrap">
                                @if(auth()->user()->unreadNotifications()->exists())
                                    <form method="POST" action="{{ route('notifications.read-all') }}" class="mr-2">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-primary">
                                            <i class="ti-check mr-1"></i> Mark all as read
                                        </button>
                                    </form>
                                @endif
                                @if(auth()->user()->notifications()->exists())
                                    <form method="POST" action="{{ route('notifications.destroy-all') }}"
                                          onsubmit="return confirm('Delete all your notifications?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger">
                                            <i class="ti-trash mr-1"></i> Delete all
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <ul class="nav nav-tabs mb-3">
                            @foreach(['all' => 'All', 'read' => 'Read', 'unread' => 'Unread'] as $value => $label)
                                <li class="nav-item">
                                    <a class="nav-link {{ $filter === $value ? 'active' : '' }}"
                                       href="{{ route('notifications.index', ['filter' => $value]) }}">
                                        {{ $label }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        @forelse($notifications as $notification)
                            @php($isUnread = $notification->read_at === null)
                            <div class="d-flex justify-content-between align-items-start border-bottom py-3 {{ $isUnread ? 'bg-light' : '' }}">
                                <form method="POST" action="{{ route('notifications.open', $notification->id) }}" class="flex-grow-1 mr-3">
                                    @csrf
                                    <button type="submit" class="btn btn-link text-reset text-decoration-none p-0 text-left w-100">
                                        <span class="d-block mb-1 {{ $isUnread ? 'font-weight-bold' : '' }}">
                                            {{ $notification->data['title'] ?? 'Notification' }}
                                            @if($isUnread)
                                                <span class="badge badge-primary ml-1">Unread</span>
                                            @else
                                                <span class="badge badge-secondary ml-1">Read</span>
                                            @endif
                                        </span>
                                        <span class="d-block text-muted mb-1">{{ $notification->data['message'] ?? '' }}</span>
                                        <span class="d-block">
                                            <small class="text-muted" title="{{ $notification->created_at->format('Y-m-d H:i:s') }}">
                                                {{ $notification->created_at->format('d M Y, h:i A') }}
                                            </small>
                                        </span>
                                    </button>
                                </form>
                                <div class="d-flex flex-shrink-0">
                                    @if($isUnread)
                                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="mr-2">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Mark as read</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}"
                                          onsubmit="return confirm('Delete this notification?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete notification">
                                            <i class="ti-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-5">
                                <i class="ti-bell d-block mb-3" style="font-size: 2rem;"></i>
                                <h6>No notifications {{ $filter === 'all' ? 'yet' : 'in this view' }}.</h6>
                                <p class="mb-0">New updates will appear here.</p>
                            </div>
                        @endforelse

                        <div class="mt-3 d-flex justify-content-center">
                            {{ $notifications->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@include('layouts.partials.footer')
