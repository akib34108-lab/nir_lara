
@include('layouts.partials.header')

@include('layouts.partials.navbar')

@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        @if($errors->any())
                            <div class="alert alert-danger">
                                <strong>Please correct the highlighted fields.</strong>
                            </div>
                        @endif

                        <form class="forms-sample"
                              method="POST"
                              action="{{ route('share-holders.store') }}"
                              enctype="multipart/form-data">

                            @csrf

                            {{-- Personal Information --}}
                            <h5 class="mb-3">Personal Information</h5>
                            <hr>

                            <div class="form-group row">

                                <div class="col-md-4">
                                    <label class="col-form-label" for="shareholder_code">
                                        Shareholder Code
                                    </label>
                                    <input id="shareholder_code"
                                           type="text"
                                           name="shareholder_code"
                                           class="form-control"
                                           value="{{ old('shareholder_code') }}"
                                           placeholder="Enter shareholder code"
                                           required>
                                    @error('shareholder_code')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="col-form-label" for="name">
                                        Full Name
                                    </label>
                                    <input id="name"
                                           type="text"
                                           name="name"
                                           class="form-control"
                                           value="{{ old('name') }}"
                                           placeholder="Enter full name"
                                           required>
                                    @error('name')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="col-form-label" for="phone">
                                        Phone Number
                                    </label>
                                    <input id="phone"
                                           type="text"
                                           name="phone"
                                           class="form-control"
                                           value="{{ old('phone') }}"
                                           placeholder="Enter phone number"
                                           required>
                                    @error('phone')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                            </div>

                            <div class="form-group row">

                                <div class="col-md-4">
                                    <label class="col-form-label" for="user_id">
                                        Existing Shareholder Account
                                    </label>
                                    <select id="user_id"
                                            name="user_id"
                                            class="form-control">
                                        <option value="">No linked account</option>
                                        @foreach($shareholderUsers as $account)
                                            <option value="{{ $account->id }}" @selected(old('user_id') == $account->id)>
                                                {{ $account->name }} ({{ $account->email }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">
                                        Only existing accounts with the Shareholder role are listed. This does not create or promote an account.
                                    </small>
                                    @error('user_id')
                                        <small class="text-danger d-block">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="col-form-label" for="email">
                                        Email Address
                                    </label>
                                    <input id="email"
                                           type="email"
                                           name="email"
                                           class="form-control"
                                           value="{{ old('email') }}"
                                           placeholder="Enter email address">
                                    @error('email')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="col-form-label" for="nid_number">
                                        NID Number
                                    </label>
                                    <input id="nid_number"
                                           type="text"
                                           name="nid_number"
                                           class="form-control"
                                           value="{{ old('nid_number') }}"
                                           placeholder="Enter NID number">
                                    @error('nid_number')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="col-form-label" for="date_of_birth">
                                        Date of Birth
                                    </label>
                                    <input id="date_of_birth"
                                           type="date"
                                           name="date_of_birth"
                                           class="form-control"
                                           value="{{ old('date_of_birth') }}">
                                    @error('date_of_birth')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                            </div>

                            <div class="form-group row">
                                <div class="col-md-3">
                                    <label class="col-form-label" for="occupation">
                                        Occupation
                                    </label>
                                    <input id="occupation"
                                        type="text"
                                        name="occupation"
                                        class="form-control"
                                        value="{{ old('occupation') }}"
                                        placeholder="Enter occupation">
                                    @error('occupation')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-3">
                                    <label class="col-form-label" for="status">
                                        Status
                                    </label>
                                    <select id="status"
                                            name="status"
                                            class="form-control"
                                            required>
                                        <option value="1" {{ old('status', 1) == 1 ? 'selected' : '' }}>
                                            Active
                                        </option>
                                        <option value="2" {{ old('status') == 2 ? 'selected' : '' }}>
                                            Inactive
                                        </option>
                                        <option value="3" {{ old('status') == 3 ? 'selected' : '' }}>
                                            Pending
                                        </option>
                                        <option value="4" {{ old('status') == 4 ? 'selected' : '' }}>
                                            Suspended
                                        </option>
                                    </select>
                                    @error('status')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="col-form-label" for="photo">
                                        Shareholder Photo
                                    </label>
                                    <input id="photo"
                                        type="file"
                                        name="photo"
                                        class="form-control"
                                        accept=".jpg,.jpeg,.png,.webp">
                                    <small class="text-muted">
                                        Allowed: JPG, JPEG, PNG, WEBP (Maximum 2 MB)
                                    </small>
                                    @error('photo')
                                        <small class="text-danger d-block">{{ $message }}</small>
                                    @enderror
                                </div>

                            </div>

                            {{-- Address Information --}}
                            <h5 class="mb-3 mt-4">Address Information</h5>
                            <hr>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="col-form-label" for="present_address">
                                            Present Address
                                        </label>
                                        <textarea id="present_address"
                                                name="present_address"
                                                class="form-control"
                                                rows="3"
                                                placeholder="Enter present address">{{ old('present_address') }}</textarea>
                                        @error('present_address')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="col-form-label" for="permanent_address">
                                            Permanent Address
                                        </label>
                                        <textarea id="permanent_address"
                                                name="permanent_address"
                                                class="form-control"
                                                rows="3"
                                                placeholder="Enter permanent address">{{ old('permanent_address') }}</textarea>
                                        @error('permanent_address')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <button type="submit" class="btn btn-primary mr-2">
                                <i class="ti-save"></i> Save Shareholder
                            </button>

                            <a href="{{ route('share-holders.index') }}"
                               class="btn btn-light">
                                <i class="ti-arrow-left"></i> Cancel
                            </a>

                        </form>

                    </div>
                </div>
            </div>
        </div>

    </div>


@include('layouts.partials.footer')
