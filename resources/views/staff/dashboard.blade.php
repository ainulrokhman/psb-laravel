@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="mb-6">
                    <h1 class="h3 mb-0">Dashboard Staff</h1>
                    <p class="text-muted">Kelola sistem referral dari dashboard ini</p>
                </div>

                <!-- Welcome Section -->
                <div class="row mb-6">
                    <div class="col-12">
                        <div class="card border border-primary border-dashed bg-light-primary">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-shrink-0 me-3">
                                    <i class="ki-outline ki-profile-user fs-2x text-primary"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fs-4 fw-bold text-gray-800">Selamat datang, {{ $user->full_name }}!</div>
                                    <div class="text-muted">Anda dapat mengelola sistem referral dari dashboard ini.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-6">
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-primary text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $referral_stats['total_referrals'] ?? 0 }}</div>
                                    <div class="fs-6">Total Referral</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-people fs-3x text-white-50"></i>
                                </div>
                            </div>
                            <a href="{{ route('staff.referral-management') }}" class="stretched-link"></a>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-success text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $referral_stats['successful_referrals'] ?? 0 }}</div>
                                    <div class="fs-6">Referral Completed ({{ $payment_status_label ?? 'Sudah Bayar' }})</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-check-circle fs-3x text-white-50"></i>
                                </div>
                            </div>
                            <a href="{{ route('staff.referral-management') }}" class="stretched-link"></a>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-warning text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $referral_stats['pending_referrals'] ?? 0 }}</div>
                                    <div class="fs-6">Referral Pending (Belum Bayar)</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-cross-circle fs-3x text-white-50"></i>
                                </div>
                            </div>
                            <a href="{{ route('staff.referral-management') }}" class="stretched-link"></a>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-info text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">
                                        @if(($total_reward_unit ?? 'Pts') === 'Rp')
                                            Rp {{ number_format($total_reward ?? 0, 0, ',', '.') }}
                                        @else
                                            {{ number_format($total_reward ?? 0) }} Pts
                                        @endif
                                    </div>
                                    <div class="fs-6">Total Reward</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-dollar fs-3x text-white-50"></i>
                                </div>
                            </div>
                            <a href="{{ route('staff.referral-management') }}" class="stretched-link"></a>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mb-6">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-flash fs-4 me-2"></i>
                                    Aksi Cepat
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <a href="{{ route('staff.referral-management') }}"
                                            class="btn btn-light-primary w-100">
                                            <i class="ki-outline ki-gift fs-4 me-1"></i>
                                            Kelola Referral
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="{{ route('staff.reports') }}" class="btn btn-light-info w-100">
                                            <i class="ki-outline ki-chart-simple fs-4 me-1"></i>
                                            Lihat Laporan
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <button class="btn btn-light-warning w-100" onclick="generateReferralCode()">
                                            <i class="ki-outline ki-code fs-4 me-1"></i>
                                            Generate Kode
                                        </button>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="{{ route('referral.dashboard') }}" class="btn btn-light-success w-100">
                                            <i class="ki-outline ki-chart-line fs-4 me-1"></i>
                                            Dashboard Referral
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Overview -->
                <div class="row g-4 mb-6">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-chart-simple fs-4 me-2"></i>
                                    Performa Referral
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center g-3">
                                    <div class="col-6">
                                        <div class="fs-2 fw-bold text-primary">{{ $referral_stats['success_rate'] ?? 0 }}%
                                        </div>
                                        <div class="text-muted fs-7">Tingkat Keberhasilan</div>
                                    </div>
                                    <div class="col-6">
                                        <div class="fs-2 fw-bold text-success">                                            
                                        @if(($total_reward_unit ?? 'Pts') === 'Rp')
                                            Rp {{ number_format($total_reward ?? 0, 0, ',', '.') }}
                                        @else
                                            {{ number_format($total_reward ?? 0) }} Pts
                                        @endif
                                        </div>
                                        <div class="text-muted fs-7">Total Points</div>
                                    </div>
                                </div>
                                <div class="progress mb-2 mt-3">
                                    <div class="progress-bar bg-success" role="progressbar"
                                        style="width: {{ $referral_stats['success_rate'] ?? 0 }}%">
                                        {{ $referral_stats['success_rate'] ?? 0 }}%
                                    </div>
                                </div>
                                <small class="text-muted fs-7">
                                    {{ $referral_stats['successful_referrals'] ?? 0 }} dari
                                    {{ $referral_stats['total_referrals'] ?? 0 }} referral berhasil
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-code fs-4 me-2"></i>
                                    Kode Referral Saya
                                </h5>
                            </div>
                            <div class="card-body">
                                @if ($referral_stats['active_code'])
                                    <div
                                        class="notice d-flex bg-light-success rounded border border-success border-dashed p-4">
                                        <i class="ki-outline ki-check-circle fs-2x text-success me-3"></i>
                                        <div class="flex-grow-1">
                                            <div class="fs-5 fw-bold text-gray-800">Kode Referral Aktif:
                                                {{ $referral_stats['active_code'] }}</div>
                                            <div class="text-muted fs-7 mt-1">Bagikan kode ini untuk mendapatkan reward
                                                dari referral!</div>
                                            <div class="mt-3 d-flex flex-wrap gap-2">
                                                <button class="btn btn-success btn-sm"
                                                    onclick="shareReferralCode('{{ $referral_stats['active_code'] }}')">
                                                    <i class="ki-outline ki-message-text fs-4 me-1"></i> Bagikan
                                                </button>
                                                <button class="btn btn-info btn-sm"
                                                    onclick="copyReferralCode('{{ $referral_stats['active_code'] }}')">
                                                    <i class="ki-outline ki-copy fs-4 me-1"></i> Copy
                                                </button>
                                                <button class="btn btn-warning btn-sm"
                                                    onclick="toggleReferralCode('{{ $referral_stats['active_code'] }}')">
                                                    <i class="ki-outline ki-cross fs-4 me-1"></i> Nonaktifkan
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div
                                        class="notice d-flex bg-light-warning rounded border border-warning border-dashed p-4">
                                        <i class="ki-outline ki-information fs-2x text-warning me-3"></i>
                                        <div class="flex-grow-1">
                                            <div class="fs-5 fw-bold text-gray-800">Belum Ada Kode Referral</div>
                                            <div class="text-muted fs-7 mt-1">Generate kode referral untuk mulai
                                                mendapatkan reward!</div>
                                            <button class="btn btn-primary btn-sm mt-3" onclick="generateReferralCode()">
                                                <i class="ki-outline ki-plus fs-4 me-1"></i> Generate Kode Referral
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Referral Activities -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-time fs-4 me-2"></i>
                                    Aktivitas Referral Terbaru
                                </h5>
                            </div>
                            <div class="card-body">
                                @if ($recent_activities && count($recent_activities) > 0)
                                    <div class="table-responsive">
                                        <table
                                            class="table table-striped table-hover table-row-dashed align-middle gs-0 gy-3">
                                            <thead>
                                                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                                                    <th>Tanggal</th>
                                                    <th>Kode Referral</th>
                                                    <th>User yang Direferral</th>
                                                    <th>Status</th>
                                                    <th>{{ $payment_status_label ?? 'Status Bayar' }}</th>
                                                    <th>Reward</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($recent_activities as $activity)
                                                    <tr>
                                                        <td>{{ \Carbon\Carbon::parse($activity['created_at'])->format('d/m/Y H:i') }}
                                                        </td>
                                                        <td>
                                                            <span
                                                                class="badge badge-light-primary">{{ $activity['referral_code_used'] }}</span>
                                                        </td>
                                                        <td>
                                                            <div>
                                                                <span
                                                                    class="fw-bold">{{ $activity['referred_user']['full_name'] ?? 'N/A' }}</span>
                                                                <br>
                                                                <span
                                                                    class="text-muted fs-7">{{ $activity['referred_user']['phone'] ?? 'N/A' }}</span>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span
                                                                class="badge badge-light-{{ $activity['status'] == 'completed' ? 'success' : 'warning' }}">
                                                                {{ ucfirst($activity['status']) }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            @if (isset($activity['status_bayar_pendaftaran']))
                                                                @if ($activity['status_bayar_pendaftaran'] === 'Sudah Bayar')
                                                                    <span class="badge badge-light-success">Sudah
                                                                        Bayar</span>
                                                                @else
                                                                    <span class="badge badge-light-danger">Belum
                                                                        Bayar</span>
                                                                @endif
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if (isset($activity['reward_amount']) && $activity['reward_amount'])
                                                                <span
                                                                    class="text-success fw-semibold">+{{ number_format($activity['reward_amount']) }}
                                                                    pts</span>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center text-muted py-6">
                                        <i class="ki-outline ki-gift fs-3x mb-3"></i>
                                        <p class="mb-0">Belum ada aktivitas referral</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Ensure jQuery is loaded
        $(document).ready(function() {
            console.log('Dashboard Staff JavaScript loaded successfully');
        });

        // Ensure all functions are properly defined in global scope
        window.generateReferralCode = function() {
            Swal.fire({
                title: 'Konfirmasi',
                text: 'Apakah Anda yakin ingin membuat kode referral baru?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#007bff',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Buat!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading state
                    const button = event.target;
                    const originalText = button.innerHTML;
                    button.innerHTML =
                        '<span class="spinner-border spinner-border-sm me-1"></span> Generating...';
                    button.disabled = true;

                    $.ajax({
                        url: '{{ route('referral.generate') }}',
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: 'Kode referral berhasil dibuat: ' + response.data
                                        .code,
                                    timer: 3000,
                                    showConfirmButton: false
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: response.message
                                });
                            }
                        },
                        error: function(xhr) {
                            const response = xhr.responseJSON;
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message || 'Gagal membuat kode referral'
                            });
                        },
                        complete: function() {
                            // Reset button state
                            button.innerHTML = originalText;
                            button.disabled = false;
                        }
                    });
                }
            });
        }

        window.shareReferralCode = function(code) {
            const message =
                `Halo! Saya ingin mengundang Anda untuk bergabung di PSB Istiqomah Sambas. Gunakan kode referal saya: ${code} untuk mendapatkan bonus khusus!`;

            // Create sharing options
            const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(message)}`;
            const smsUrl = `sms:?body=${encodeURIComponent(message)}`;
            const emailUrl = `mailto:?subject=Undangan PSB Istiqomah Sambas&body=${encodeURIComponent(message)}`;

            // Show sharing options with SweetAlert
            Swal.fire({
                title: 'Bagikan Kode Referral',
                text: 'Pilih cara berbagi kode referral Anda:',
                html: `
                <div class="text-center">
                    <p class="mb-3"><strong>Kode: ${code}</strong></p>
                    <div class="btn-group-vertical w-100" role="group">
                        <a href="${whatsappUrl}" class="btn btn-success mb-2" target="_blank">
                            <i class="ki-outline ki-message-text me-2"></i> WhatsApp
                        </a>
                        <a href="${smsUrl}" class="btn btn-primary mb-2">
                            <i class="ki-outline ki-sms me-2"></i> SMS
                        </a>
                        <a href="${emailUrl}" class="btn btn-info">
                            <i class="ki-outline ki-sms me-2"></i> Email
                        </a>
        </div>
                </div>
            `,
                showConfirmButton: false,
                showCancelButton: true,
                cancelButtonText: 'Tutup'
            });
        }

        window.copyReferralCode = function(code) {
            // Fallback for older browsers
            if (navigator.clipboard) {
                navigator.clipboard.writeText(code).then(function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Kode referral berhasil disalin: ' + code,
                        timer: 2000,
                        showConfirmButton: false
                    });
                }, function(err) {
                    fallbackCopyTextToClipboard(code);
                });
            } else {
                fallbackCopyTextToClipboard(code);
            }
        }

        window.fallbackCopyTextToClipboard = function(text) {
            const textArea = document.createElement("textarea");
            textArea.value = text;
            textArea.style.top = "0";
            textArea.style.left = "0";
            textArea.style.position = "fixed";
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();

            try {
                const successful = document.execCommand('copy');
                if (successful) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: 'Kode referral berhasil disalin: ' + text,
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Gagal menyalin kode referral'
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal menyalin kode referral'
                });
            }

            document.body.removeChild(textArea);
        }

        window.toggleReferralCode = function(code) {
            Swal.fire({
                title: 'Konfirmasi',
                text: 'Apakah Anda yakin ingin menonaktifkan kode referral ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Nonaktifkan!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    const action = 'deactivate';

                    // Show loading state
                    const button = event.target;
                    const originalText = button.innerHTML;
                    button.innerHTML =
                        '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';
                    button.disabled = true;

                    $.ajax({
                        url: '{{ route('referral.toggle') }}',
                        method: 'POST',
                        data: {
                            code: code,
                            action: action,
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: response.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: response.message
                                });
                            }
                        },
                        error: function(xhr) {
                            const response = xhr.responseJSON;
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message ||
                                    'Gagal mengubah status kode referral'
                            });
                        },
                        complete: function() {
                            // Reset button state
                            button.innerHTML = originalText;
                            button.disabled = false;
                        }
                    });
                }
            });
        }

        window.showAlert = function(message, type, customContent = '') {
            const icon = type === 'success' ? 'success' :
                type === 'error' ? 'error' :
                type === 'info' ? 'info' : 'warning';

            Swal.fire({
                icon: icon,
                title: type === 'success' ? 'Berhasil!' : type === 'error' ? 'Error!' : type === 'info' ?
                    'Info' : 'Peringatan',
                text: message,
                html: customContent ? customContent : undefined,
                showConfirmButton: true,
                timer: type === 'success' ? 3000 : undefined,
                timerProgressBar: type === 'success' ? true : false
            });
        };

        // Alternative function definitions for backward compatibility
        function generateReferralCode() {
            try {
                return window.generateReferralCode();
            } catch (e) {
                console.error('Error in generateReferralCode:', e);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Terjadi kesalahan saat generate kode referral'
                });
            }
        }

        function shareReferralCode(code) {
            try {
                return window.shareReferralCode(code);
            } catch (e) {
                console.error('Error in shareReferralCode:', e);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Terjadi kesalahan saat share kode referral'
                });
            }
        }

        function copyReferralCode(code) {
            try {
                return window.copyReferralCode(code);
            } catch (e) {
                console.error('Error in copyReferralCode:', e);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Terjadi kesalahan saat copy kode referral'
                });
            }
        }

        function toggleReferralCode(code) {
            try {
                return window.toggleReferralCode(code);
            } catch (e) {
                console.error('Error in toggleReferralCode:', e);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Terjadi kesalahan saat toggle kode referral'
                });
            }
        }

        function showAlert(message, type, customContent) {
            try {
                return window.showAlert(message, type, customContent);
            } catch (e) {
                console.error('Error in showAlert:', e);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: message
                });
            }
        }

        // Debug function to check if all functions are defined
        function checkFunctions() {
            const functions = ['generateReferralCode', 'shareReferralCode', 'copyReferralCode', 'toggleReferralCode',
                'showAlert'
            ];
            functions.forEach(func => {
                if (typeof window[func] === 'function') {
                    console.log('✓ Function ' + func + ' is defined');
                } else {
                    console.error('✗ Function ' + func + ' is NOT defined');
                }
            });
        }

        // Check functions on page load
        $(document).ready(function() {
            checkFunctions();
        });
    </script>
@endpush
