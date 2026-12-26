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
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="card-title mb-0">Inquiry Details</h4>
                    <a href="{{ route('contact-inquiries.index') }}" class="btn btn-light">
                        <i class="ti-arrow-left mr-1"></i> Back
                    </a>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="font-weight-bold mb-1">Name</label>
                            <div>{{ $inquiry->name }}</div>
                        </div>
                        <div class="mb-3">
                            <label class="font-weight-bold mb-1">Email</label>
                            <div><a href="mailto:{{ $inquiry->email }}">{{ $inquiry->email }}</a></div>
                        </div>
                        <div class="mb-3">
                            <label class="font-weight-bold mb-1">Submission Date</label>
                            <div>{{ $inquiry->created_at->format('d M Y, h:i A') }}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="font-weight-bold mb-1">Subject</label>
                            <div>{{ $inquiry->subject }}</div>
                        </div>
                        <div class="mb-3">
                            <label class="font-weight-bold mb-1">Current Status</label>
                            <div><span class="badge badge-{{ $inquiry->statusBadgeColor() }}">{{ $inquiry->statusLabel() }}</span></div>
                        </div>
                        <div class="mb-3">
                            <label class="font-weight-bold mb-1">Last Updated</label>
                            <div>{{ $inquiry->updated_at->format('d M Y, h:i A') }}</div>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="font-weight-bold mb-2">Message</label>
                    <div class="border rounded p-3" style="white-space: pre-wrap;">{{ $inquiry->message }}</div>
                </div>

                @can('contact-inquiries-edit')
                    <form action="{{ route('contact-inquiries.update', $inquiry) }}" method="POST" class="d-flex align-items-end">
                        @csrf
                        @method('PUT')
                        <div class="mr-3">
                            <label for="status" class="font-weight-bold">Update Status</label>
                            <select name="status" id="status" class="form-control" style="width: 180px;">
                                @foreach($statuses as $value => $label)
                                    <option value="{{ $value }}" {{ $inquiry->status === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary mb-0">
                            <i class="ti-save mr-1"></i> Update Status
                        </button>
                    </form>

                    <hr class="my-4">

                    <h5 class="mb-3">Reply to Inquiry</h5>
                    <form action="{{ route('contact-inquiries.reply', $inquiry) }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label for="reply_subject" class="font-weight-bold">Subject</label>
                            <input type="text"
                                   name="subject"
                                   id="reply_subject"
                                   class="form-control @error('subject') is-invalid @enderror"
                                   value="{{ old('subject', 'Re: ' . $inquiry->subject) }}"
                                   maxlength="255"
                                   required>
                            @error('subject')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="reply_message" class="font-weight-bold">Reply Message</label>
                            <textarea name="message"
                                      id="reply_message"
                                      rows="8"
                                      class="form-control @error('message') is-invalid @enderror"
                                      required>{{ old('message') }}</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti-email mr-1"></i> Send Reply
                        </button>
                        <small class="text-muted ml-2">Will be sent to {{ $inquiry->email }}</small>
                    </form>
                @endcan
            </div>
        </div>
    </div>
@include('layouts.partials.footer')
