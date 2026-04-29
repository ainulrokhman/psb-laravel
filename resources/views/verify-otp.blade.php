<!doctype html>
<html lang="en">

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!--begin::Global Stylesheets Bundle(mandatory for all pages)-->
    <link href="assets/plugins/global/plugins.bundle.css" rel="stylesheet" type="text/css" />
    <link href="assets/css/style.bundle.css" rel="stylesheet" type="text/css" />
    <!--end::Global Stylesheets Bundle-->

    <title>{{ $title ?? 'Verifikasi OTP' }}</title>
    <style>
        body.login-bg {
            background-image: url('{{ asset('assets/media/images/bg.jpg') }}');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
    </style>
</head>

<body class="login-bg">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-lg border-0">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <div class="mb-3">
                                <i class="fas fa-shield-alt text-primary" style="font-size: 3rem;"></i>
                            </div>
                            <h3 class="card-title text-primary">Verifikasi OTP</h3>
                            <p class="text-muted">Masukkan kode verifikasi yang dikirim ke WhatsApp Anda</p>
                            <p class="text-muted">
                                <strong>{{ $phone }}</strong>
                            </p>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        <form action="{{ route('verify-otp.post') }}" method="post" id="otpForm">
                            @csrf
                            <div class="mb-4">
                                <label for="otp_code" class="form-label">Kode OTP (6 digit)</label>
                                <input type="text"
                                    class="form-control form-control-lg text-center @error('otp_code') is-invalid @enderror"
                                    id="otp_code" name="otp_code" placeholder="000000" maxlength="6"
                                    pattern="[0-9]{6}" required autocomplete="off">
                                @error('otp_code')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="d-grid gap-2 mb-3">
                                <button type="submit" class="btn btn-primary btn-lg" id="verifyBtn">
                                    <i class="fas fa-check me-2"></i>
                                    Verifikasi OTP
                                </button>
                            </div>

                            <div class="text-center">
                                <p class="text-muted mb-2">Tidak menerima kode?</p>
                                <form action="{{ route('resend-otp') }}" method="post" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary" id="resendBtn">
                                        <i class="fas fa-redo me-2"></i>
                                        Kirim Ulang OTP
                                    </button>
                                </form>
                            </div>

                            <div class="text-center mt-4">
                                <a href="{{ route('login') }}" class="text-decoration-none">
                                    <i class="fas fa-arrow-left me-2"></i>
                                    Kembali ke Login
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Countdown Timer -->
                <div class="text-center mt-3">
                    <small class="text-muted">
                        OTP akan expired dalam: <span id="countdown" class="text-danger fw-bold">5:00</span>
                    </small>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const otpInput = document.getElementById('otp_code');
            const verifyBtn = document.getElementById('verifyBtn');
            const resendBtn = document.getElementById('resendBtn');
            const countdownElement = document.getElementById('countdown');

            // Auto-format OTP input (numbers only)
            otpInput.addEventListener('input', function(e) {
                e.target.value = e.target.value.replace(/[^0-9]/g, '');

                // Auto-submit when 6 digits are entered
                if (e.target.value.length === 6) {
                    document.getElementById('otpForm').submit();
                }
            });

            // Countdown timer
            let timeLeft = 300; // 5 minutes in seconds
            const countdown = setInterval(function() {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                countdownElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;

                timeLeft--;

                if (timeLeft < 0) {
                    clearInterval(countdown);
                    countdownElement.textContent = 'Expired';
                    countdownElement.className = 'text-danger fw-bold';
                    resendBtn.disabled = false;
                    resendBtn.innerHTML = '<i class="fas fa-redo me-2"></i>Kirim Ulang OTP';
                }
            }, 1000);

            // Disable resend button initially
            resendBtn.disabled = true;
            resendBtn.innerHTML = '<i class="fas fa-clock me-2"></i>Tunggu 1 menit';

            // Enable resend button after 1 minute
            setTimeout(function() {
                resendBtn.disabled = false;
                resendBtn.innerHTML = '<i class="fas fa-redo me-2"></i>Kirim Ulang OTP';
            }, 60000);

            // Form submission loading state
            document.getElementById('otpForm').addEventListener('submit', function() {
                verifyBtn.disabled = true;
                verifyBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memverifikasi...';
            });
        });
    </script>

    <!--begin::Global Javascript Bundle(mandatory for all pages)-->
    <script src="assets/plugins/global/plugins.bundle.js"></script>
    <script src="assets/js/scripts.bundle.js"></script>
    <!--end::Global Javascript Bundle-->
</body>

</html>
