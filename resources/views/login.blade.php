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

    <!--begin::Dynamic Theme CSS-->
    <style>
        {!! $themeCSS ?? '' !!}
    </style>
    <!--end::Dynamic Theme CSS-->

    <title>{{ $appSettings['name'] ?? 'PSB Online' }} -
        {{ $appSettings['description'] ?? 'Sistem Pendaftaran Santri Baru Online' }}</title>
    <link rel="shortcut icon" href="{{ $appSettings['favicon'] ?? '/assets/media/favicon.ico' }}" />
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
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .login-header {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .login-title {
            font-size: 2rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .login-subtitle {
            color: #6c757d;
            font-size: 1rem;
        }

        .nav-pills .nav-link {
            border-radius: 8px;
            font-weight: 500;
            padding: 10px 20px;
            transition: all 0.2s ease;
            border: 1px solid #e9ecef;
        }

        .nav-pills .nav-link.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }

        .nav-pills .nav-link:not(.active) {
            color: #6c757d;
            background: #f8f9fa;
        }

        .form-floating>.form-control {
            border-radius: 8px;
            border: 1px solid #ced4da;
            padding: 10px 12px;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .form-floating>.form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .form-floating>label {
            color: #6c757d;
            font-weight: 400;
            font-size: 0.9rem;
        }

        .btn-login {
            background: #007bff;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            font-size: 1rem;
            transition: all 0.2s ease;
        }

        .btn-login:hover {
            background: #0056b3;
            transform: none;
        }

        .alert {
            border-radius: 6px;
            border: none;
            font-weight: 400;
            font-size: 0.9rem;
        }

        .form-select {
            border-radius: 8px;
            border: 1px solid #ced4da;
            padding: 10px 12px;
            transition: all 0.2s ease;
        }

        .form-select:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .input-group .btn {
            border-radius: 0 6px 6px 0;
            border: 1px solid #ced4da;
            border-left: none;
        }

        .input-group .form-control {
            border-radius: 6px 0 0 6px;
        }

        .form-text {
            color: #6c757d;
            font-size: 0.85rem;
        }

        @media (max-width: 768px) {
            .login-card {
                margin: 10px;
                border-radius: 12px;
            }

            .login-title {
                font-size: 1.8rem;
            }
        }

        /* Minimal form styling */
        .form-floating>.form-control:not(:placeholder-shown)~label {
            color: #007bff;
        }

        .form-floating>.form-control:focus~label {
            color: #007bff;
        }

        /* Simple loading animation */
        .btn-loading {
            position: relative;
            pointer-events: none;
        }

        .btn-loading::after {
            content: "";
            position: absolute;
            width: 14px;
            height: 14px;
            top: 50%;
            left: 50%;
            margin-left: -7px;
            margin-top: -7px;
            border: 2px solid transparent;
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Simple alert styling */
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        .alert-danger {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        /* Simple tab animation */
        .tab-pane {
            transition: opacity 0.2s ease;
        }

        /* Minimal input focus effects */
        .form-control:focus {
            transform: none;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        /* Simple button hover effects */
        .btn-outline-secondary:hover {
            background: #007bff;
            border-color: #007bff;
            color: white;
        }
    </style>
</head>

<body class="login-bg">
    <div class="login-wrapper">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-6 col-lg-8 col-md-10">
                    <div class="login-card p-5">
                        <!-- Login Header -->
                        <div class="login-header">
                            <h1 class="login-title">{{ $appSettings['name'] ?? 'PSB Online' }}</h1>
                            @if (isset($appSettings['description']))
                                <p class="login-subtitle">{{ $appSettings['description'] }}</p>
                            @endif
                        </div>

                        <!-- Navigation Tabs -->
                        <ul class="nav nav-pills nav-fill mb-3" role="tablist">
                            <li class="nav-item" role="presentation">
                                <a class="nav-link active" data-bs-toggle="tab" href="#login" role="tab"
                                    aria-selected="true">
                                    Masuk
                                </a>
                            </li>
                            <li class="nav-item" role="presentation">
                                <a class="nav-link" data-bs-toggle="tab" href="#register" role="tab"
                                    aria-selected="false">
                                    Daftar Baru
                                </a>
                            </li>
                        </ul>
                        <!-- Tab Content -->
                        <div class="tab-content" id="myTabContent">
                            <!-- Login Tab -->
                            <div class="tab-pane fade show active" id="login" role="tabpanel">
                                @if (session('error'))
                                    <div class="alert alert-danger">
                                        {{ session('error') }}
                                    </div>
                                @endif

                                <form class="d-flex flex-column" action="{{ route('login') }}" method="post">
                                    @csrf

                                    <!-- Phone Number Input -->
                                    <div class="form-floating mb-3">
                                        <input name="phone" type="text" id="phone"
                                            class="@error('phone') is-invalid @enderror form-control"
                                            value="{{ old('phone') }}" placeholder="081234567890" required>
                                        <label for="phone">No Handphone</label>
                                        @error('phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- PIN Input -->
                                    <div class="form-floating mb-3">
                                        <input name="pin" type="password" id="pin"
                                            class="@error('pin') is-invalid @enderror form-control" placeholder="123456"
                                            required>
                                        <label for="pin">PIN</label>
                                        @error('pin')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Login Button -->
                                    <button type="submit" class="btn btn-login w-100">
                                        Masuk
                                    </button>

                                    <!-- Forgot PIN Link -->
                                    <div class="text-center mt-3">
                                        <a href="{{ route('forgot-pin.form') }}"
                                            class="text-muted text-decoration-none">
                                            <small>Lupa PIN?</small>
                                        </a>
                                    </div>
                                </form>
                            </div>
                            <!-- Registration Tab -->
                            <div class="tab-pane fade" id="register" role="tabpanel">
                                <form class="d-flex flex-column" action="{{ route('register') }}" method="post"
                                    enctype="multipart/form-data">
                                    @csrf

                                    <!-- Parent/Guardian Name -->
                                    <div class="form-floating mb-3">
                                        <input name="wali_name" type="text" id="wali_name"
                                            class="@error('wali_name') is-invalid @enderror form-control"
                                            placeholder="Nama Lengkap Orang Tua/Wali" value="{{ old('wali_name') }}"
                                            required>
                                        <label for="wali_name">Nama Lengkap Orang Tua/Wali</label>
                                        @error('wali_name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Phone Number -->
                                    <div class="form-floating mb-3">
                                        <input name="phone" type="number" id="phone_reg"
                                            class="@error('phone') is-invalid @enderror form-control"
                                            placeholder="No WhatsApp Aktif" value="{{ old('phone') }}" required>
                                        <label for="phone_reg">No WhatsApp Aktif</label>
                                        @error('phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Child Name -->
                                    <div class="form-floating mb-3">
                                        <input name="name" type="text" id="name"
                                            class="@error('name') is-invalid @enderror form-control"
                                            placeholder="Nama Lengkap Anak" value="{{ old('name') }}" required>
                                        <label for="name">Nama Lengkap Anak</label>
                                        @error('name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Gender -->
                                    <div class="form-floating mb-3">
                                        <select class="@error('jenis_kelamin') is-invalid @enderror form-select"
                                            id="jenis_kelamin" name="jenis_kelamin" required>
                                            <option selected disabled>Pilih Jenis Kelamin</option>
                                            <option value="Laki-laki"
                                                {{ old('jenis_kelamin') == 'Laki-laki' ? 'selected' : '' }}>Laki-laki
                                            </option>
                                            <option value="Perempuan"
                                                {{ old('jenis_kelamin') == 'Perempuan' ? 'selected' : '' }}>Perempuan
                                            </option>
                                        </select>
                                        <label for="jenis_kelamin">Jenis Kelamin</label>
                                        @error('jenis_kelamin')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Education Level -->
                                    <div class="form-floating mb-3">
                                        <select class="@error('jenjang') is-invalid @enderror form-select"
                                            id="jenjang" name="jenjang" required>
                                            <option selected disabled>Pilih Jenjang</option>
                                            @foreach ($jenjang as $item)
                                                <optgroup label="{{ $item->kategori }}">
                                                    @foreach ($item->jenjang as $j)
                                                        <option value="{{ $j->id }}"
                                                            {{ old('jenjang') == $j->id ? 'selected' : '' }}>
                                                            {{ $j->jenjang }}
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                        <label for="jenjang">Mendaftar Ke</label>
                                        @error('jenjang')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Category -->
                                    <div class="form-floating mb-3">
                                        <select class="@error('kategori') is-invalid @enderror form-select"
                                            id="kategori" name="kategori" required>
                                            <option selected disabled>Pilih Kategori</option>
                                            @foreach ($kategori as $item)
                                                <option value="{{ $item->id }}"
                                                    {{ old('kategori') == $item->id ? 'selected' : '' }}>
                                                    {{ $item->kategori }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <label for="kategori">Kategori</label>
                                        @error('kategori')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Upload Akte Kelahiran (Conditional) -->
                                    <div class="mb-3" id="akte-upload-container" style="display: none;">
                                        <label for="akte_kelahiran" class="form-label">Upload Akte Kelahiran</label>
                                        <input type="file"
                                            class="@error('akte_kelahiran') is-invalid @enderror form-control"
                                            id="akte_kelahiran" name="akte_kelahiran" accept=".pdf,.jpg,.jpeg,.png">
                                        <div class="form-text">Format: PDF, JPG, JPEG, PNG (Max: 5MB)</div>
                                        @error('akte_kelahiran')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Referral Code -->
                                    <div class="mb-3">
                                        <div class="input-group">
                                            <input name="referral_code" type="text" id="referralCodeInput"
                                                class="@error('referral_code') is-invalid @enderror form-control"
                                                placeholder="Kode Referral (Opsional)"
                                                value="{{ old('referral_code') }}"
                                                style="text-transform: uppercase;">
                                            <button class="btn btn-outline-secondary" type="button"
                                                onclick="validateReferralCode()">
                                                Cek
                                            </button>
                                        </div>
                                        <div class="form-text mt-1">
                                            Masukkan kode referral jika Anda diundang oleh teman
                                        </div>

                                        <!-- Status Display -->
                                        <div id="referralStatus" class="mt-2">
                                            <div id="referralStatusContent" class="d-none">
                                                <div class="d-flex align-items-center">
                                                    <span id="referralStatusIcon" class="me-2"></span>
                                                    <span id="referralStatusText"></span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Success Message -->
                                        <div id="referralSuccess" class="alert alert-success d-none mt-2"
                                            role="alert">
                                            <div>
                                                <strong>Kode Referral Valid!</strong>
                                                <div id="referralSuccessMessage" class="small"></div>
                                            </div>
                                        </div>

                                        <!-- Error Message -->
                                        <div id="referralError" class="alert alert-danger d-none mt-2"
                                            role="alert">
                                            <div>
                                                <strong>Kode Referral Tidak Valid</strong>
                                                <div id="referralErrorMessage" class="small"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Register Button -->
                                    <button type="submit" class="btn btn-login w-100">
                                        Daftar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--begin::Global Javascript Bundle(mandatory for all pages)-->
    <script src="assets/plugins/global/plugins.bundle.js"></script>
    {{-- <script src="assets/js/scripts.bundle.js"></script> --}}
    <!--end::Global Javascript Bundle-->

    <!-- Enhanced JavaScript for Better UX -->
    <script>
        let validationTimeout;
        let isValidationInProgress = false;

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            // Add loading states to forms
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.classList.add('btn-loading');
                        submitBtn.disabled = true;
                    }
                });
            });

            // Add smooth transitions to tabs
            const tabLinks = document.querySelectorAll('[data-bs-toggle="tab"]');
            tabLinks.forEach(link => {
                link.addEventListener('click', function() {
                    const targetTab = document.querySelector(this.getAttribute('href'));
                    if (targetTab) {
                        targetTab.style.opacity = '0';
                        setTimeout(() => {
                            targetTab.style.opacity = '1';
                        }, 150);
                    }
                });
            });

            // Check titip_akte when jenjang is selected
            const jenjangSelect = document.getElementById('jenjang');
            const akteContainer = document.getElementById('akte-upload-container');
            const akteInput = document.getElementById('akte_kelahiran');

            if (jenjangSelect && akteContainer) {
                jenjangSelect.addEventListener('change', function() {
                    const jenjangId = this.value;
                    if (jenjangId && jenjangId !== 'Pilih Jenjang') {
                        checkTitipAkte(jenjangId);
                    } else {
                        akteContainer.style.display = 'none';
                        akteInput.required = false;
                    }
                });

                // Check on page load if jenjang is already selected
                if (jenjangSelect.value && jenjangSelect.value !== 'Pilih Jenjang') {
                    checkTitipAkte(jenjangSelect.value);
                }
            }
        });

        function checkTitipAkte(jenjangId) {
            const akteContainer = document.getElementById('akte-upload-container');
            const akteInput = document.getElementById('akte_kelahiran');

            fetch('/jenjang/check-titip-akte', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        id: jenjangId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.titip_akte) {
                        akteContainer.style.display = 'block';
                        akteInput.required = true;
                    } else {
                        akteContainer.style.display = 'none';
                        akteInput.required = false;
                        akteInput.value = ''; // Clear file input
                    }
                })
                .catch(error => {
                    console.error('Error checking titip_akte:', error);
                    akteContainer.style.display = 'none';
                    akteInput.required = false;
                });
        }

        function validateReferralCode() {
            const code = document.getElementById('referralCodeInput').value.trim().toUpperCase();
            const inputElement = document.getElementById('referralCodeInput');
            const validateBtn = document.querySelector('button[onclick="validateReferralCode()"]');
            const referralStatus = document.getElementById('referralStatus');
            const referralStatusContent = document.getElementById('referralStatusContent');
            const referralSuccess = document.getElementById('referralSuccess');
            const referralError = document.getElementById('referralError');

            // Prevent multiple simultaneous validations
            if (isValidationInProgress) return;

            // Clear previous states
            clearAllStates();

            if (!code) {
                showStatusMessage('text-muted', 'ki-information-2', 'Masukkan kode referal untuk memvalidasi');
                return;
            }

            // Format code to uppercase
            inputElement.value = code;

            // Show loading state with enhanced animation
            isValidationInProgress = true;
            validateBtn.disabled = true;
            validateBtn.classList.add('btn-loading');
            validateBtn.innerHTML = '<i class="ki-outline ki-loading fs-6 me-1"></i>Memvalidasi...';
            // showStatusMessage('text-warning', 'ki-loading', 'Memvalidasi kode referal...');

            fetch('/referral/validate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        code: code
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Validation response:', data); // Debug log

                    if (data.success) {
                        // Success state
                        inputElement.classList.remove('is-invalid');
                        inputElement.classList.add('is-valid');

                        // Show success message with referrer name
                        const referrerName = data.data && data.data.referrer_name ? data.data.referrer_name : '';
                        showSuccessMessage(referrerName);

                        // Update button to show success
                        validateBtn.classList.remove('btn-loading');
                        validateBtn.innerHTML = '<i class="ki-outline ki-check fs-6 me-1"></i>Valid';
                        validateBtn.classList.remove('btn-outline-secondary');
                        validateBtn.classList.add('btn-success');
                    } else {
                        // Error state
                        inputElement.classList.remove('is-valid');
                        inputElement.classList.add('is-invalid');
                        showErrorMessage(data.message || 'Kode referal tidak valid');

                        // Update button to show error
                        validateBtn.classList.remove('btn-loading');
                        validateBtn.innerHTML = '<i class="ki-outline ki-cross fs-6 me-1"></i>Invalid';
                        validateBtn.classList.remove('btn-outline-secondary', 'btn-success');
                        validateBtn.classList.add('btn-danger');
                    }
                })
                .catch(error => {
                    console.error('Validation error:', error);
                    inputElement.classList.remove('is-valid');
                    inputElement.classList.add('is-invalid');
                    showErrorMessage('Terjadi kesalahan saat memvalidasi kode');

                    // Update button to show error
                    validateBtn.classList.remove('btn-loading');
                    validateBtn.innerHTML = '<i class="ki-outline ki-cross fs-6 me-1"></i>Error';
                    validateBtn.classList.remove('btn-outline-secondary', 'btn-success');
                    validateBtn.classList.add('btn-danger');
                })
                .finally(() => {
                    // Reset button state after 3 seconds
                    setTimeout(() => {
                        isValidationInProgress = false;
                        validateBtn.disabled = false;
                        validateBtn.classList.remove('btn-loading');
                        validateBtn.innerHTML = '<i class="ki-outline ki-magnifier fs-6 me-1"></i>Cek';
                        validateBtn.classList.remove('btn-success', 'btn-danger');
                        validateBtn.classList.add('btn-outline-secondary');
                    }, 3000);
                });
        }

        function clearAllStates() {
            const inputElement = document.getElementById('referralCodeInput');
            const referralStatusContent = document.getElementById('referralStatusContent');
            const referralSuccess = document.getElementById('referralSuccess');
            const referralError = document.getElementById('referralError');

            inputElement.classList.remove('is-valid', 'is-invalid');
            referralStatusContent.classList.add('d-none');
            referralSuccess.classList.add('d-none');
            referralError.classList.add('d-none');
        }

        function showStatusMessage(textClass, iconClass, message) {
            const referralStatusContent = document.getElementById('referralStatusContent');
            const referralStatusIcon = document.getElementById('referralStatusIcon');
            const referralStatusText = document.getElementById('referralStatusText');

            referralStatusIcon.className = `ki-outline ${iconClass} fs-6 ${textClass}`;
            referralStatusText.className = textClass;
            referralStatusText.textContent = message;
            referralStatusContent.classList.remove('d-none');
        }

        function showSuccessMessage(referrerName) {
            const referralSuccess = document.getElementById('referralSuccess');
            const referralSuccessMessage = document.getElementById('referralSuccessMessage');

            // if (referrerName && referrerName.trim() !== '') {
            //     referralSuccessMessage.textContent = `Anda akan mendapat reward dari ${referrerName}`;
            // } else {
            //     referralSuccessMessage.textContent = 'Anda akan mendapat reward khusus!';
            // }

            referralSuccess.classList.remove('d-none');

            // Add success animation
            referralSuccess.style.animation = 'slideInDown 0.3s ease-out';
        }

        function showErrorMessage(message) {
            const referralError = document.getElementById('referralError');
            const referralErrorMessage = document.getElementById('referralErrorMessage');

            referralErrorMessage.textContent = message;
            referralError.classList.remove('d-none');

            // Add error animation
            referralError.style.animation = 'shake 0.5s ease-in-out';
        }

        // Auto-validate when user stops typing
        document.getElementById('referralCodeInput').addEventListener('input', function() {
            clearTimeout(validationTimeout);

            // Clear states when user starts typing
            if (this.value.length === 0) {
                clearAllStates();
                return;
            }

            // Auto-format to uppercase
            this.value = this.value.toUpperCase();

            validationTimeout = setTimeout(() => {
                if (this.value.trim().length >= 6) { // REF + 6 digits
                    validateReferralCode();
                }
            }, 1500); // Increased delay for better UX
        });

        // Add Enter key support
        document.getElementById('referralCodeInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                validateReferralCode();
            }
        });

        // Add focus/blur effects
        document.getElementById('referralCodeInput').addEventListener('focus', function() {
            this.style.borderColor = '#0d6efd';
            this.style.boxShadow = '0 0 0 0.2rem rgba(13, 110, 253, 0.25)';
        });

        document.getElementById('referralCodeInput').addEventListener('blur', function() {
            if (!this.classList.contains('is-valid') && !this.classList.contains('is-invalid')) {
                this.style.borderColor = '';
                this.style.boxShadow = '';
            }
        });

        // Clear states when input is cleared
        document.getElementById('referralCodeInput').addEventListener('input', function() {
            if (this.value.length === 0) {
                clearAllStates();
                const validateBtn = document.querySelector('button[onclick="validateReferralCode()"]');
                validateBtn.innerHTML = '<i class="ki-outline ki-magnifier fs-6 me-1"></i>Cek';
                validateBtn.classList.remove('btn-success', 'btn-danger');
                validateBtn.classList.add('btn-outline-secondary');
            }
        });
    </script>

    <!-- Additional animations and enhanced styling -->
    <style>
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes shake {

            0%,
            100% {
                transform: translateX(0);
            }

            10%,
            30%,
            50%,
            70%,
            90% {
                transform: translateX(-5px);
            }

            20%,
            40%,
            60%,
            80% {
                transform: translateX(5px);
            }
        }

        .form-control.is-valid {
            border-color: #198754;
            box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.25);
        }

        .form-control.is-invalid {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .spinner-border-sm {
            width: 1rem;
            height: 1rem;
        }

        /* Enhanced form validation styling */
        .form-control.is-valid:focus {
            border-color: #198754;
            box-shadow: 0 0 0 0.2rem rgba(25, 135, 84, 0.25);
        }

        .form-control.is-invalid:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }
    </style>
</body>

</html>
