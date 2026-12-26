@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('hr.partials.messages')
    <div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="card-title mb-0">Create Site Worker</h4>
            <a class="btn btn-light" href="{{ route('site-workers.index') }}">Back</a>
        </div>
        <form method="POST" action="{{ route('site-workers.store') }}" class="row">
            @csrf
            <div class="form-group col-md-4"><label>Name</label><input class="form-control" name="name" value="{{ old('name') }}" required></div>
            <div class="form-group col-md-4"><label>Contractor</label><input class="form-control" name="contractor_name" value="{{ old('contractor_name') }}"></div>
            <div class="form-group col-md-4"><label>Phone</label><input class="form-control" name="phone" value="{{ old('phone') }}" required></div>
            <div class="form-group col-md-6">
                <label for="user_id">Existing Login Account (optional)</label>
                <select id="user_id" class="form-control" name="user_id">
                    <option value="">No linked account</option>
                    @foreach($accountUsers as $account)
                        <option value="{{ $account->id }}" @selected(old('user_id') == $account->id)>
                            {{ $account->name }} ({{ $account->email }})
                        </option>
                    @endforeach
                </select>
                <small class="form-text text-muted">Linking an account does not grant roles or permissions.</small>
                @error('user_id')<small class="text-danger">{{ $message }}</small>@enderror
            </div>
            <div class="form-group col-md-4"><label>NID</label><input class="form-control" name="nid_number" value="{{ old('nid_number') }}"></div>
            <div class="form-group col-md-4"><label>Joining date</label><input class="form-control" type="date" name="joining_date" value="{{ old('joining_date') }}"></div>
            <div class="form-group col-md-4">
                <label>Status</label>
                <select class="form-control" name="status" required>
                    <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">Create Site Worker</button>
                <a class="btn btn-light" href="{{ route('site-workers.index') }}">Cancel</a>
            </div>
        </form>
    </div></div>
@include('layouts.partials.footer')
