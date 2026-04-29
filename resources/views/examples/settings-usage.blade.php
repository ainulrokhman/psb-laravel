{{-- Example of how to use settings in Blade templates --}}

{{-- Using Settings model directly --}}
@php
    use App\Models\Settings;
    use App\Helpers\SettingsHelper;

    $appName = Settings::get('app_name', 'PSB Online');
    $primaryColor = Settings::get('primary_color', '#3B82F6');
    $formCost = Settings::get('form_cost', 50000);
    $isRegistrationOpen = SettingsHelper::isRegistrationOpen();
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
        }

        .btn-primary {
            background-color: var(--primary-color);
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>{{ $appName }}</h1>

        @if ($isRegistrationOpen)
            <div class="alert alert-success">
                Pendaftaran sedang dibuka!
            </div>

            <div class="card">
                <div class="card-body">
                    <h3>Biaya Pendaftaran</h3>
                    <p>Biaya formulir: {{ SettingsHelper::formatCurrency($formCost) }}</p>

                    @php
                        $paymentSettings = SettingsHelper::getPaymentSettings();
                    @endphp

                    <p>Biaya pendaftaran: {{ SettingsHelper::formatCurrency($paymentSettings['registration_fee']) }}</p>
                    <p>Biaya tes: {{ SettingsHelper::formatCurrency($paymentSettings['test_fee']) }}</p>
                </div>
            </div>
        @else
            <div class="alert alert-warning">
                Pendaftaran belum dibuka atau sudah ditutup.
            </div>
        @endif

        {{-- Using theme settings --}}
        @php
            $themeSettings = SettingsHelper::getThemeSettings();
        @endphp

        <div class="theme-preview">
            <h3>Preview Tema</h3>
            <div class="color-palette">
                <div class="color-box" style="background-color: {{ $themeSettings['primary_color'] }};">
                    Primary: {{ $themeSettings['primary_color'] }}
                </div>
                <div class="color-box" style="background-color: {{ $themeSettings['secondary_color'] }};">
                    Secondary: {{ $themeSettings['secondary_color'] }}
                </div>
                <div class="color-box" style="background-color: {{ $themeSettings['accent_color'] }};">
                    Accent: {{ $themeSettings['accent_color'] }}
                </div>
            </div>
        </div>

        {{-- Using app settings --}}
        @php
            $appSettings = SettingsHelper::getAppSettings();
        @endphp

        <div class="contact-info">
            <h3>Informasi Kontak</h3>
            <p>Telepon: {{ $appSettings['phone'] }}</p>
            <p>Email: {{ $appSettings['email'] }}</p>
            <p>Alamat: {{ $appSettings['address'] }}</p>
        </div>
    </div>
</body>

</html>
