<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="assets/plugins/global/plugins.bundle.css" rel="stylesheet" type="text/css" />
    <link href="assets/css/style.bundle.css" rel="stylesheet" type="text/css" />

    <title>Lupa PIN - {{ $appSettings['name'] ?? 'PSB Online' }}</title>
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
    </style>
</head>

<body class="login-bg">
    <div class="login-wrapper">
        <div class="login-card">
            <div class="card-body p-10">
                <!-- Header -->
                <div class="text-center mb-10">
                    <h1 class="text-gray-900 fw-bolder mb-3">Lupa PIN</h1>
                    <div class="text-gray-500 fw-semibold fs-6">
                        Masukkan nomor HP Anda untuk menerima kode OTP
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
                <form action="{{ route('forgot-pin.send-otp') }}" method="POST" class="form w-100">
                    @csrf

                    <!-- Phone Number -->
                    <div class="fv-row mb-8">
                        <label class="form-label fw-bold text-gray-900 fs-6 required">Nomor HP</label>
                        <input type="text" name="phone"
                            class="form-control form-control-lg form-control-solid @error('phone') is-invalid @enderror"
                            placeholder="Contoh: 081234567890" value="{{ old('phone') }}" required autofocus />
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Gunakan nomor HP yang terdaftar saat mendaftar</div>
                    </div>

                    <!-- Submit Button -->
                    <div class="d-grid mb-5">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="ki-outline ki-sms fs-2 me-2"></i>
                            Kirim Kode OTP
                        </button>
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

    <script src="assets/plugins/global/plugins.bundle.js"></script>
    <script src="assets/js/scripts.bundle.js"></script>
</body>

</html>
