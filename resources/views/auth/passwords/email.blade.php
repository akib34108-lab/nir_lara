@include('layouts.partials.header')

<style>
    .auth-wrapper {
        min-height: 100vh;
        display: flex;
        background: #f5f7fb;
    }

    .auth-left {
        width: 50%;
        background: linear-gradient(135deg, #101c35, #1c3155);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 60px;
        position: relative;
        overflow: hidden;
    }

    .auth-left::before {
        content: "";
        position: absolute;
        width: 450px;
        height: 450px;
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 50%;
        top: -150px;
        right: -150px;
    }

    .auth-left::after {
        content: "";
        position: absolute;
        width: 350px;
        height: 350px;
        border: 1px solid rgba(255,255,255,0.08);
        border-radius: 50%;
        bottom: -120px;
        left: -100px;
    }

    .auth-brand {
        max-width: 480px;
        position: relative;
        z-index: 1;
    }

    .auth-brand img {
        max-width: 180px;
        margin-bottom: 45px;
    }

    .auth-brand h1 {
        font-size: 38px;
        font-weight: 700;
        line-height: 1.3;
        margin-bottom: 20px;
        color: #fff;
    }

    .auth-brand p {
        font-size: 16px;
        line-height: 1.8;
        color: #c5cede;
    }

    .auth-right {
        width: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 50px 25px;
    }

    .auth-form-container {
        width: 100%;
        max-width: 430px;
    }

    .auth-form-container h2 {
        font-size: 30px;
        font-weight: 700;
        color: #17243d;
        margin-bottom: 12px;
    }

    .auth-subtitle {
        color: #7b8495;
        font-size: 15px;
        margin-bottom: 30px;
        line-height: 1.7;
    }

    .auth-form-container label {
        font-weight: 600;
        font-size: 14px;
        color: #344054;
        margin-bottom: 8px;
    }

    .auth-form-container .form-control {
        height: 52px;
        border: 1px solid #e1e5ec;
        border-radius: 8px;
        padding: 12px 15px;
        font-size: 14px;
        box-shadow: none;
    }

    .auth-form-container .form-control:focus {
        border-color: #f28c28;
        box-shadow: 0 0 0 3px rgba(242, 140, 40, 0.10);
    }

    .auth-btn {
        width: 100%;
        height: 52px;
        background: #f28c28;
        color: #fff;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        font-size: 15px;
        transition: 0.3s;
        margin-top: 10px;
    }

    .auth-btn:hover {
        background: #df7715;
        color: #fff;
    }

    .auth-back-link {
        display: inline-block;
        color: #f28c28;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        margin-top: 25px;
    }

    .auth-back-link:hover {
        color: #df7715;
        text-decoration: none;
    }

    .auth-note {
        background: #fff8ef;
        border: 1px solid #ffe5c5;
        border-radius: 8px;
        padding: 14px;
        margin-top: 25px;
        color: #85602f;
        font-size: 13px;
        line-height: 1.6;
    }

    @media (max-width: 991px) {
        .auth-left {
            display: none;
        }

        .auth-right {
            width: 100%;
            min-height: 100vh;
        }
    }

    @media (max-width: 575px) {
        .auth-right {
            padding: 35px 20px;
        }

        .auth-form-container h2 {
            font-size: 26px;
        }
    }
</style>

<div class="auth-wrapper">

    {{-- Left Brand Section --}}
    <div class="auth-left">
        <div class="auth-brand">

            <img src="{{ asset('assets/images/logo.svg') }}" alt="Nirmanic Logo">

            <h1>Secure Your Account Access</h1>

            <p>
                Forgot your password? Don't worry.
                Follow a few simple steps to securely reset your password
                and get back to managing your projects with NIRMANIC.
            </p>

        </div>
    </div>

    {{-- Right Form Section --}}
    <div class="auth-right">
        <div class="auth-form-container">

            <h2>Forgot Password?</h2>

            <p class="auth-subtitle">
                Enter your registered email address.
                We will send you a password reset link.
            </p>

            @if (session('status'))
                <div class="alert alert-success">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST">
                @csrf

                <div class="form-group mb-3">
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        class="form-control @error('email') is-invalid @enderror"
                        placeholder="Enter your registered email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                    >

                    @error('email')
                        <span class="invalid-feedback" role="alert">
                            {{ $message }}
                        </span>
                    @enderror
                </div>

                <button type="submit" class="auth-btn">
                    Send Password Reset Link
                </button>

            </form>

            <div class="text-center">
                <a href="{{ route('login') }}" class="auth-back-link">
                    <i class="fa fa-arrow-left"></i>
                    Back to Login
                </a>
            </div>

            <div class="auth-note">
                <i class="fa fa-shield"></i>
                <strong>Security Notice:</strong>
                For your account security, the password reset link
                will be sent only to your registered email address.
            </div>

        </div>
    </div>