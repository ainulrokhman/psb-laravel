{{-- Example: How to use settings in your application --}}

{{-- 1. Using in Blade templates --}}
@php
    use App\Models\Settings;
    use App\Helpers\SettingsHelper;

    // Get individual settings
    $appName = Settings::get('app_name', 'PSB Online');
    $primaryColor = Settings::get('primary_color', '#3B82F6');
    $formCost = Settings::get('form_cost', 50000);

    // Get grouped settings
    $appSettings = SettingsHelper::getAppSettings();
    $themeSettings = SettingsHelper::getThemeSettings();
    $paymentSettings = SettingsHelper::getPaymentSettings();

    // Check conditions
    $isRegistrationOpen = SettingsHelper::isRegistrationOpen();
    $isMaintenanceMode = SettingsHelper::isMaintenanceMode();
@endphp

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $appName }}</title>
    <style>
        :root {
            --primary-color: {{ $primaryColor }};
            --secondary-color: {{ $themeSettings['secondary_color'] }};
            --accent-color: {{ $themeSettings['accent_color'] }};
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .text-primary {
            color: var(--primary-color) !important;
        }

        .bg-primary {
            background-color: var(--primary-color) !important;
        }
    </style>
</head>

<body>
    <div class="container">
        <header class="text-center py-4">
            <h1 class="text-primary">{{ $appName }}</h1>
            <p class="text-muted">{{ $appSettings['description'] }}</p>
        </header>

        @if ($isMaintenanceMode)
            <div class="alert alert-warning">
                <h4>Mode Maintenance</h4>
                <p>Sistem sedang dalam mode maintenance. Silakan coba lagi nanti.</p>
            </div>
        @elseif($isRegistrationOpen)
            <div class="alert alert-success">
                <h4>Pendaftaran Dibuka!</h4>
                <p>Pendaftaran santri baru sedang dibuka. Segera daftar sekarang!</p>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Biaya Pendaftaran</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="pricing-item">
                                <h5>Biaya Formulir</h5>
                                <p class="price">{{ SettingsHelper::formatCurrency($paymentSettings['form_cost']) }}
                                </p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="pricing-item">
                                <h5>Mata Uang</h5>
                                <p class="price">{{ $paymentSettings['currency'] }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-4">
                <a href="/register" class="btn btn-primary btn-lg">
                    <i class="fas fa-user-plus"></i> Daftar Sekarang
                </a>
            </div>
        @else
            <div class="alert alert-info">
                <h4>Pendaftaran Belum Dibuka</h4>
                <p>Pendaftaran santri baru belum dibuka. Silakan tunggu informasi lebih lanjut.</p>
            </div>
        @endif

        {{-- Contact Information --}}
        <div class="card mt-4">
            <div class="card-header">
                <h3>Informasi Kontak</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <h6><i class="fas fa-phone"></i> Telepon</h6>
                        <p>{{ $appSettings['phone'] }}</p>
                    </div>
                    <div class="col-md-4">
                        <h6><i class="fas fa-envelope"></i> Email</h6>
                        <p>{{ $appSettings['email'] }}</p>
                    </div>
                    <div class="col-md-4">
                        <h6><i class="fas fa-map-marker-alt"></i> Alamat</h6>
                        <p>{{ $appSettings['address'] }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Theme Preview --}}
        <div class="card mt-4">
            <div class="card-header">
                <h3>Preview Tema</h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="color-preview"
                            style="background-color: {{ $themeSettings['primary_color'] }}; height: 50px; border-radius: 5px;">
                            <span class="text-white p-2">Primary: {{ $themeSettings['primary_color'] }}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="color-preview"
                            style="background-color: {{ $themeSettings['secondary_color'] }}; height: 50px; border-radius: 5px;">
                            <span class="text-white p-2">Secondary: {{ $themeSettings['secondary_color'] }}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="color-preview"
                            style="background-color: {{ $themeSettings['accent_color'] }}; height: 50px; border-radius: 5px;">
                            <span class="text-white p-2">Accent: {{ $themeSettings['accent_color'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- JavaScript to demonstrate dynamic settings usage --}}
    <script>
        // Example: Get settings via AJAX
        function loadAppInfo() {
            fetch('/api/app-info')
                .then(response => response.json())
                .then(data => {
                    console.log('App Info:', data);
                    // Update UI with dynamic data
                    if (data.is_registration_open) {
                        document.querySelector('.registration-status').innerHTML = 'Pendaftaran Dibuka!';
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // Example: Get specific setting
        function getSetting(key) {
            fetch(`/api/settings/${key}`)
                .then(response => response.json())
                .then(data => {
                    console.log(`Setting ${key}:`, data);
                })
                .catch(error => console.error('Error:', error));
        }

        // Load app info on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadAppInfo();
        });
    </script>
</body>

</html>
