@include('layouts.partials.header')
@include('auth.partials.layout-styles')

<div class="auth-wrapper">
    <div class="auth-container">
        <div class="auth-brand-panel">
            <div class="brand-logo">
                <img src="{{ asset('assets/images/logo.svg') }}" alt="Nirmanic Logo">
            </div>

            <div class="brand-content">
                <div class="welcome-tag">Construction Management System</div>
                <h1>Secure Your <span>Nirmanic</span> Account</h1>
                <p>
                    Choose a new password to protect your account and continue
                    managing your construction projects and business operations.
                </p>

                <div class="brand-features">
                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Set a Strong New Password
                    </div>
                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Protect Your Account
                    </div>
                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Get Back to Your Work
                    </div>
                </div>
            </div>

            <div class="brand-footer">
                © {{ date('Y') }} Nirmanic. Building Excellence, Creating Value.
            </div>
        </div>

        <div class="auth-form-panel">
            <div class="auth-heading">
                <h3>Reset Your Password</h3>
                <p>Enter your email address and choose a new password.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        class="form-control auth-input @error('email') is-invalid @enderror"
                        value="{{ $email ?? old('email') }}"
                        placeholder="Enter your email address"
                        required
                        autofocus
                        autocomplete="email"
                    >
                    @error('email')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">New Password</label>
                    <div class="input-group">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="form-control auth-input @error('password') is-invalid @enderror"
                            placeholder="Enter a new password"
                            required
                            autocomplete="new-password"
                        >
                        <div class="input-group-append">
                            <span class="input-group-text" onclick="togglePassword('password', this)">
                                <i class="ti-eye"></i>
                            </span>
                        </div>
                    </div>
                    @error('password')
                        <span class="text-danger small">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password-confirm">Confirm New Password</label>
                    <div class="input-group">
                        <input
                            id="password-confirm"
                            type="password"
                            name="password_confirmation"
                            class="form-control auth-input"
                            placeholder="Confirm your new password"
                            required
                            autocomplete="new-password"
                        >
                        <div class="input-group-append">
                            <span class="input-group-text" onclick="togglePassword('password-confirm', this)">
                                <i class="ti-eye"></i>
                            </span>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-block auth-submit">
                    RESET PASSWORD
                    <i class="ti-arrow-right ml-2"></i>
                </button>

                <div class="auth-register">
                    <a href="{{ route('login') }}">Back to Sign In</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('assets/js/custom-js/eye-button.js') }}"></script>
