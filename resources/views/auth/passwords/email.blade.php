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
                    Reset your password securely and get back to managing
                    your construction projects, teams and business operations.
                </p>

                <div class="brand-features">
                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Secure Password Recovery
                    </div>
                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Return to Your Projects
                    </div>
                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Keep Your Account Protected
                    </div>
                </div>
            </div>

            <div class="brand-footer">
                © {{ date('Y') }} Nirmanic. Building Excellence, Creating Value.
            </div>
        </div>

        <div class="auth-form-panel">
            <div class="auth-heading">
                <h3>Forgot Password?</h3>
                <p>Enter your registered email address to receive a password reset link.</p>
            </div>

            @if (session('status'))
                <div class="alert alert-success" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        class="form-control auth-input @error('email') is-invalid @enderror"
                        placeholder="Enter your email address"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                    >
                    @error('email')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="btn btn-block auth-submit">
                    SEND RESET LINK
                    <i class="ti-arrow-right ml-2"></i>
                </button>

                <div class="auth-register">
                    Remember your password?
                    <a href="{{ route('login') }}">Sign In</a>
                </div>
            </form>
        </div>
    </div>
</div>
