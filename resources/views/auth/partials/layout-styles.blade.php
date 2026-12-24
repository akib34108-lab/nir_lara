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

    .auth-brand-panel::before,
    .auth-brand-panel::after {
        content: "";
        position: absolute;
        border: 1px solid rgba(255,255,255,.09);
        border-radius: 50%;
    }

    .auth-brand-panel::before {
        width: 350px;
        height: 350px;
        right: -150px;
        top: 80px;
    }

    .auth-brand-panel::after {
        width: 250px;
        height: 250px;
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
        color: #fff;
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

    .auth-register a {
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
    }
</style>
