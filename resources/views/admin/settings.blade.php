@extends('layouts.main')

@section('content')
    <div class="d-flex flex-column flex-column-fluid">
        <!-- Toolbar -->
        <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
            <div id="kt_app_toolbar_container" class="app-container container-xxl d-flex flex-stack">
                <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                    <h1 class="page-heading d-flex text-dark fw-bold fs-3 flex-column justify-content-center my-0">
                        Pengaturan Sistem
                    </h1>
                    <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('admin.dashboard') }}" class="text-muted text-hover-primary">Dashboard</a>
                        </li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-400 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">Pengaturan</li>
                    </ul>
                </div>
                <div class="d-flex align-items-center gap-2 gap-lg-3">
                    <button type="button" class="btn btn-sm fw-bold btn-info" onclick="refreshSettings()">
                        <i class="ki-outline ki-arrows-circle fs-2"></i> Refresh
                    </button>
                    <button type="submit" form="settingsForm" class="btn btn-sm fw-bold btn-primary">
                        <i class="ki-outline ki-file-down fs-2"></i> Simpan Perubahan
                    </button>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div id="kt_app_content" class="app-content flex-column-fluid">
            <div id="kt_app_content_container" class="app-container container-xxl">
                
                @if (session('success'))
                    <div class="notice d-flex bg-light-success rounded border-success border border-dashed p-6 mb-5">
                        <i class="ki-outline ki-check-circle fs-2tx text-success me-4"></i>
                        <div class="d-flex flex-stack flex-grow-1">
                            <div class="fw-semibold">
                                <h4 class="text-gray-900 fw-bold">Berhasil!</h4>
                                <div class="fs-6 text-gray-700">{{ session('success') }}</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    </div>
                @endif

                @if (session('error'))
                    <div class="notice d-flex bg-light-danger rounded border-danger border border-dashed p-6 mb-5">
                        <i class="ki-outline ki-information-5 fs-2tx text-danger me-4"></i>
                        <div class="d-flex flex-stack flex-grow-1">
                            <div class="fw-semibold">
                                <h4 class="text-gray-900 fw-bold">Gagal!</h4>
                                <div class="fs-6 text-gray-700">{{ session('error') }}</div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="notice d-flex bg-light-danger rounded border-danger border border-dashed p-6 mb-5">
                        <i class="ki-outline ki-cross-circle fs-2tx text-danger me-4"></i>
                        <div class="d-flex flex-stack flex-grow-1">
                            <div class="fw-semibold">
                                <h4 class="text-gray-900 fw-bold">Terjadi Kesalahan!</h4>
                                <ul class="fs-6 text-gray-700 mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    </div>
                @endif

                <form id="settingsForm" method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                            @php
                                // Define sections that show "Coming Soon" label
                                $comingSoonSections = ['email', 'notification', 'registration', 'whatsapp', 'system'];

                                // Separate groups into regular and coming soon
                                $regularGroups = [];
                                $comingSoonGroups = [];

                                foreach ($groups as $groupName => $groupSettings) {
                                    if (in_array($groupName, $comingSoonSections)) {
                                        $comingSoonGroups[$groupName] = $groupSettings;
                                    } else {
                                        $regularGroups[$groupName] = $groupSettings;
                                    }
                                }

                                // Combine regular groups first, then coming soon groups
                                $orderedGroups = array_merge($regularGroups, $comingSoonGroups);
                            @endphp

                            <!-- Background Management Section -->
                            <div class="card card-flush py-4 mb-5">
                                <div class="card-header">
                                    <div class="card-title">
                                        <i class="ki-outline ki-picture fs-1 me-2"></i>
                                        <span class="fs-3 fw-bold">Background Login</span>
                                    </div>
                                </div>
                                <div class="card-body pt-0">
                                    <div class="row align-items-center">
                                        <div class="col-md-6">
                                            <div class="form-group mb-5">
                                                <label class="form-label fw-bold">Upload Background Baru</label>
                                                <div class="d-flex gap-3">
                                                    <input type="file" id="background_file" class="form-control form-control-solid" accept="image/*">
                                                    <button type="button" class="btn btn-primary fw-bold" onclick="uploadBackground()">
                                                        <i class="ki-outline ki-file-up fs-2"></i> Upload
                                                    </button>
                                                </div>
                                                <div class="text-muted fs-7 mt-2">
                                                    <i class="ki-outline ki-information-5 me-1"></i>
                                                    Format: JPG, PNG, GIF, SVG. Maksimal 5MB. File akan menggantikan background yang ada.
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6 border-start-lg border-gray-300 ps-lg-10">
                                            <div class="form-group">
                                                <label class="form-label fw-bold mb-3">Background Saat Ini</label>
                                                <div class="d-flex flex-column align-items-start">
                                                    <div class="overflow-hidden rounded border border-dashed border-gray-300 w-100 p-2 text-center bg-light">
                                                        <img id="current_background_preview" src="{{ asset('assets/media/images/bg.jpg') }}" 
                                                             alt="Current Background" 
                                                             style="max-height: 150px; max-width: 100%; object-fit: cover;"
                                                             class="rounded">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Metronic Style Cards -->
                            @foreach ($orderedGroups as $groupName => $groupSettings)
                                <div class="card card-flush py-4 mb-5">
                                    <div class="card-header">
                                        <div class="card-title">
                                            @php
                                                $icons = [
                                                    'general' => 'information-5',
                                                    'theme' => 'paintbucket',
                                                    'payment' => 'wallet',
                                                    'midtrans' => 'credit-cart',
                                                    'bsi' => 'bank', 
                                                    'registration' => 'profile-user',
                                                    'whatsapp' => 'whatsapp',
                                                    'email' => 'sms',
                                                    'system' => 'setting-2',
                                                    'notification' => 'notification-on',
                                                ];
                                                $icon = $icons[$groupName] ?? 'setting-2';
                                            @endphp
                                            <i class="ki-outline ki-{{ $icon }} fs-1 me-2"></i>
                                            <span class="fs-3 fw-bold">{{ ucwords(str_replace('_', ' ', $groupName)) }}</span>
                                            
                                            @if (in_array($groupName, $comingSoonSections))
                                                <span class="badge badge-light-warning fw-bold fs-7 ms-2">
                                                    <i class="ki-outline ki-time fs-4 text-warning me-1"></i> Coming Soon
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="card-body pt-0">
                                        @if (in_array($groupName, $comingSoonSections))
                                            <div class="notice d-flex bg-light-info rounded border-info border border-dashed p-6 mb-5">
                                                <i class="ki-outline ki-information-5 fs-2tx text-info me-4"></i>
                                                <div class="d-flex flex-stack flex-grow-1">
                                                    <div class="fw-semibold">
                                                        <h4 class="text-gray-900 fw-bold">Coming Soon!</h4>
                                                        <div class="fs-6 text-gray-700">This section is currently under development. Settings will be available in a future update.</div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                        <div class="row">
                                            @foreach ($groupSettings as $setting)
                                                <div class="col-md-6 mb-3">
                                                    <div class="form-group">
                                                        <label for="setting_{{ $setting->key }}" class="form-label fw-bold">
                                                            {{ $setting->description ?: ucfirst(str_replace('_', ' ', $setting->key)) }}
                                                            @if ($setting->is_public)
                                                                <span class="badge bg-success ms-1">Public</span>
                                                            @endif
                                                        </label>

                                                        @if (in_array($groupName, $comingSoonSections))
                                                            <div class="form-control form-control-solid"
                                                                style="cursor: not-allowed;">
                                                                <i class="ki-outline ki-lock-2 fs-4 me-2"></i>
                                                                Coming Soon - Setting will be available in future update
                                                            </div>
                                                        @elseif ($setting->type === 'boolean')
                                                            <select name="settings[{{ $setting->key }}][value]"
                                                                id="setting_{{ $setting->key }}" class="form-select form-select-solid">
                                                                <option value="true"
                                                                    {{ $setting->value === 'true' ? 'selected' : '' }}>Ya
                                                                </option>
                                                                <option value="false"
                                                                    {{ $setting->value === 'false' ? 'selected' : '' }}>
                                                                    Tidak</option>
                                                            </select>
                                                        @elseif($setting->type === 'json')
                                                            <textarea name="settings[{{ $setting->key }}][value]" id="setting_{{ $setting->key }}" class="form-control form-control-solid"
                                                                rows="3" placeholder="Masukkan JSON yang valid">{{ $setting->value }}</textarea>
                                                            <small class="form-text text-muted">Format JSON yang
                                                                valid</small>
                                                        @elseif($setting->type === 'number')
                                                            <input type="number"
                                                                name="settings[{{ $setting->key }}][value]"
                                                                id="setting_{{ $setting->key }}" class="form-control form-control-solid"
                                                                value="{{ $setting->value }}" step="any">
                                                        @elseif(str_contains($setting->key, 'password') ||
                                                                str_contains($setting->key, 'secret') ||
                                                                str_contains($setting->key, 'key'))
                                                            <div class="input-group">
                                                                <input type="password"
                                                                    name="settings[{{ $setting->key }}][value]"
                                                                    id="setting_{{ $setting->key }}" class="form-control form-control-solid"
                                                                    value="{{ $setting->value }}"
                                                                    placeholder="Masukkan {{ $setting->description }}">
                                                                <button class="btn btn-icon btn-light-primary" type="button"
                                                                    onclick="togglePassword('setting_{{ $setting->key }}')">
                                                                    <i class="ki-outline ki-eye fs-2" id="eye_{{ $setting->key }}"></i>
                                                                </button>
                                                            </div>
                                                            <small class="form-text text-muted">
                                                                <i class="ki-outline ki-shield-tick me-1"></i>
                                                                Field ini aman dan tidak akan ditampilkan di frontend
                                                            </small>
                                                        @elseif($setting->type === 'string' && str_contains($setting->key, 'color'))
                                                            <div class="input-group">
                                                                <span class="input-group-text bg-light border-0">
                                                                    <i class="ki-outline ki-paintbucket fs-2"></i>
                                                                </span>
                                                                <input type="color"
                                                                    name="settings[{{ $setting->key }}][value]"
                                                                    id="setting_{{ $setting->key }}"
                                                                    class="form-control form-control-color w-60px h-40px p-1"
                                                                    value="{{ $setting->value }}"
                                                                    style="min-width: 60px;">
                                                                <input type="text" class="form-control form-control-solid"
                                                                    id="color_text_{{ $setting->key }}"
                                                                    value="{{ $setting->value }}" readonly
                                                                    placeholder="Pilih warna...">
                                                            </div>
                                                            <small class="form-text text-muted">
                                                                <i class="ki-outline ki-information-5 me-1"></i>
                                                                Klik pada kotak warna untuk memilih warna sidebar
                                                            </small>
                                                        @elseif($setting->key === 'logo_url')
                                                            <div class="row">
                                                                <div class="col-md-8">
                                                                    <input type="text"
                                                                        name="settings[{{ $setting->key }}][value]"
                                                                        id="setting_{{ $setting->key }}"
                                                                        class="form-control form-control-solid"
                                                                        value="{{ $setting->value }}"
                                                                        placeholder="URL logo atau upload file">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <input type="file" name="logo_file" id="logo_file"
                                                                        class="form-control form-control-solid" accept="image/*">
                                                                </div>
                                                            </div>
                                                            @if ($setting->value)
                                                                <div class="mt-2 text-center bg-light p-3 rounded border border-dashed border-gray-300">
                                                                    <img src="{{ $setting->value }}" alt="Logo Preview"
                                                                        style="max-height: 50px; max-width: 150px;"
                                                                        class="img-fluid">
                                                                </div>
                                                            @endif
                                                            <small class="form-text text-muted">
                                                                <i class="ki-outline ki-information-5 me-1"></i>
                                                                Upload file logo atau masukkan URL logo
                                                            </small>

                                                            {{-- Hidden fields for logo_url setting --}}
                                                            <input type="hidden"
                                                                name="settings[{{ $setting->key }}][key]"
                                                                value="{{ $setting->key }}">
                                                            <input type="hidden"
                                                                name="settings[{{ $setting->key }}][type]"
                                                                value="{{ $setting->type }}">
                                                            <input type="hidden"
                                                                name="settings[{{ $setting->key }}][group]"
                                                                value="{{ $setting->group }}">
                                                            <input type="hidden"
                                                                name="settings[{{ $setting->key }}][description]"
                                                                value="{{ $setting->description }}">
                                                            <input type="hidden"
                                                                name="settings[{{ $setting->key }}][is_public]"
                                                                value="{{ $setting->is_public ? '1' : '0' }}">
                                                        @elseif($setting->key === 'favicon_url')
                                                            <div class="row">
                                                                <div class="col-md-8">
                                                                    <input type="text"
                                                                        name="settings[{{ $setting->key }}][value]"
                                                                        id="setting_{{ $setting->key }}"
                                                                        class="form-control form-control-solid"
                                                                        value="{{ $setting->value }}"
                                                                        placeholder="URL favicon atau upload file">
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <input type="file" name="favicon_file"
                                                                        id="favicon_file" class="form-control form-control-solid"
                                                                        accept="image/*">
                                                                </div>
                                                            </div>
                                                            @if ($setting->value)
                                                                <div class="mt-2 text-center bg-light p-3 rounded border border-dashed border-gray-300">
                                                                    <img src="{{ $setting->value }}"
                                                                        alt="Favicon Preview"
                                                                        style="max-height: 32px; max-width: 32px;"
                                                                        class="img-fluid">
                                                                </div>
                                                            @endif
                                                            <small class="form-text text-muted">
                                                                <i class="ki-outline ki-information-5 me-1"></i>
                                                                Upload file favicon atau masukkan URL favicon
                                                            </small>

                                                            {{-- Hidden fields for favicon_url setting --}}
                                                            <input type="hidden"
                                                                name="settings[{{ $setting->key }}][key]"
                                                                value="{{ $setting->key }}">
                                                            <input type="hidden"
                                                                name="settings[{{ $setting->key }}][type]"
                                                                value="{{ $setting->type }}">
                                                            <input type="hidden"
                                                                name="settings[{{ $setting->key }}][group]"
                                                                value="{{ $setting->group }}">
                                                            <input type="hidden"
                                                                name="settings[{{ $setting->key }}][description]"
                                                                value="{{ $setting->description }}">
                                                            <input type="hidden"
                                                                name="settings[{{ $setting->key }}][is_public]"
                                                                value="{{ $setting->is_public ? '1' : '0' }}">
                                                        @else
                                                            <input type="text"
                                                                name="settings[{{ $setting->key }}][value]"
                                                                id="setting_{{ $setting->key }}" class="form-control form-control-solid"
                                                                value="{{ $setting->value }}">
                                                        @endif

                                                        <input type="hidden" name="settings[{{ $setting->key }}][key]"
                                                            value="{{ $setting->key }}">
                                                        <input type="hidden" name="settings[{{ $setting->key }}][type]"
                                                            value="{{ $setting->type }}">
                                                        <input type="hidden" name="settings[{{ $setting->key }}][group]"
                                                            value="{{ $setting->group }}">
                                                        <input type="hidden"
                                                            name="settings[{{ $setting->key }}][description]"
                                                            value="{{ $setting->description }}">
                                                        <input type="hidden"
                                                            name="settings[{{ $setting->key }}][is_public]"
                                                            value="{{ $setting->is_public ? '1' : '0' }}">
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach

                </form>
            </div>
        </div>
    </div>
    
    <style>
        .form-control-color {
            border: 2px solid #dee2e6;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .form-control-color:hover {
            border-color: #007bff;
            transform: scale(1.05);
        }
    </style>

    <script>

        function refreshSettings() {
            location.reload();
        }

        function showAlert(type, message) {
            const alertClass = type === 'success' ? 'bg-light-success border-success' : 'bg-light-danger border-danger';
            const iconClass = type === 'success' ? 'ki-check-circle text-success' : 'ki-information-5 text-danger';
            const title = type === 'success' ? 'Berhasil!' : 'Gagal!';

            const alertHtml = `
                <div class="notice d-flex ${alertClass} rounded border border-dashed p-6 mb-5" role="alert">
                    <i class="ki-outline ${iconClass} fs-2tx me-4"></i>
                    <div class="d-flex flex-stack flex-grow-1">
                        <div class="fw-semibold">
                            <h4 class="text-gray-900 fw-bold">${title}</h4>
                            <div class="fs-6 text-gray-700">${message}</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            `;

            // Remove existing alerts
            document.querySelectorAll('.notice[role="alert"]').forEach(alert => alert.remove());

            // Add new alert
            const container = document.getElementById('kt_app_content_container');
            container.insertAdjacentHTML('afterbegin', alertHtml);

            // Auto-hide after 5 seconds
            setTimeout(() => {
                const alert = document.querySelector('.notice[role="alert"]');
                if (alert) {
                    alert.remove();
                }
            }, 5000);
        }

        // Form submission with loading state
        document.getElementById('settingsForm').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;

            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
            submitBtn.disabled = true;

            // Re-enable button after 3 seconds as fallback
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 3000);
        });

        // Color picker functions
        function updateColorText(settingKey, colorValue) {
            // Update text input to show hex value
            document.getElementById('color_text_' + settingKey).value = colorValue;
        }

        // Password toggle function
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const eyeIcon = document.getElementById('eye_' + inputId);

            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }

        // Background upload function
        function uploadBackground() {
            const fileInput = document.getElementById('background_file');
            const file = fileInput.files[0];
            
            if (!file) {
                showAlert('error', 'Pilih file background terlebih dahulu!');
                return;
            }

            // Validate file size (5MB max)
            if (file.size > 5 * 1024 * 1024) {
                showAlert('error', 'Ukuran file terlalu besar! Maksimal 5MB.');
                return;
            }

            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml'];
            if (!allowedTypes.includes(file.type)) {
                showAlert('error', 'Format file tidak didukung! Gunakan JPG, PNG, GIF, atau SVG.');
                return;
            }

            const formData = new FormData();
            formData.append('background_file', file);
            formData.append('_token', '{{ csrf_token() }}');

            // Show loading state
            const uploadBtn = event.target;
            const originalText = uploadBtn.innerHTML;
            uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Uploading...';
            uploadBtn.disabled = true;

            fetch('{{ route('settings.background.upload') }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    // Update preview
                    document.getElementById('current_background_preview').src = data.background_url + '?t=' + new Date().getTime();
                    // Clear file input
                    fileInput.value = '';
                } else {
                    showAlert('error', data.message || 'Gagal mengupload background!');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('error', 'Terjadi kesalahan saat mengupload background!');
            })
            .finally(() => {
                // Restore button state
                uploadBtn.innerHTML = originalText;
                uploadBtn.disabled = false;
            });
        }


        // Initialize color pickers on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Add event listeners to all color inputs
            document.querySelectorAll('input[type="color"]').forEach(function(colorInput) {
                const settingKey = colorInput.id.replace('setting_', '');

                // Add change event listener
                colorInput.addEventListener('change', function() {
                    updateColorText(settingKey, this.value);
                });

                // Add input event listener for real-time updates
                colorInput.addEventListener('input', function() {
                    updateColorText(settingKey, this.value);
                });
            });

            // Handle file upload previews
            const logoFileInput = document.getElementById('logo_file');
            const faviconFileInput = document.getElementById('favicon_file');
            const backgroundFileInput = document.getElementById('background_file');

            if (logoFileInput) {
                logoFileInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            // Create or update preview
                            let preview = document.querySelector('#logo_preview');
                            if (!preview) {
                                preview = document.createElement('div');
                                preview.id = 'logo_preview';
                                preview.className = 'mt-2';
                                logoFileInput.parentNode.appendChild(preview);
                            }
                            preview.innerHTML = '<img src="' + e.target.result +
                                '" alt="Logo Preview" style="max-height: 50px; max-width: 150px;" class="img-thumbnail">';
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }

            if (faviconFileInput) {
                faviconFileInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            // Create or update preview
                            let preview = document.querySelector('#favicon_preview');
                            if (!preview) {
                                preview = document.createElement('div');
                                preview.id = 'favicon_preview';
                                preview.className = 'mt-2';
                                faviconFileInput.parentNode.appendChild(preview);
                            }
                            preview.innerHTML = '<img src="' + e.target.result +
                                '" alt="Favicon Preview" style="max-height: 32px; max-width: 32px;" class="img-thumbnail">';
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }

            // Handle background file preview
            if (backgroundFileInput) {
                backgroundFileInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            // Update preview
                            document.getElementById('current_background_preview').src = e.target.result;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }
        });
    </script>
@endsection
