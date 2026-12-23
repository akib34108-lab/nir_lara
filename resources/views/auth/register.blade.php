
@include('layouts.partials.header')

<style>
    body {
        background: #f3f5f9;
        font-family: 'Roboto', sans-serif;
    }

    .auth-wrapper {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 30px 15px;
    }

    .auth-container {
        width: 100%;
        max-width: 1100px;
        min-height: 650px;
        display: flex;
        background: #fff;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 15px 50px rgba(20, 35, 60, .12);
    }

    .auth-brand-panel {
        width: 48%;
        padding: 55px 45px;
        background: linear-gradient(145deg, #101f3c, #1d365c);
        color: #fff;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }

    .auth-brand-panel::before {
        content: "";
        position: absolute;
        width: 350px;
        height: 350px;
        border: 1px solid rgba(255,255,255,.09);
        border-radius: 50%;
        right: -150px;
        top: 80px;
    }

    .auth-brand-panel::after {
        content: "";
        position: absolute;
        width: 250px;
        height: 250px;
        border: 1px solid rgba(255,255,255,.07);
        border-radius: 50%;
        right: -90px;
        bottom: -100px;
    }

    .brand-logo img {
        max-width: 175px;
        max-height: 65px;
        object-fit: contain;
        filter: brightness(0) invert(1);
    }

    .brand-content {
        position: relative;
        z-index: 1;
        margin: 55px 0;
    }

    .brand-content .welcome-tag {
        color: #ff9d32;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-bottom: 18px;
    }

    .brand-content h1 {
        font-size: 37px;
        line-height: 1.3;
        font-weight: 700;
        margin-bottom: 18px;
    }

    .brand-content h1 span {
        color: #ff9d32;
    }

    .brand-content p {
        color: #c2ccdc;
        font-size: 15px;
        line-height: 1.8;
        max-width: 390px;
    }

    .brand-features {
        margin-top: 35px;
    }

    .brand-feature {
        display: flex;
        align-items: center;
        margin-bottom: 17px;
        color: #e0e7f1;
        font-size: 14px;
    }

    .brand-feature i {
        color: #ff9d32;
        font-size: 18px;
        margin-right: 13px;
    }

    .brand-footer {
        position: relative;
        z-index: 1;
        color: #9eacc1;
        font-size: 12px;
        letter-spacing: .5px;
    }

    .auth-form-panel {
        width: 52%;
        padding: 45px 65px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .auth-heading h3 {
        color: #172b4d;
        font-size: 27px;
        font-weight: 700;
        margin-bottom: 9px;
    }

    .auth-heading p {
        color: #8490a3;
        font-size: 14px;
        margin-bottom: 28px;
    }

    .form-group {
        margin-bottom: 17px;
    }

    .form-group label {
        color: #34425a;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .auth-input {
        height: 48px;
        border: 1px solid #e0e5ed;
        border-radius: 8px;
        padding: 10px 15px;
        font-size: 14px;
        box-shadow: none !important;
    }

    .auth-input:focus {
        border-color: #315b96;
    }

    .input-group .auth-input {
        border-radius: 8px 0 0 8px;
    }

    .input-group-text {
        background: #fff;
        border: 1px solid #e0e5ed;
        border-left: 0;
        border-radius: 0 8px 8px 0;
        cursor: pointer;
        color: #7c899d;
    }

    .terms-section {
        margin: 20px 0;
        font-size: 13px;
    }

    .terms-section a {
        color: #315b96;
        font-weight: 600;
        text-decoration: none;
    }

    .auth-submit {
        height: 51px;
        border: none;
        border-radius: 8px;
        background: #f28c28;
        color: #fff;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: 1px;
        transition: .3s;
    }

    .auth-submit:hover {
        background: #dc7416;
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 7px 18px rgba(242,140,40,.25);
    }

    .auth-login {
        text-align: center;
        color: #8490a3;
        font-size: 13px;
        margin-top: 25px;
    }

    .auth-login a {
        color: #315b96;
        font-weight: 600;
        text-decoration: none;
    }

    @media (max-width: 991px) {
        .auth-container {
            max-width: 650px;
        }

        .auth-brand-panel {
            display: none;
        }

        .auth-form-panel {
            width: 100%;
            padding: 45px;
        }
    }

    @media (max-width: 575px) {
        .auth-wrapper {
            padding: 15px;
        }

        .auth-container {
            min-height: auto;
            border-radius: 12px;
        }

        .auth-form-panel {
            padding: 35px 23px;
        }

        .auth-heading h3 {
            font-size: 24px;
        }
    }
</style>

<div class="auth-wrapper">
    <div class="auth-container">

        <!-- Left Branding Panel -->
        <div class="auth-brand-panel">

            <div class="brand-logo">
                <img src="{{ asset('assets/images/logo.svg') }}" alt="Nirmanic Logo">
            </div>

            <div class="brand-content">
                <div class="welcome-tag">Construction Management System</div>

                <h1>
                    Build Your Future with <span>Nirmanic</span>
                </h1>

                <p>
                    Join Nirmanic and experience a smarter way to manage
                    construction projects, teams, resources and business operations.
                </p>

                <div class="brand-features">
                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Centralized Project Management
                    </div>

                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Efficient Team Collaboration
                    </div>

                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Smarter Business Operations
                    </div>
                </div>
            </div>

            <div class="brand-footer">
                © {{ date('Y') }} Nirmanic. Building Excellence, Creating Value.
            </div>

        </div>

        <!-- Right Registration Panel -->
        <div class="auth-form-panel">

            <div class="auth-heading">
                <h3>Create Your Account</h3>
                <p>Get started with your Nirmanic account.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0 pl-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register') }}">
                @csrf

                <div class="form-group">
                    <label>Full Name</label>
                    <input
                        type="text"
                        name="name"
                        class="form-control auth-input"
                        placeholder="Enter your full name"
                        value="{{ old('name') }}"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input
                        type="email"
                        name="email"
                        class="form-control auth-input"
                        placeholder="Enter your email address"
                        value="{{ old('email') }}"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Password</label>

                    <div class="input-group">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="form-control auth-input @error('password') is-invalid @enderror"
                            placeholder="Create a password"
                            required
                            autocomplete="new-password"
                        >

                        <div class="input-group-append">
                            <span class="input-group-text"
                                  onclick="togglePassword('password', this)">
                                <i class="ti-eye"></i>
                            </span>
                        </div>
                    </div>

                    @error('password')
                        <span class="text-danger small">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>

                    <div class="input-group">
                        <input
                            id="password-confirm"
                            type="password"
                            name="password_confirmation"
                            class="form-control auth-input"
                            placeholder="Confirm your password"
                            required
                            autocomplete="new-password"
                        >

                        <div class="input-group-append">
                            <span class="input-group-text"
                                  onclick="togglePassword('password-confirm', this)">
                                <i class="ti-eye"></i>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="terms-section">
                    <div class="form-check">
                        <label class="form-check-label text-muted">
                            <input type="checkbox" name="terms"
                                   class="form-check-input" required>
                            I agree to all
                            <a href="#">Terms & Conditions</a>
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-block auth-submit">
                    CREATE ACCOUNT
                    <i class="ti-arrow-right ml-2"></i>
                </button>

                <div class="auth-login">
                    Already have an account?
                    <a href="{{ route('login') }}">Sign In</a>
                </div>

            </form>

        </div>
    </div>
</div>

<script src="{{ asset('assets/js/custom-js/eye-button.js') }}"></script>
