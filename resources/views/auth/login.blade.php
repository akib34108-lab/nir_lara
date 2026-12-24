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
        padding: 55px 65px;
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
        margin-bottom: 32px;
    }

    .form-group {
        margin-bottom: 21px;
    }

    .form-group label {
        color: #34425a;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 9px;
    }

    .auth-input {
        height: 50px;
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

    .auth-options {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 5px 0 25px;
        font-size: 13px;
    }

    .auth-remember {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #8490a3;
        cursor: pointer;
    }

    .auth-remember input {
        width: 16px;
        height: 16px;
        margin: 0;
        accent-color: #f28c28;
        cursor: pointer;
    }

    .auth-remember input:focus-visible {
        outline: 2px solid #315b96;
        outline-offset: 2px;
    }

    .auth-remember label {
        margin: 0;
        color: inherit;
        font-size: inherit;
        font-weight: 400;
        cursor: pointer;
    }

    .auth-options a,
    .auth-register a {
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

    .auth-register {
        text-align: center;
        color: #8490a3;
        font-size: 13px;
        margin-top: 30px;
    }

    .auth-demo-button {
        margin-top: 12px;
        height: 45px;
        border: 1px solid #315b96;
        border-radius: 8px;
        background: #fff;
        color: #315b96;
        font-size: 13px;
        font-weight: 700;
    }

    .auth-demo-button:hover {
        background: #f3f6fb;
        color: #1d365c;
    }

    .demo-credentials-dialog {
        width: min(440px, calc(100% - 30px));
        padding: 0;
        border: 0;
        border-radius: 14px;
        color: #34425a;
        box-shadow: 0 18px 55px rgba(20, 35, 60, .25);
    }

    .demo-credentials-dialog::backdrop {
        background: rgba(15, 27, 45, .6);
    }

    .demo-dialog-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 20px 24px;
        background: #1d365c;
        color: #fff;
    }

    .demo-dialog-header h4 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
    }

    .demo-dialog-close {
        border: 0;
        background: transparent;
        color: #fff;
        font-size: 26px;
        line-height: 1;
    }

    .demo-dialog-body {
        padding: 24px;
    }

    .demo-credential {
        display: flex;
        flex-direction: column;
        gap: 5px;
        margin-top: 14px;
        padding: 12px 14px;
        border: 1px solid #e0e5ed;
        border-radius: 8px;
        background: #f8f9fc;
    }

    .demo-credential span {
        color: #8490a3;
        font-size: 12px;
        font-weight: 600;
    }

    .demo-credential code {
        color: #172b4d;
        font-size: 15px;
    }

    .demo-access-note {
        margin: 18px 0 0;
        color: #8490a3;
        font-size: 12px;
        line-height: 1.6;
    }

    .auth-divider {
        display: flex;
        align-items: center;
        gap: 12px;
        color: #a0aaba;
        font-size: 12px;
        margin: 27px 0;
    }

    .auth-divider::before,
    .auth-divider::after {
        content: "";
        height: 1px;
        background: #e8ebf0;
        flex: 1;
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
            padding: 55px 45px;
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
            padding: 40px 23px;
        }

        .auth-heading h3 {
            font-size: 24px;
        }

        .auth-options {
            flex-wrap: wrap;
            gap: 12px;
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
                    Welcome to <span>Nirmanic</span>
                </h1>

                <p>
                    Manage your construction projects, teams, resources
                    and business operations through one powerful platform.
                </p>

                <div class="brand-features">
                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Manage Your Projects with Ease
                    </div>

                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Streamline HR & Teams
                    </div>

                    <div class="brand-feature">
                        <i class="ti-check-box"></i>
                        Track Progress in Real-Time
                    </div>
                </div>
            </div>

            <div class="brand-footer">
                © {{ date('Y') }} Nirmanic. Building Excellence, Creating Value.
            </div>

        </div>

        <!-- Right Login Panel -->
        <div class="auth-form-panel">

            <div class="auth-heading">
                <h3>Welcome Back!</h3>
                <p>Sign in to access your Nirmanic dashboard.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="form-group">
                    <label>Email Address</label>
                    <input
                        type="email"
                        name="email"
                        class="form-control auth-input"
                        placeholder="Enter your email address"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                    >
                </div>

                <div class="form-group">
                    <label>Password</label>

                    <div class="input-group">
                        <input
                            type="password"
                            name="password"
                            class="form-control auth-input"
                            id="exampleInputPassword1"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                        >

                        <div class="input-group-append">
                            <span class="input-group-text"
                                  onclick="togglePassword('exampleInputPassword1', this)">
                                <i class="ti-eye"></i>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="auth-options">
                    <div class="auth-remember">
                        <input id="remember" type="checkbox" name="remember"
                               value="1"
                               {{ old('remember') ? 'checked' : '' }}>
                        <label for="remember">Remember me</label>
                    </div>

                    <a href="{{ route('password.request') }}">
                        Forgot Password?
                    </a>
                </div>

                <button type="submit"
                        class="btn btn-block auth-submit">
                    SIGN IN
                    <i class="ti-arrow-right ml-2"></i>
                </button>

                <div class="auth-register">
                    Don't have an account?
                    <a href="{{ route('register') }}">Create an Account</a>
                    <button type="button" class="btn btn-block auth-demo-button" id="show-demo-credentials">
                        Try Demo Account
                    </button>
                </div>

            </form>

            <dialog class="demo-credentials-dialog" id="demo-credentials-dialog"
                    aria-labelledby="demo-credentials-title">
                <div class="demo-dialog-header">
                    <h4 id="demo-credentials-title">Demo Account Credentials</h4>
                    <button type="button" class="demo-dialog-close" id="close-demo-credentials"
                            aria-label="Close dialog">&times;</button>
                </div>
                <div class="demo-dialog-body">
                    <p>Use these credentials to try the project:</p>
                    <div class="demo-credential">
                        <span>Email</span>
                        <code>admin@example.com</code>
                    </div>
                    <div class="demo-credential">
                        <span>Password</span>
                        <code>admin1234</code>
                    </div>
                    <p class="demo-access-note">
                        This is shared demo access. Please do not enter personal or sensitive information.
                    </p>
                </div>
            </dialog>

        </div>
    </div>
</div>

<script src="{{ asset('assets/js/custom-js/eye-button.js') }}"></script>
<script>
    const demoCredentialsDialog = document.getElementById('demo-credentials-dialog');

    document.getElementById('show-demo-credentials').addEventListener('click', function () {
        demoCredentialsDialog.showModal();
    });

    document.getElementById('close-demo-credentials').addEventListener('click', function () {
        demoCredentialsDialog.close();
    });
</script>
