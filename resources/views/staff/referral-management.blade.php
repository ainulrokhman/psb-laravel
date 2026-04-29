@extends('layouts.main')

@section('title', 'Manajemen Referral Staff')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="mb-6">
                    <h1 class="h3 mb-0">Manajemen Referral Staff</h1>
                    <p class="text-muted">Kelola kode referral dan pantau aktivitas</p>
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
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-success text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $referral_stats['successful_referrals'] ?? 0 }}</div>
                                    <div class="fs-6">Referral Valid ({{ $payment_status_label ?? 'Sudah Bayar' }})</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-check-circle fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-warning text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $referral_stats['pending_referrals'] ?? 0 }}</div>
                                    <div class="fs-6">Referral Tidak Valid (Belum Bayar)</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-cross-circle fs-3x text-white-50"></i>
                                </div>
                            </div>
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
                        </div>
                    </div>
                </div>

                <!-- My Referral Code Section -->
                <div class="row mb-6">
                    <div class="col-12">
                        <div class="card">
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
                                            <div class="fs-5 fw-bold text-gray-800 mb-2">Kode Referral Aktif</div>
                                            <div class="input-group mb-2" style="max-width: 320px;">
                                                <input type="text" class="form-control form-control-solid fw-bold"
                                                    value="{{ $referral_stats['active_code'] }}" readonly id="referralCode">
                                                <button class="btn btn-light-primary" type="button"
                                                    onclick="copyReferralCode()">
                                                    <i class="ki-outline ki-copy fs-4 me-1"></i> Copy
                                                </button>
                                            </div>
                                            <p class="text-muted fs-7 mb-3">Bagikan kode ini untuk mendapatkan reward dari
                                                referral!</p>
                                            <div class="d-flex flex-wrap gap-2">
                                                <button class="btn btn-success btn-sm" onclick="shareReferralCode()">
                                                    <i class="ki-outline ki-message-text fs-4 me-1"></i> Bagikan
                                                </button>
                                                <button class="btn btn-warning btn-sm" onclick="toggleReferralCode()">
                                                    <i class="ki-outline ki-cross fs-4 me-1"></i> Nonaktifkan
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div
                                        class="notice d-flex bg-light-warning rounded border border-warning border-dashed p-4">
                                        <i class="ki-outline ki-information fs-2x text-warning me-3"></i>
                                        <div class="flex-grow-1 text-center">
                                            <div class="fs-5 fw-bold text-gray-800">Belum Ada Kode Referral</div>
                                            <p class="text-muted fs-7 mb-3">Generate kode referral untuk mulai mendapatkan
                                                reward!</p>
                                            <button class="btn btn-primary" onclick="generateReferralCode()">
                                                <i class="ki-outline ki-plus fs-4 me-1"></i> Generate Kode Referral
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Daftar Siswa yang Menggunakan Kode -->
                <div class="row mb-6">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-people fs-4 me-2"></i>
                                    Daftar Siswa yang Menggunakan Kode
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="table-usages"
                                        class="table table-striped table-hover table-row-dashed align-middle gs-0 gy-3">
                                        <thead>
                                            <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                                                <th>No</th>
                                                <th>Nama Siswa</th>
                                                <th>No. Pendaftaran</th>
                                                <th>Telepon</th>
                                                <th>{{ $payment_status_label ?? 'Status Bayar' }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- DataTables -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Referral History Section -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-time fs-4 me-2"></i>
                                    Riwayat Referral
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="table-history"
                                        class="table table-striped table-hover table-row-dashed align-middle gs-0 gy-3">
                                        <thead>
                                            <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                                                <th>Tanggal</th>
                                                <th>Kode Referral</th>
                                                <th>User yang Direferral</th>
                                                <th>Status</th>
                                                <th>Reward</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- DataTables -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="assets/plugins/custom/datatables/datatables.bundle.js"></script>
    <script>
        $(document).ready(function() {
            // Usages Table
            $('#table-usages').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('staff.referral.get-usages-data') }}',
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'nama_siswa',
                        name: 'referred.full_name'
                    },
                    {
                        data: 'nomor_pendaftaran',
                        name: 'referred.nomorPendaftaran.nomor'
                    },
                    {
                        data: 'telepon',
                        name: 'referred.phone'
                    },
                    {
                        data: 'status_bayar',
                        name: 'status_bayar'
                    }
                ]
            });

            // History Table
            $('#table-history').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('staff.referral.get-history-data') }}',
                columns: [{
                        data: 'created_at',
                        name: 'created_at'
                    },
                    {
                        data: 'referral_code_used',
                        name: 'referral_code_used'
                    },
                    {
                        data: 'referred_user_name',
                        name: 'referred.full_name'
                    },
                    {
                        data: 'status',
                        name: 'status'
                    },
                    {
                        data: 'reward_amount',
                        name: 'reward_amount',
                        orderable: false,
                        searchable: false
                    }
                ],
                order: [
                    [0, 'desc']
                ]
            });
        });

        function generateReferralCode() {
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
                    Swal.fire({
                        title: 'Memproses...',
                        text: 'Sedang membuat kode referral',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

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
                        }
                    });
                }
            });
        }

        function copyReferralCode() {
            const codeInput = document.getElementById('referralCode');
            codeInput.select();
            codeInput.setSelectionRange(0, 99999);

            try {
                document.execCommand('copy');
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: 'Kode referral berhasil disalin: ' + codeInput.value,
                    timer: 2000,
                    showConfirmButton: false
                });
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Gagal menyalin kode referral'
                });
            }
        }

        function shareReferralCode() {
            const code = document.getElementById('referralCode').value;
            const message =
                `Halo! Saya ingin mengundang Anda untuk bergabung di PSB Istiqomah Sambas. Gunakan kode referal saya: ${code} untuk mendapatkan bonus khusus!`;

            const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(message)}`;
            const smsUrl = `sms:?body=${encodeURIComponent(message)}`;
            const emailUrl = `mailto:?subject=Undangan PSB Istiqomah Sambas&body=${encodeURIComponent(message)}`;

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

        function toggleReferralCode() {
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
                    const code = document.getElementById('referralCode').value;

                    // Show loading state
                    Swal.fire({
                        title: 'Memproses...',
                        text: 'Sedang mengubah status kode referral',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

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
                                text: response.message || 'Gagal mengubah status kode referral'
                            });
                        }
                    });
                }
            });
        }

        function showAlert(message, type, customContent = '') {
            const icon = type === 'success' ? 'success' :
                type === 'error' ? 'error' :
                type === 'info' ? 'info' : 'warning';

            Swal.fire({
                icon: icon,
                title: type === 'success' ? 'Berhasil!' : type === 'error' ? 'Error!' : type === 'info' ? 'Info' :
                    'Peringatan',
                text: message,
                html: customContent ? customContent : undefined,
                showConfirmButton: true,
                timer: type === 'success' ? 3000 : undefined,
                timerProgressBar: type === 'success' ? true : false
            });
        }
    </script>
@endpush
