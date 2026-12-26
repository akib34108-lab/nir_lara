@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="card-title mb-0">Edit {{ $worker->worker_code }}</h4>
            <a class="btn btn-light" href="{{ route('site-workers.show', $worker) }}">Back</a>
        </div>
        <form method="POST" action="{{ route('site-workers.update', $worker) }}" class="row">
            @csrf
            @method('PUT')
            <div class="form-group col-md-4"><label>Name</label><input class="form-control" name="name" value="{{ old('name', $worker->name) }}" required></div>
            <div class="form-group col-md-4"><label>Contractor</label><input class="form-control" name="contractor_name" value="{{ old('contractor_name', $worker->contractor_name) }}"></div>
            <div class="form-group col-md-4"><label>Phone</label><input class="form-control" name="phone" value="{{ old('phone', $worker->phone) }}" required></div>
            <div class="form-group col-md-6">
                <label for="user_id">Existing Login Account (optional)</label>
                <select id="user_id" class="form-control" name="user_id">
                    <option value="">No linked account</option>
                    @foreach($accountUsers as $account)
                        <option value="{{ $account->id }}" @selected(old('user_id', $worker->user_id) == $account->id)>
                            {{ $account->name }} ({{ $account->email }})
                        </option>
                    @endforeach
                </select>
                <small class="form-text text-muted">Linking an account does not grant roles or permissions.</small>
                @error('user_id')<small class="text-danger">{{ $message }}</small>@enderror
            </div>
            <div class="form-group col-md-4"><label>NID</label><input class="form-control" name="nid_number" value="{{ old('nid_number', $worker->nid_number) }}"></div>
            <div class="form-group col-md-4"><label>Joining date</label><input class="form-control" type="date" name="joining_date" value="{{ old('joining_date', $worker->joining_date?->format('Y-m-d')) }}"></div>
            <div class="form-group col-md-4">
                <label>Status</label>
                <select class="form-control" name="status" required>
                    <option value="active" @selected(old('status', $worker->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $worker->status) === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">Save Changes</button>
                <a class="btn btn-light" href="{{ route('site-workers.show', $worker) }}">Cancel</a>
            </div>
        </form>
    </div></div>
@include('layouts.partials.footer')
