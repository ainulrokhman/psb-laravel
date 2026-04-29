<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="/assets/plugins/global/plugins.bundle.css" rel="stylesheet" type="text/css" />
    <link href="/assets/css/style.bundle.css" rel="stylesheet" type="text/css" />

    <title>Reset PIN - {{ $appSettings['name'] ?? 'PSB Online' }}</title>
    <link rel="shortcut icon" href="{{ $appSettings['favicon'] ?? '/assets/media/favicon.ico' }}" />

    <!--begin::Dynamic Theme CSS-->
    <style>
        {!! $themeCSS ?? '' !!}
    </style>
    <!--end::Dynamic Theme CSS-->

    <style>
        body.login-bg {
            background-image: url('{{ $appSettings['background_url'] ?? asset('assets/media/images/bg.jpg') }}');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }

        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            max-width: 500px;
            width: 100%;
        }

        .btn-primary {
            background-color: var(--bs-primary);
            border-color: var(--bs-primary);
        }

        .btn-primary:hover {
            background-color: var(--bs-primary-active);
            border-color: var(--bs-primary-active);
        }

        .otp-input {
            font-size: 1.5rem;
            letter-spacing: 0.5rem;
            text-align: center;
        }
    </style>
</head>

<body class="login-bg">
    <div class="login-wrapper">
        <div class="login-card">
            <div class="card-body p-10">
                <!-- Header -->
                <div class="text-center mb-10">
                    <h1 class="text-gray-900 fw-bolder mb-3">Reset PIN</h1>
                    <div class="text-gray-500 fw-semibold fs-6">
                        Masukkan kode OTP yang dikirim ke<br>
                        <span class="text-gray-800 fw-bold">{{ $phone }}</span>
                    </div>
                </div>

                <!-- Alert Messages -->
                @if (session('success'))
                    <div class="alert alert-success d-flex align-items-center mb-5">
                        <i class="ki-outline ki-shield-tick fs-2hx text-success me-4"></i>
                        <div class="d-flex flex-column">
                            <h4 class="mb-1 text-success">Berhasil</h4>
                            <span>{{ session('success') }}</span>
                        </div>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger d-flex align-items-center mb-5">
                        <i class="ki-outline ki-information-5 fs-2hx text-danger me-4"></i>
                        <div class="d-flex flex-column">
                            <h4 class="mb-1 text-danger">Gagal</h4>
                            <span>{{ session('error') }}</span>
                        </div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Form -->
                <form action="{{ route('forgot-pin.reset') }}" method="POST" class="form w-100" id="resetPinForm">
                    @csrf

                    <!-- OTP Code -->
                    <div class="fv-row mb-8">
                        <label class="form-label fw-bold text-gray-900 fs-6 required">Kode OTP</label>
                        <input type="text" name="otp_code"
                            class="form-control form-control-lg form-control-solid otp-input @error('otp_code') is-invalid @enderror"
                            placeholder="000000" value="{{ old('otp_code') }}" maxlength="6" required autofocus />
                        @error('otp_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Kode OTP terdiri dari 6 digit angka</div>
                    </div>

                    <!-- New PIN -->
                    <div class="fv-row mb-8">
                        <label class="form-label fw-bold text-gray-900 fs-6 required">PIN Baru</label>
                        <div class="input-group input-group-lg input-group-solid">
                            <input type="password" name="new_pin" id="new_pin"
                                class="form-control @error('new_pin') is-invalid @enderror"
                                placeholder="Minimal 6 karakter" minlength="6" required />
                            <button class="btn btn-secondary" type="button" id="toggleNewPin">
                                <i class="ki-outline ki-eye fs-2"></i>
                            </button>
                        </div>
                        @error('new_pin')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Confirm New PIN -->
                    <div class="fv-row mb-8">
                        <label class="form-label fw-bold text-gray-900 fs-6 required">Konfirmasi PIN Baru</label>
                        <div class="input-group input-group-lg input-group-solid">
                            <input type="password" name="new_pin_confirmation" id="new_pin_confirmation"
                                class="form-control @error('new_pin_confirmation') is-invalid @enderror"
                                placeholder="Masukkan ulang PIN baru" minlength="6" required />
                            <button class="btn btn-secondary" type="button" id="toggleConfirmPin">
                                <i class="ki-outline ki-eye fs-2"></i>
                            </button>
                        </div>
                        @error('new_pin_confirmation')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Submit Button -->
                    <div class="d-grid mb-5">
                        <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                            <i class="ki-outline ki-check fs-2 me-2"></i>
                            Reset PIN
                        </button>
                    </div>

                    <!-- Resend OTP -->
                    <div class="text-center mb-5">
                        <span class="text-gray-600">Tidak menerima kode?</span>
                        <form action="{{ route('forgot-pin.resend-otp') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-link link-primary fw-semibold p-0">
                                Kirim Ulang OTP
                            </button>
                        </form>
                    </div>

                    <!-- Back to Login -->
                    <div class="text-center">
                        <a href="{{ route('login') }}" class="link-primary fw-semibold">
                            <i class="ki-outline ki-arrow-left fs-4 me-1"></i>
                            Kembali ke Login
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="/assets/plugins/global/plugins.bundle.js"></script>
    <script src="/assets/js/scripts.bundle.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle password visibility for new PIN
            const toggleNewPin = document.getElementById('toggleNewPin');
            if (toggleNewPin) {
                toggleNewPin.addEventListener('click', function() {
                    const input = document.getElementById('new_pin');
                    const icon = this.querySelector('i');
                    if (input && icon) {
                        if (input.type === 'password') {
                            input.type = 'text';
                            icon.classList.remove('ki-eye');
                            icon.classList.add('ki-eye-slash');
                        } else {
                            input.type = 'password';
                            icon.classList.remove('ki-eye-slash');
                            icon.classList.add('ki-eye');
                        }
                    }
                });
            }

            // Toggle password visibility for confirm PIN
            const toggleConfirmPin = document.getElementById('toggleConfirmPin');
            if (toggleConfirmPin) {
                toggleConfirmPin.addEventListener('click', function() {
                    const input = document.getElementById('new_pin_confirmation');
                    const icon = this.querySelector('i');
                    if (input && icon) {
                        if (input.type === 'password') {
                            input.type = 'text';
                            icon.classList.remove('ki-eye');
                            icon.classList.add('ki-eye-slash');
                        } else {
                            input.type = 'password';
                            icon.classList.remove('ki-eye-slash');
                            icon.classList.add('ki-eye');
                        }
                    }
                });
            }

            // Auto-focus OTP input and format
            const otpInput = document.querySelector('input[name="otp_code"]');
            if (otpInput) {
                otpInput.addEventListener('input', function(e) {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }
        });
    </script>
</body>

</html>
