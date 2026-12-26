@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="main-panel">
    <div class="content-wrapper">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                    <h4 class="card-title mb-0">Contact &amp; Inquiry</h4>
                    <form action="{{ route('contact-inquiries.index') }}" method="GET" id="contactInquiryFilterForm" class="d-flex align-items-center mb-0 flex-wrap">
                        <div class="mr-2 mb-2">
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search name, email or subject" style="width: 240px;">
                        </div>
                        <div class="mr-2 mb-2">
                            <select name="status" id="contactInquiryStatus" class="form-control" style="width: 150px;">
                                <option value="">All Statuses</option>
                                @foreach($statuses as $value => $label)
                                    <option value="{{ $value }}" {{ (string) request('status') === (string) $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>SL</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Submitted Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($inquiries as $index => $inquiry)
                                <tr>
                                    <td>{{ $inquiries->firstItem() + $index }}</td>
                                    <td>{{ $inquiry->name }}</td>
                                    <td>{{ $inquiry->email }}</td>
                                    <td>{{ $inquiry->subject }}</td>
                                    <td><span class="badge badge-{{ $inquiry->statusBadgeColor() }}">{{ $inquiry->statusLabel() }}</span></td>
                                    <td>{{ $inquiry->created_at->format('d M Y, h:i A') }}</td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-light btn-sm" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                <i class="ti-more-alt"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                @can('contact-inquiries-view')
                                                    <a href="{{ route('contact-inquiries.show', $inquiry) }}" class="dropdown-item">
                                                        <i class="ti-eye mr-2"></i> View
                                                    </a>
                                                @endcan
                                                @can('contact-inquiries-delete')
                                                    <button type="button" class="dropdown-item text-danger" data-toggle="modal" data-target="#deleteInquiryModal{{ $inquiry->id }}">
                                                        <i class="ti-trash mr-2"></i> Delete
                                                    </button>
                                                @endcan
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center">No contact inquiries found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex justify-content-center">{{ $inquiries->links() }}</div>

                @can('contact-inquiries-delete')
                    @foreach($inquiries as $inquiry)
                        <div class="modal fade" id="deleteInquiryModal{{ $inquiry->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Delete Inquiry</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                    </div>
                                    <div class="modal-body">
                                        Delete the inquiry from <strong>{{ $inquiry->name }}</strong>?
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                        <form action="{{ route('contact-inquiries.destroy', $inquiry) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger">Delete Inquiry</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endcan
            </div>
        </div>
    </div>
    <script>
        document.getElementById('contactInquiryStatus').addEventListener('change', function () {
            document.getElementById('contactInquiryFilterForm').submit();
        });
        document.querySelector('input[name="search"]').addEventListener('keypress', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                document.getElementById('contactInquiryFilterForm').submit();
            }
        });
    </script>
@include('layouts.partials.footer')
