
@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

@php
    $shareholderStatuses = [
        1 => 'Active',
        2 => 'Inactive',
        3 => 'Pending',
        4 => 'Suspended',
    ];

    $statusColors = [
        1 => 'success',
        2 => 'secondary',
        3 => 'warning',
        4 => 'danger',
    ];
@endphp

<div class="main-panel">
    <div class="content-wrapper">

        <div class="row">
            <div class="col-lg-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">

                        {{-- Success Message --}}
                        @if(session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        {{-- Error Message --}}
                        @if($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ $errors->first() }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        {{-- Header and Search --}}
                        <div class="row mb-3 align-items-center">
                            <div class="col-md-12">
                                <div class="d-flex justify-content-between align-items-center">

                                    <h4 class="card-title mb-0">
                                        Shareholders List
                                    </h4>

                                    <div class="d-flex align-items-center">

                                        <form method="GET"
                                              id="shareholderFilterForm"
                                              class="d-flex align-items-center mb-0 mr-2">

                                            <input type="text"
                                                   name="search"
                                                   id="shareholderSearch"
                                                   value="{{ request('search') }}"
                                                   class="form-control"
                                                   placeholder="Search code, name or phone"
                                                   style="width: 280px;">
                                        </form>

                                        @can('shareholder-create')
                                            <a href="{{ route('share-holders.create') }}"
                                               class="btn btn-primary btn-fw">
                                                <i class="ti-plus"></i> Add Shareholder
                                            </a>
                                        @endcan

                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Shareholders Table --}}
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Shareholder</th>
                                        <th>Code</th>
                                        <th>Phone</th>
                                        <th>Email</th>
                                        <th>NID Number</th>
                                        <th>Occupation</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse($share_holders as $share_holder)
                                        <tr>

                                            {{-- Photo and Name --}}
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    @if($share_holder->photo)
                                                        <img src="{{ asset('storage/' . $share_holder->photo) }}"
                                                            alt="{{ $share_holder->name }}"
                                                            class="img-thumbnail"
                                                            style="width: 45px; height: 45px; object-fit: cover; border-radius: 50%; margin-right: 10px;">
                                                    @else
                                                        <div class="d-flex align-items-center justify-content-center bg-light"
                                                            style="width: 45px; height: 45px; border-radius: 50%; margin-right: 10px;">
                                                            <i class="ti-user text-muted"></i>
                                                        </div>
                                                    @endif

                                                    <span>{{ $share_holder->name }}</span>
                                                </div>
                                            </td>

                                            <td>
                                                {{ $share_holder->shareholder_code }}
                                            </td>

                                            <td>
                                                {{ $share_holder->phone ?: 'N/A' }}
                                            </td>

                                            <td>
                                                {{ $share_holder->email ?: 'N/A' }}
                                            </td>

                                            <td>
                                                {{ $share_holder->nid_number ?: 'N/A' }}
                                            </td>

                                            <td>
                                                {{ $share_holder->occupation ?: 'N/A' }}
                                            </td>

                                            {{-- Status --}}
                                            <td>
                                                <span class="badge badge-{{ $statusColors[$share_holder->status] ?? 'secondary' }}">
                                                    {{ $shareholderStatuses[$share_holder->status] ?? 'Unknown' }}
                                                </span>
                                            </td>

                                            {{-- Action Dropdown --}}
                                            <td>
                                                <div class="dropdown">

                                                    <button class="btn btn-light btn-sm"
                                                            type="button"
                                                            data-toggle="dropdown"
                                                            aria-haspopup="true"
                                                            aria-expanded="false"
                                                            aria-label="Actions for {{ $share_holder->name }}">
                                                        <i class="ti-more-alt"></i>
                                                    </button>

                                                    <div class="dropdown-menu dropdown-menu-right">

                                                        @can('shareholder-view')
                                                            <a href="{{ route('share-holders.show', $share_holder->id) }}"
                                                               class="dropdown-item">
                                                                <i class="ti-eye mr-2"></i> View
                                                            </a>
                                                        @endcan

                                                        @can('shareholder-edit')
                                                            <a href="{{ route('share-holders.edit', $share_holder->id) }}"
                                                               class="dropdown-item">
                                                                <i class="ti-pencil mr-2"></i> Edit
                                                            </a>
                                                        @endcan

                                                        @can('shareholder-delete')
                                                            <form action="{{ route('share-holders.destroy', $share_holder->id) }}"
                                                                  method="POST"
                                                                  onsubmit="return confirm('Are you sure you want to delete {{ addslashes($share_holder->name) }}?')">

                                                                @csrf
                                                                @method('DELETE')

                                                                <button type="submit"
                                                                        class="dropdown-item text-danger">
                                                                    <i class="ti-trash mr-2"></i> Delete
                                                                </button>
                                                            </form>
                                                        @endcan

                                                    </div>
                                                </div>
                                            </td>

                                        </tr>

                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center">
                                                No shareholders found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        {{-- Pagination --}}
                        <div class="mt-3 d-flex justify-content-center">
                            {{ $share_holders->withQueryString()->links() }}
                        </div>

                    </div>
                </div>
            </div>
        </div>

    </div>

@push('scripts')
    <script>
        $(document).ready(function () {

            let searchTimer;

            $('#shareholderSearch').on('keyup', function () {
                clearTimeout(searchTimer);

                searchTimer = setTimeout(function () {
                    $('#shareholderFilterForm').submit();
                }, 500);
            });

        });
    </script>
@endpush

@include('layouts.partials.footer')
</div>
