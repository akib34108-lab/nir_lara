@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">

        <div class="row">
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">

                        <h4 class="card-title">Edit Shareholder</h4>
                        <p class="card-description">
                            Update shareholder information
                        </p>

                        @if($errors->any())
                            <div class="alert alert-danger">
                                <strong>Please correct the highlighted fields.</strong>
                            </div>
                        @endif

                        <form class="forms-sample"
                              method="POST"
                              action="{{ route('share-holders.update', $share_holder->id) }}"
                              enctype="multipart/form-data">

                            @csrf
                            @method('PUT')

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
                                           value="{{ old('shareholder_code', $share_holder->shareholder_code) }}"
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
                                           value="{{ old('name', $share_holder->name) }}"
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
                                           value="{{ old('phone', $share_holder->phone) }}"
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
                                            <option value="{{ $account->id }}" @selected(old('user_id', $share_holder->user_id) == $account->id)>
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
                                           value="{{ old('email', $share_holder->email) }}"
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
                                           value="{{ old('nid_number', $share_holder->nid_number) }}"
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
                                           value="{{ old('date_of_birth', $share_holder->date_of_birth ? $share_holder->date_of_birth->format('Y-m-d') : '') }}">
                                    @error('date_of_birth')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                            </div>

                            <div class="form-group row">

                                {{-- Occupation --}}
                                <div class="col-md-3">
                                    <label class="col-form-label" for="occupation">
                                        Occupation
                                    </label>
                                    <input id="occupation"
                                           type="text"
                                           name="occupation"
                                           class="form-control"
                                           value="{{ old('occupation', $share_holder->occupation) }}"
                                           placeholder="Enter occupation">
                                    @error('occupation')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                {{-- Status --}}
                                <div class="col-md-3">
                                    <label class="col-form-label" for="status">
                                        Status
                                    </label>
                                    <select id="status"
                                            name="status"
                                            class="form-control"
                                            required>
                                        <option value="1" {{ old('status', $share_holder->status) == 1 ? 'selected' : '' }}>
                                            Active
                                        </option>
                                        <option value="2" {{ old('status', $share_holder->status) == 2 ? 'selected' : '' }}>
                                            Inactive
                                        </option>
                                        <option value="3" {{ old('status', $share_holder->status) == 3 ? 'selected' : '' }}>
                                            Pending
                                        </option>
                                        <option value="4" {{ old('status', $share_holder->status) == 4 ? 'selected' : '' }}>
                                            Suspended
                                        </option>
                                    </select>
                                    @error('status')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                {{-- Photo --}}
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

                                    @if($share_holder->photo)
                                        <div class="mt-2">
                                            <small class="d-block text-muted mb-1">
                                                Current Photo:
                                            </small>
                                            <img src="{{ asset('storage/' . $share_holder->photo) }}"
                                                 alt="Shareholder Photo"
                                                 style="width: 90px; height: 90px; object-fit: cover; border-radius: 6px;">
                                        </div>
                                    @endif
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
                                                  placeholder="Enter present address">{{ old('present_address', $share_holder->present_address) }}</textarea>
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
                                                  placeholder="Enter permanent address">{{ old('permanent_address', $share_holder->permanent_address) }}</textarea>
                                        @error('permanent_address')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                    </div>
                                </div>

                            </div>

                            <hr>

                            <button type="submit" class="btn btn-primary mr-2">
                                <i class="ti-save"></i> Update Shareholder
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
