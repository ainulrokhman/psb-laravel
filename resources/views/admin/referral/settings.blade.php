@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-0">Pengaturan Referral</h1>
                        <p class="text-muted">Konfigurasi sistem referral dan reward</p>
                    </div>
                    <div>
                        <button class="btn btn-outline-primary me-2" onclick="resetToDefault()">
                            <i class="ki-outline ki-arrows-circle fs-4 me-1"></i>
                            Reset Default
                        </button>
                        <button class="btn btn-outline-info me-2" onclick="showSyncModal()">
                            <i class="ki-outline ki-arrows-loop fs-4 me-1"></i>
                            Sinkronisasi
                        </button>
                        <button class="btn btn-primary" onclick="saveSettings()">
                            <i class="ki-outline ki-check fs-4 me-1"></i>
                            Simpan Pengaturan
                        </button>
                    </div>
                </div>

                <!-- Settings Form -->
                <form id="settingsForm">
                    <div class="row g-4">
                        <!-- Reward Settings -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        <i class="ki-outline ki-gift fs-4 me-2"></i>
                                        Pengaturan Reward
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-4">
                                        <label class="form-label">Syarat Valid Referral</label>
                                        <select class="form-select" id="referralValidCondition" name="referral_valid_condition">
                                            <option value="formulir">Pembayaran Formulir</option>
                                            <option value="term">Pembayaran Daftar Ulang (Term)</option>
                                        </select>
                                        <div class="form-text">Kapan reward diberikan kepada referrer</div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label">Jumlah Reward per Referral</label>
                                        <input type="number" class="form-control" id="referralRewardPoints"
                                            name="referral_reward_points" value="100000" min="0">
                                        <div class="form-text">Jumlah reward yang diberikan per referral valid</div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label">Jenis Reward Default</label>
                                        <select class="form-select" id="defaultRewardType" name="default_reward_type">
                                            <option value="points">Points</option>
                                            <option value="cashback">Cashback</option>
                                        </select>
                                        <div class="form-text">Jenis reward yang diberikan secara default</div>
                                    </div>


                                </div>
                            </div>
                        </div>

                        <!-- Code Settings -->
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        <i class="ki-outline ki-tag fs-4 me-2"></i>
                                        Pengaturan Kode Referral
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-4">
                                        <label class="form-label">Format Kode Referral</label>
                                        <input type="text" class="form-control" id="codeFormat" name="code_format"
                                            value="REF{6}" placeholder="REF{6}">
                                        <div class="form-text">Format kode referral (REF{6} = REF + 6 digit angka)</div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label">Durasi Expiry Kode (Hari)</label>
                                        <input type="number" class="form-control" id="codeExpiryDays"
                                            name="code_expiry_days" value="0" min="0" placeholder="0 = Tidak ada expiry">
                                        <div class="form-text">0 atau kosong = Tidak ada expiry</div>
                                    </div>
                                    
                                    <!-- Auto-generate removed per user request -->
                                    <input type="hidden" name="auto_generate_code" id="autoGenerateCode" value="0">
                                </div>
                            </div>
                        </div>






                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reset Confirmation Modal -->
    <div class="modal fade" id="resetModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Reset</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin mengembalikan semua pengaturan ke default? Tindakan ini tidak dapat
                        dibatalkan.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="confirmReset">Ya, Reset</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Sync Confirmation Modal -->
    <div class="modal fade" id="syncModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Sinkronisasi Data Reward</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Pilih metode sinkronisasi data reward:</p>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="syncMode" id="syncModeDefault" value="default" checked>
                        <label class="form-check-label" for="syncModeDefault">
                            <strong>Sinkronisasi Biasa</strong><br>
                            <span class="text-muted small">Hanya membuat reward baru yang valid. Reward lama tidak valid akan dibiarkan.</span>
                        </label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="syncMode" id="syncModeDelete" value="delete">
                        <label class="form-check-label" for="syncModeDelete">
                            <strong>Hapus Reward Lama/Tidak Valid</strong><br>
                            <span class="text-muted small">Reward yang tidak valid atau salah nominal akan DIHAPUS permanen. Data akan bersih.</span>
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="syncMode" id="syncModeExpire" value="expire">
                        <label class="form-check-label" for="syncModeExpire">
                            <strong>Expire/Cancel Reward Lama</strong><br>
                            <span class="text-muted small">Reward yang tidak valid akan statusnya diubah menjadi expired/cancelled.</span>
                        </label>
                    </div>
                    <div id="syncLoading" class="text-center mt-4 d-none">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <div class="mt-2 text-muted">Sedang memproses sinkronisasi...</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="btnCancelSync">Batal</button>
                    <button type="button" class="btn btn-primary" id="confirmSync" onclick="runSync()">Mulai Sinkronisasi</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Load settings on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadSettings();
        });

        function loadSettings() {
            fetch('{{ route('admin.referral.api.get-settings') }}')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        populateForm(data.data);
                    } else {
                        showError('Gagal memuat pengaturan');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Terjadi kesalahan saat memuat pengaturan');
                });
        }

        function populateForm(settings) {
            // Populate form fields with settings data
            Object.keys(settings).forEach(key => {
                const element = document.getElementById(key) || document.querySelector(`[name="${key}"]`);
                if (element) {
                    if (element.type === 'checkbox') {
                        element.checked = settings[key];
                    } else {
                        element.value = settings[key];
                    }
                }
            });
        }

        function saveSettings() {
            const formData = new FormData(document.getElementById('settingsForm'));
            const data = Object.fromEntries(formData.entries());

            // Convert checkbox values
            // No checkboxes left to handle specially
            /*
            const checkboxes = ['auto_generate_code', 'notify_referrer', 'notify_referred', 'notify_admin',
                'allow_self_referral', 'require_approval'
            ];
            checkboxes.forEach(checkbox => {
                const element = document.getElementById(checkbox);
                if (element) {
                    data[checkbox] = element.checked;
                }
            });
            */

            // Sync referral_reward_amount with referral_reward_points
            if (data.referral_reward_points) {
                data.referral_reward_amount = data.referral_reward_points;
            }

            fetch('{{ route('admin.referral.api.update-settings') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(data)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccess('Pengaturan berhasil disimpan');
                    } else {
                        showError(data.message || 'Gagal menyimpan pengaturan');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Terjadi kesalahan saat menyimpan pengaturan');
                });
        }

        function resetToDefault() {
            const modal = new bootstrap.Modal(document.getElementById('resetModal'));
            document.getElementById('confirmReset').onclick = function() {
                fetch('{{ route('admin.referral.api.reset-settings') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showSuccess('Pengaturan berhasil direset ke default');
                            loadSettings();
                            modal.hide();
                        } else {
                            showError(data.message || 'Gagal mereset pengaturan');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showError('Terjadi kesalahan saat mereset pengaturan');
                    });
            };

            modal.show();
        }

        function showSyncModal() {
            const modal = new bootstrap.Modal(document.getElementById('syncModal'));
            document.getElementById('syncLoading').classList.add('d-none');
            document.getElementById('confirmSync').disabled = false;
            document.getElementById('btnCancelSync').disabled = false;
            modal.show();
        }

        function runSync() {
            const mode = document.querySelector('input[name="syncMode"]:checked').value;
            const btnConfirm = document.getElementById('confirmSync');
            const btnCancel = document.getElementById('btnCancelSync');
            const loading = document.getElementById('syncLoading');

            btnConfirm.disabled = true;
            btnCancel.disabled = true;
            loading.classList.remove('d-none');

            fetch('{{ route('admin.referral.api.sync') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        mode: mode
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccess(data.message);
                        // Optional: Show output in a detailed modal or console
                        console.log(data.output);
                        if (data.output) {
                            showInfo('Output: ' + data.output.substring(0, 100) + '...');
                        }
                        bootstrap.Modal.getInstance(document.getElementById('syncModal')).hide();
                    } else {
                        showError(data.message || 'Gagal melakukan sinkronisasi');
                        btnConfirm.disabled = false;
                        btnCancel.disabled = false;
                        loading.classList.add('d-none');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Terjadi kesalahan saat sinkronisasi');
                    btnConfirm.disabled = false;
                    btnCancel.disabled = false;
                    loading.classList.add('d-none');
                });
        }

        function showSuccess(message) {
            toastr.success(message);
        }

        function showError(message) {
            toastr.error(message);
        }

        function showInfo(message) {
            toastr.info(message);
        }
    </script>
@endpush
