@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="ki-outline ki-notification-bing fs-2 text-primary"></i> WhatsApp Blast Management
                        </h3>
                    </div>
                    <div class="card-body">
                        <!-- Statistics Cards -->
                        <div class="row mb-4">
                            <div class="col-md-4">
                                <div class="info-box">
                                    <span class="info-box-icon bg-info">
                                        <i class="fas fa-users"></i>
                                    </span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Total Santri</span>
                                        <span class="info-box-number" id="total-santri">{{ $santri_count }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-box">
                                    <span class="info-box-icon bg-success">
                                        <i class="fas fa-phone"></i>
                                    </span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Dengan Nomor HP</span>
                                        <span class="info-box-number" id="santri-with-phone">-</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-box">
                                    <span class="info-box-icon bg-warning">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Tanpa Nomor HP</span>
                                        <span class="info-box-number" id="santri-without-phone">-</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Blast Form -->
                        <div class="row">
                            <div class="col-md-8">
                                <div class="card">
                                    <div class="card-header">
                                        <h4 class="card-title">Kirim Blast WhatsApp</h4>
                                    </div>
                                    <div class="card-body">
                                        <form id="blast-form">
                                            @csrf

                                            <!-- Role Selection -->
                                            <div class="form-group mb-4">
                                                <label for="role_selection">Pilih Role Target</label>
                                                <div class="row">
                                                    @foreach ($roles as $role)
                                                        <div class="col-md-4 mb-2">
                                                            <div class="form-check">
                                                                <input class="form-check-input role-checkbox"
                                                                    type="checkbox" value="{{ $role->id }}"
                                                                    id="role_{{ $role->id }}" name="role_ids[]"
                                                                    {{ $role->id == 2 ? 'checked' : '' }}>
                                                                <label class="form-check-label"
                                                                    for="role_{{ $role->id }}">
                                                                    {{ $role->name }}
                                                                </label>
                                                                <div class="role-stats" id="stats_{{ $role->id }}"
                                                                    style="display: none;">
                                                                    <small class="text-muted">
                                                                        Total: <span class="total-count">0</span> |
                                                                        Dengan HP: <span class="phone-count">0</span>
                                                                    </small>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <small class="form-text text-muted">
                                                    Pilih satu atau lebih role yang akan menerima blast WhatsApp
                                                </small>
                                            </div>

                                            <!-- Users List Section (DataTable) placed right below Role Target -->
                                            <div class="form-group mb-2 mt-2">
                                                <label class="form-label d-block">Daftar User (berdasarkan Role &
                                                    Filter)</label>
                                                <div class="row mb-3">
                                                    <div class="col-md-4">
                                                        <label for="paymentFilter" class="form-label">Filter Status
                                                            Pembayaran</label>
                                                        <select id="paymentFilter" name="payment_status"
                                                            class="form-control">
                                                            <option value="">Semua</option>
                                                            <option value="paid">Sudah Bayar</option>
                                                            <option value="unpaid">Belum Bayar</option>
                                                            <option value="pending">Pending</option>
                                                            <option value="failed">Failed</option>
                                                            <option value="expired">Expired</option>
                                                            <option value="settlement">Settlement</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label for="jenjangFilter" class="form-label">Filter Jenjang</label>
                                                        <select id="jenjangFilter" name="jenjang_id" class="form-control">
                                                            <option value="">Semua</option>
                                                            @if (!empty($jenjang_options))
                                                                @foreach ($jenjang_options as $opt)
                                                                    <option value="{{ $opt->id }}">{{ $opt->jenjang }}
                                                                    </option>
                                                                @endforeach
                                                            @endif
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                                id="select-all-users">
                                                                <i class="fas fa-check-double"></i> Pilih Semua
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                                                id="deselect-all-users">
                                                                <i class="fas fa-times"></i> Hapus Semua
                                                            </button>
                                                            <span class="ms-3 text-muted">
                                                                <strong id="selected-count">0</strong> user dipilih
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="table-responsive">
                                                    <table id="wa_users_table"
                                                        class="table table-striped table-bordered w-100">
                                                        <thead>
                                                            <tr>
                                                                <th width="50">
                                                                    <input type="checkbox" id="select-all-checkbox"
                                                                        class="form-check-input">
                                                                </th>
                                                                <th>Test</th>
                                                                <th>#</th>
                                                                <th>Nama</th>
                                                                <th>Nomor HP</th>
                                                                <th>Role</th>
                                                                <th>Status Pembayaran</th>
                                                                <th>Tgl Daftar</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody></tbody>
                                                    </table>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="min_delay_seconds">Delay Minimum (detik)</label>
                                                        <input type="number" class="form-control" id="min_delay_seconds"
                                                            name="min_delay_seconds" value="5" min="1"
                                                            max="300" required>
                                                        <small class="form-text text-muted">
                                                            Delay minimum antar pengiriman (1-300 detik)
                                                        </small>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="max_delay_seconds">Delay Maksimum (detik)</label>
                                                        <input type="number" class="form-control" id="max_delay_seconds"
                                                            name="max_delay_seconds" value="15" min="1"
                                                            max="600" required>
                                                        <small class="form-text text-muted">
                                                            Delay maksimum antar pengiriman (1-600 detik)
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Template Selection -->
                                            <div class="form-group mb-4">
                                                <label for="template_selection">Pilih Template Pesan</label>
                                                <div class="input-group">
                                                    <select class="form-control" id="template_selection"
                                                        name="template_id">
                                                        <option value="">-- Pilih Template (Opsional) --</option>
                                                    </select>
                                                    <button type="button" class="btn btn-outline-secondary"
                                                        id="refresh-templates-btn" title="Refresh Template List">
                                                        <i class="fas fa-sync-alt"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-primary"
                                                        id="live-edit-template-btn" title="Live Edit Template">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                </div>
                                                <small class="form-text text-muted">
                                                    Jika tidak memilih template, akan menggunakan template default blast
                                                </small>
                                            </div>

                                            <div class="alert alert-info">
                                                <i class="ki-outline ki-information-2 fs-4 me-2"></i>
                                                <strong>Random Delay:</strong> Sistem akan menggunakan delay acak antara
                                                nilai minimum dan maksimum untuk setiap pengiriman pesan. Ini membantu
                                                menghindari deteksi spam dan memberikan pengalaman yang lebih natural.
                                            </div>

                                            <div class="form-group">
                                                <div class="form-check">
                                                    <input type="checkbox" class="form-check-input" id="confirm"
                                                        name="confirm" required>
                                                    <label class="form-check-label" for="confirm">
                                                        Saya yakin ingin mengirim blast ke role yang dipilih
                                                    </label>
                                                </div>
                                            </div>

                                            <div class="form-group">
                                                <button type="submit" class="btn btn-primary" id="send-blast-btn">
                                                    <i class="ki-outline ki-send fs-2"></i> Kirim Blast
                                                </button>
                                                <button type="button" class="btn btn-info" id="preview-btn">
                                                    <i class="ki-outline ki-eye fs-2"></i> Preview Pesan
                                                </button>
                                                <button type="button" class="btn btn-success" id="spintax-preview-btn">
                                                    <i class="ki-outline ki-shuffle fs-2"></i> Preview Spintax
                                                </button>
                                            </div>

                                            <!-- Test Message Section -->
                                            <hr class="my-4">
                                            <h5 class="text-primary">Test Message</h5>
                                            <p class="text-muted">Kirim pesan test ke salah satu user dari role yang
                                                dipilih untuk memastikan pesan berfungsi dengan baik.</p>

                                            <div class="form-group">
                                                <label for="test-santri-select">Pilih User untuk Test:</label>
                                                <select class="form-control" id="test-santri-select"
                                                    name="test_santri_id">
                                                    <option value="">-- Pilih User --</option>
                                                </select>
                                            </div>

                                            <div class="form-group">
                                                <button type="button" class="btn btn-warning" id="send-test-btn"
                                                    disabled>
                                                    <i class="ki-outline ki-send fs-2"></i> Kirim Test Message
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h4 class="card-title">Informasi Blast</h4>
                                    </div>
                                    <div class="card-body">
                                        <div class="alert alert-info">
                                            <h5><i class="icon fas fa-info"></i> Informasi Penting!</h5>
                                            <ul class="mb-0">
                                                <li>Blast akan dikirim ke pengguna dengan role yang dipilih</li>
                                                <li>Pesan akan dikirim dengan delay yang ditentukan</li>
                                                <li>Pastikan koneksi internet stabil</li>
                                                <li>Proses ini tidak dapat dibatalkan setelah dimulai</li>
                                            </ul>
                                        </div>

                                        <div class="mt-3">
                                            <a href="{{ route('admin.message-templates.index') }}"
                                                class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-edit"></i> Kelola Template
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Progress Section -->
                        <div class="row mt-4" id="progress-section" style="display: none;">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4 class="card-title">Progress Pengiriman</h4>
                                    </div>
                                    <div class="card-body">
                                        <div class="progress mb-3">
                                            <div class="progress-bar progress-bar-striped progress-bar-animated"
                                                role="progressbar" style="width: 0%" id="progress-bar">
                                                0%
                                            </div>
                                        </div>
                                        <div id="progress-text">Memulai pengiriman...</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Results Section -->
                        <div class="row mt-4" id="results-section" style="display: none;">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4 class="card-title">Hasil Pengiriman</h4>
                                    </div>
                                    <div class="card-body">
                                        <div id="results-content"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Spintax Preview Section -->
                        <div class="row mt-4" id="spintax-preview-section" style="display: none;">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4 class="card-title">
                                            <i class="ki-outline ki-shuffle fs-2 text-success"></i> Preview Spintax
                                        </h4>
                                    </div>
                                    <div class="card-body">
                                        <div class="alert alert-info">
                                            <i class="ki-outline ki-information-2 fs-4 me-2"></i>
                                            <strong>Spintax:</strong> Sistem akan menghasilkan variasi pesan yang berbeda
                                            untuk setiap penerima, membuat pesan terlihat lebih natural dan human-readable.
                                        </div>
                                        <div id="spintax-variations"></div>
                                        <div class="mt-3">
                                            <button type="button" class="btn btn-sm btn-success"
                                                id="generate-more-variations">
                                                <i class="ki-outline ki-refresh fs-4"></i> Generate Lagi
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
            <!-- Jobs Monitoring Section -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title">
                                <i class="ki-outline ki-monitor fs-2 text-primary"></i> Monitoring Blast Jobs
                            </h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <button type="button" class="btn btn-primary" id="refresh-jobs-btn">
                                        <i class="fas fa-sync"></i> Refresh Status
                                    </button>
                                    <button type="button" class="btn btn-info" id="view-all-jobs-btn">
                                        <i class="fas fa-list"></i> Lihat Semua Jobs
                                    </button>
                                </div>
                            </div>

                            <div id="jobs-monitoring" class="mt-3">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle"></i> Klik "Refresh Status" untuk melihat status
                                            blast jobs yang sedang berjalan.
                                        </div>
                                    </div>
                                </div>

                                <div id="jobs-list" style="display: none;">
                                    <!-- Jobs will be populated here -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Preview Modal -->
    <div class="modal fade" id="preview-modal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="previewModalLabel">Preview Pesan Blast</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Preview untuk user: <strong id="preview-user-name"></strong></label>
                        <textarea class="form-control" rows="15" id="preview-message" readonly></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Edit Template Modal -->
    <div class="modal fade" id="live-edit-modal" tabindex="-1" aria-labelledby="liveEditModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="liveEditModalLabel">Live Edit Template</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="live-edit-form">
                        @csrf
                        <input type="hidden" id="edit-template-id" name="template_id">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="edit-template-name" class="form-label">Nama Template</label>
                                    <input type="text" class="form-control" id="edit-template-name" name="name"
                                        required>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="edit-template-type" class="form-label">Tipe Template</label>
                                    <select class="form-control" id="edit-template-type" name="type" required>
                                        <option value="general">General</option>
                                        <option value="blast">Blast</option>
                                        <option value="notification">Notification</option>
                                        <option value="reminder">Reminder</option>
                                    </select>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="edit-template-subject" class="form-label">Subject</label>
                                    <input type="text" class="form-control" id="edit-template-subject"
                                        name="subject">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label class="form-label">Variables yang Tersedia</label>
                                    <div class="alert alert-info">
                                        <small>
                                            <strong>Variables yang bisa digunakan:</strong><br>
                                            <code>{user_name}</code> - Nama user<br>
                                            <code>{user_phone}</code> - Nomor telepon user<br>
                                            <code>{user_pin}</code> - PIN user<br>
                                            <code>{user_email}</code> - Email user<br>
                                            <code>{user_role}</code> - Role user
                                        </small>
                                    </div>
                                </div>

                                <div class="form-group mb-3">
                                    <label class="form-label">Spintax Format</label>
                                    <div class="alert alert-warning">
                                        <small>
                                            <strong>Contoh Spintax:</strong><br>
                                            <code>{Assalamu'alaikum|Selamat pagi|Selamat siang}</code><br>
                                            <code>{Terima kasih|Thank you|Thanks}</code>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label for="edit-template-content" class="form-label">Content Template</label>
                            <textarea class="form-control" id="edit-template-content" name="content" rows="15" required
                                placeholder="Masukkan content template di sini..."></textarea>
                            <small class="form-text text-muted">
                                Gunakan variables seperti {user_name}, {user_phone}, {user_pin} untuk personalisasi pesan.
                            </small>
                        </div>

                        <div class="form-group mb-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="edit-template-active"
                                    name="is_active" checked>
                                <label class="form-check-label" for="edit-template-active">
                                    Template Aktif
                                </label>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-info" id="preview-template-btn">
                        <i class="fas fa-eye"></i> Preview
                    </button>
                    <button type="button" class="btn btn-primary" id="save-template-btn">
                        <i class="fas fa-save"></i> Simpan Template
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Template Preview Modal -->
    <div class="modal fade" id="template-preview-modal" tabindex="-1" aria-labelledby="templatePreviewModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="templatePreviewModalLabel">Preview Template</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Preview Template:</label>
                        <textarea class="form-control" rows="15" id="template-preview-content" readonly></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <link href="assets/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
    <script src="assets/plugins/custom/datatables/datatables.bundle.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Load statistics
            loadStats();
            // Jenjang options rendered server-side

            // Load user list for test (based on selected roles)
            loadUserList();

            // Initialize role selection
            initializeRoleSelection();
            // Initialize users DataTable
            let usersTable;
            initializeUsersTable();

            // Reload table when filter changes
            document.getElementById('paymentFilter').addEventListener('change', function() {
                if (usersTable) {
                    // Clear selection when filter changes
                    selectedUserIds.clear();
                    updateSelectedCount();
                    usersTable.ajax.reload();
                }
            });
            document.getElementById('jenjangFilter').addEventListener('change', function() {
                if (usersTable) {
                    // Clear selection when filter changes
                    selectedUserIds.clear();
                    updateSelectedCount();
                    usersTable.ajax.reload();
                }
            });

            // Load templates
            loadTemplates();

            // Live edit template button
            document.getElementById('live-edit-template-btn').addEventListener('click', function() {
                const selectedTemplate = document.getElementById('template_selection').value;

                if (!selectedTemplate) {
                    Swal.fire({
                        title: 'Pilih Template',
                        text: 'Pilih template terlebih dahulu untuk diedit',
                        icon: 'warning'
                    });
                    return;
                }

                // Load template details
                loadTemplateForEdit(selectedTemplate);
            });

            // Refresh templates button
            document.getElementById('refresh-templates-btn').addEventListener('click', function() {
                const btn = this;
                const originalHTML = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

                loadTemplates();

                setTimeout(() => {
                    btn.disabled = false;
                    btn.innerHTML = originalHTML;
                }, 1000);
            });

            // Spintax preview button
            document.getElementById('spintax-preview-btn').addEventListener('click', function() {
                const btn = this;
                const originalText = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = '<i class="ki-outline ki-loading fs-2"></i> Loading...';

                // Get selected template and roles
                const selectedTemplate = document.getElementById('template_selection').value;
                const selectedRoles = Array.from(document.querySelectorAll('.role-checkbox:checked')).map(
                    cb => cb.value);

                // Create request data
                const requestData = {
                    template_id: selectedTemplate || null,
                    role_ids: selectedRoles.length > 0 ? selectedRoles : [
                        2
                    ], // Default to Santri if no role selected
                    count: 5
                };

                fetch('{{ route('admin.whatsapp-blast.variations') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        },
                        body: JSON.stringify(requestData)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showSpintaxVariations(data.data);
                            document.getElementById('spintax-preview-section').style.display = 'block';
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message,
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            title: 'Error',
                            text: 'Terjadi kesalahan',
                            icon: 'error'
                        });
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    });
            });

            // Generate more variations button
            document.getElementById('generate-more-variations').addEventListener('click', function() {
                const btn = this;
                const originalText = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = '<i class="ki-outline ki-loading fs-4"></i> Generating...';

                // Get selected template and roles
                const selectedTemplate = document.getElementById('template_selection').value;
                const selectedRoles = Array.from(document.querySelectorAll('.role-checkbox:checked')).map(
                    cb => cb.value);

                // Create request data
                const requestData = {
                    template_id: selectedTemplate || null,
                    role_ids: selectedRoles.length > 0 ? selectedRoles : [
                        2
                    ], // Default to Santri if no role selected
                    count: 5
                };

                fetch('{{ route('admin.whatsapp-blast.variations') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        },
                        body: JSON.stringify(requestData)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showSpintaxVariations(data.data);
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message,
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            title: 'Error',
                            text: 'Terjadi kesalahan',
                            icon: 'error'
                        });
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    });
            });

            // Function to display spintax variations
            function showSpintaxVariations(data) {
                const container = document.getElementById('spintax-variations');
                let html = `<div class="alert alert-success mb-3">
                        <strong>Total Kemungkinan Variasi:</strong> ${data.total_possible.toLocaleString()} kombinasi
                        <br><strong>Sample User:</strong> ${data.sample_user}
                    </div>`;

                data.variations.forEach((variation, index) => {
                    html += `<div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0">Variasi ${index + 1}</h6>
                        </div>
                        <div class="card-body">
                            <pre style="white-space: pre-wrap; font-family: monospace; font-size: 12px; max-height: 200px; overflow-y: auto;">${variation}</pre>
                        </div>
                    </div>`;
                });

                container.innerHTML = html;
            }


            // Preview button
            document.getElementById('preview-btn').addEventListener('click', function() {
                console.log('Preview button clicked');

                // Show loading state
                const btn = this;
                const originalText = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="ki-outline ki-loading fs-2"></i> Loading...';

                // Get selected template
                const selectedTemplate = document.getElementById('template_selection').value;
                const selectedRoles = Array.from(document.querySelectorAll('.role-checkbox:checked')).map(
                    cb => cb.value);

                // Create preview data
                const previewData = {
                    template_id: selectedTemplate || null,
                    role_ids: selectedRoles.length > 0 ? selectedRoles : [
                        2
                    ], // Default to Santri if no role selected
                    user_name: 'Nama Santri (Preview)',
                    user_phone: '081234567890',
                    user_pin: '123456'
                };

                // Fetch preview from server
                fetch('{{ route('admin.whatsapp-blast.preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        },
                        body: JSON.stringify(previewData)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Set preview data
                            document.getElementById('preview-user-name').textContent = data.data
                                .sample_user || 'Nama Santri (Preview)';
                            document.getElementById('preview-message').value = data.data.message;

                            // Show modal - try multiple methods
                            const modalElement = document.getElementById('preview-modal');

                            // Method 1: Try Bootstrap 5
                            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                                console.log('Using Bootstrap 5 modal');
                                const modal = new bootstrap.Modal(modalElement);
                                modal.show();
                            }
                            // Method 2: Try jQuery
                            else if (typeof $ !== 'undefined' && $.fn.modal) {
                                console.log('Using jQuery modal');
                                $(modalElement).modal('show');
                            }
                            // Method 3: Try manual show
                            else {
                                console.log('Using manual modal show');
                                modalElement.style.display = 'block';
                                modalElement.classList.add('show');
                                document.body.classList.add('modal-open');

                                // Add backdrop
                                const backdrop = document.createElement('div');
                                backdrop.className = 'modal-backdrop fade show';
                                backdrop.id = 'preview-backdrop';
                                document.body.appendChild(backdrop);
                            }
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message || 'Gagal membuat preview',
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Preview error:', error);
                        Swal.fire({
                            title: 'Error',
                            text: 'Terjadi kesalahan saat membuat preview',
                            icon: 'error'
                        });
                    })
                    .finally(() => {
                        // Reset button
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    });
            });

            // Handle modal close events
            document.addEventListener('click', function(e) {
                // Close modal when clicking close button
                if (e.target.classList.contains('btn-close') || e.target.getAttribute('data-bs-dismiss') ===
                    'modal') {
                    const modal = document.getElementById('preview-modal');
                    modal.style.display = 'none';
                    modal.classList.remove('show');
                    document.body.classList.remove('modal-open');

                    // Remove backdrop
                    const backdrop = document.getElementById('preview-backdrop');
                    if (backdrop) {
                        backdrop.remove();
                    }
                }

                // Close modal when clicking outside
                if (e.target.id === 'preview-modal') {
                    const modal = document.getElementById('preview-modal');
                    modal.style.display = 'none';
                    modal.classList.remove('show');
                    document.body.classList.remove('modal-open');

                    // Remove backdrop
                    const backdrop = document.getElementById('preview-backdrop');
                    if (backdrop) {
                        backdrop.remove();
                    }
                }
            });

            // Test santri select change
            document.getElementById('test-santri-select').addEventListener('change', function() {
                const testBtn = document.getElementById('send-test-btn');
                if (this.value) {
                    testBtn.disabled = false;
                } else {
                    testBtn.disabled = true;
                }
            });

            // Send test message
            document.getElementById('send-test-btn').addEventListener('click', function() {
                const userId = document.getElementById('test-santri-select').value;
                const userName = document.getElementById('test-santri-select').selectedOptions[0].text;

                if (!userId) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Pilih user terlebih dahulu',
                        icon: 'error'
                    });
                    return;
                }

                // Get selected template
                const selectedTemplate = document.getElementById('template_selection').value;
                const templateName = selectedTemplate ?
                    document.getElementById('template_selection').selectedOptions[0].text :
                    'Template Default';

                if (!confirm(
                        `Apakah Anda yakin ingin mengirim test message ke ${userName} menggunakan ${templateName}?`
                    )) {
                    return;
                }

                const btn = this;
                const originalText = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="ki-outline ki-loading fs-2"></i> Mengirim...';

                // Create request data with template
                const requestData = {
                    santri_id: userId,
                    template_id: selectedTemplate || null
                };

                fetch('{{ route('admin.whatsapp-blast.test') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        },
                        body: JSON.stringify(requestData)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                title: 'Berhasil!',
                                text: data.message,
                                icon: 'success'
                            });
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message,
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            title: 'Error',
                            text: 'Terjadi kesalahan saat mengirim test message',
                            icon: 'error'
                        });
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    });
            });

            // Real-time validation for delay inputs
            document.getElementById('min_delay_seconds').addEventListener('input', function() {
                validateDelayInputs();
            });

            document.getElementById('max_delay_seconds').addEventListener('input', function() {
                validateDelayInputs();
            });

            // Validate delay inputs
            function validateDelayInputs() {
                const minDelay = parseInt(document.getElementById('min_delay_seconds').value);
                const maxDelay = parseInt(document.getElementById('max_delay_seconds').value);
                const minInput = document.getElementById('min_delay_seconds');
                const maxInput = document.getElementById('max_delay_seconds');

                // Reset validation states
                minInput.classList.remove('is-invalid');
                maxInput.classList.remove('is-invalid');

                if (isNaN(minDelay) || isNaN(maxDelay)) {
                    return true; // Let HTML5 validation handle empty/invalid values
                }

                if (maxDelay <= minDelay) {
                    maxInput.classList.add('is-invalid');
                    return false;
                }

                return true;
            }

            // Cancel blast job
            window.cancelBlastJob = function(batchId, btn) {
                if (!batchId) return;
                if (!confirm('Batalkan blast dengan Batch ID: ' + batchId + '?')) return;
                const original = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Membatalkan...';

                fetch('{{ route('admin.whatsapp-blast.cancel') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                'content')
                        },
                        body: JSON.stringify({
                            batch_id: batchId
                        })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                title: 'Dibatalkan',
                                text: data.message,
                                icon: 'success'
                            });
                            document.getElementById('refresh-jobs-btn').click();
                        } else {
                            Swal.fire({
                                title: 'Gagal',
                                text: data.message || 'Gagal membatalkan',
                                icon: 'error'
                            });
                        }
                    })
                    .catch(() => {
                        Swal.fire({
                            title: 'Error',
                            text: 'Terjadi kesalahan jaringan',
                            icon: 'error'
                        });
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = original;
                    });
            }

            // Send blast form
            document.getElementById('blast-form').addEventListener('submit', function(e) {
                e.preventDefault();

                if (!validateDelayInputs()) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Delay maksimum harus lebih besar dari delay minimum',
                        icon: 'error'
                    });
                    return;
                }

                // Check if at least one user is selected
                const selectedUserIdsArray = getSelectedUserIds();
                if (selectedUserIdsArray.length === 0) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Pilih minimal satu user untuk mengirim blast',
                        icon: 'error'
                    });
                    return;
                }

                // Check if at least one role is selected (for backward compatibility)
                const selectedRoles = document.querySelectorAll('.role-checkbox:checked');
                if (selectedRoles.length === 0) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Pilih minimal satu role untuk mengirim blast',
                        icon: 'error'
                    });
                    return;
                }

                const selectedRoleNames = Array.from(selectedRoles).map(cb => cb.nextElementSibling
                    .textContent.trim());
                if (!confirm(
                        `Apakah Anda yakin ingin mengirim blast ke ${selectedUserIdsArray.length} user yang dipilih?`
                    )) {
                    return;
                }

                // Get form data including template
                const formData = new FormData(this);
                const selectedTemplate = document.getElementById('template_selection').value;
                if (selectedTemplate) {
                    formData.append('template_id', selectedTemplate);
                }

                // Add selected user IDs
                selectedUserIdsArray.forEach(userId => {
                    formData.append('user_ids[]', userId);
                });

                const btn = document.getElementById('send-blast-btn');
                const originalText = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = '<i class="ki-outline ki-loading fs-2"></i> Mengirim...';
                document.getElementById('progress-section').style.display = 'block';
                document.getElementById('results-section').style.display = 'none';

                fetch('{{ route('admin.whatsapp-blast.send') }}', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        },
                        signal: AbortSignal.timeout(30000) // 30 second timeout
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                title: 'Berhasil!',
                                text: data.message,
                                icon: 'success'
                            });
                            showResults(data.data);
                            // Clear selection after successful send
                            selectedUserIds.clear();
                            $('.user-checkbox').prop('checked', false);
                            $('#select-all-checkbox').prop('checked', false);
                            updateSelectedCount();
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message,
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        let errorMessage = 'Terjadi kesalahan';

                        if (error.name === 'TimeoutError') {
                            errorMessage =
                                'Request timeout. Blast mungkin masih diproses di background.';
                        } else if (error.name === 'AbortError') {
                            errorMessage = 'Request dibatalkan.';
                        } else if (error.message.includes('Failed to fetch')) {
                            errorMessage = 'Koneksi terputus. Silakan coba lagi.';
                        }

                        Swal.fire({
                            title: 'Error',
                            text: errorMessage,
                            icon: 'error'
                        });
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    });
            });

            function loadStats() {
                fetch('{{ route('admin.whatsapp-blast.stats') }}')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('santri-with-phone').textContent = data.data
                                .santri_with_phone;
                            document.getElementById('santri-without-phone').textContent = data.data
                                .santri_without_phone;
                        }
                    })
                    .catch(error => {
                        console.error('Failed to load stats:', error);
                    });
            }

            function loadUserList() {
                // Get selected roles
                const selectedRoles = Array.from(document.querySelectorAll('.role-checkbox:checked'))
                    .map(cb => cb.value);

                if (selectedRoles.length === 0) {
                    // If no roles selected, use default (Santri)
                    selectedRoles.push('2');
                }

                // Build URL with role_ids parameter
                const url = `{{ route('admin.whatsapp-blast.user-list') }}?role_ids=${selectedRoles.join(',')}`;

                fetch(url)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const select = document.getElementById('test-santri-select');
                            select.innerHTML = '<option value="">-- Pilih User --</option>';

                            data.data.forEach(user => {
                                const option = document.createElement('option');
                                option.value = user.id;
                                option.textContent =
                                    `${user.full_name} (${user.phone}) - ${user.role ? user.role.name : 'Unknown Role'}`;
                                select.appendChild(option);
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Failed to load user list:', error);
                    });
            }

            function loadSantriList() {
                fetch('{{ route('admin.whatsapp-blast.santri-list') }}')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const select = document.getElementById('test-santri-select');
                            select.innerHTML = '<option value="">-- Pilih Santri --</option>';

                            data.data.forEach(santri => {
                                const option = document.createElement('option');
                                option.value = santri.id;
                                option.textContent = `${santri.full_name} (${santri.phone})`;
                                select.appendChild(option);
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Failed to load santri list:', error);
                    });
            }

            function showResults(data) {
                let html = '<div class="row">';
                html +=
                    '<div class="col-md-4"><div class="info-box"><span class="info-box-icon bg-info"><i class="ki-outline ki-people fs-2"></i></span><div class="info-box-content"><span class="info-box-text">Total</span><span class="info-box-number">' +
                    data.total_users + '</span></div></div></div>';
                html +=
                    '<div class="col-md-4"><div class="info-box"><span class="info-box-icon bg-success"><i class="ki-outline ki-check-circle fs-2"></i></span><div class="info-box-content"><span class="info-box-text">Berhasil</span><span class="info-box-number">' +
                    data.success_count + '</span></div></div></div>';
                html +=
                    '<div class="col-md-4"><div class="info-box"><span class="info-box-icon bg-danger"><i class="ki-outline ki-cross-circle fs-2"></i></span><div class="info-box-content"><span class="info-box-text">Gagal</span><span class="info-box-number">' +
                    data.failed_count + '</span></div></div></div>';
                html += '</div>';

                if (data.results && data.results.length > 0) {
                    html += '<div class="table-responsive mt-3">';
                    html += '<table class="table table-striped">';
                    html += '<thead><tr><th>Nama</th><th>Nomor HP</th><th>Status</th><th>Pesan</th></tr></thead>';
                    html += '<tbody>';

                    data.results.forEach(function(result) {
                        const statusClass = result.status === 'success' ? 'badge-success' : 'badge-danger';
                        html += '<tr>';
                        html += '<td>' + result.name + '</td>';
                        html += '<td>' + result.phone + '</td>';
                        html += '<td><span class="badge ' + statusClass + '">' + result.status +
                            '</span></td>';
                        html += '<td>' + result.message + '</td>';
                        html += '</tr>';
                    });

                    html += '</tbody></table></div>';
                }

                document.getElementById('results-content').innerHTML = html;
                document.getElementById('results-section').style.display = 'block';
            }

            // Jobs monitoring functionality
            document.getElementById('refresh-jobs-btn').addEventListener('click', function() {
                const btn = this;
                const originalText = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';

                fetch('{{ route('admin.whatsapp-blast.jobs') }}')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showJobsList(data.data);
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message,
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            title: 'Error',
                            text: 'Terjadi kesalahan',
                            icon: 'error'
                        });
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    });
            });

            // View all jobs button
            document.getElementById('view-all-jobs-btn').addEventListener('click', function() {
                const btn = this;
                const originalText = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';

                fetch('{{ route('admin.whatsapp-blast.jobs') }}')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showJobsList(data.data);
                            document.getElementById('jobs-list').style.display = 'block';
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message,
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            title: 'Error',
                            text: 'Terjadi kesalahan',
                            icon: 'error'
                        });
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    });
            });

            // Function to display jobs list
            function showJobsList(jobs) {
                const container = document.getElementById('jobs-list');

                if (jobs.length === 0) {
                    container.innerHTML =
                        '<div class="alert alert-info">Tidak ada blast jobs yang ditemukan.</div>';
                    return;
                }

                let html = '<div class="row">';

                jobs.forEach((job, index) => {
                    const statusClass = getStatusClass(job.status);
                    const progress = job.total_users > 0 ? Math.round(((job.completed + job.failed) / job
                        .total_users) * 100) : 0;

                    html += `
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title">Blast Job #${index + 1}</h5>
                            <span class="badge badge-${statusClass}">${job.status.toUpperCase()}</span>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Batch ID:</strong> ${job.batch_id}</p>
                                    <p><strong>Total Users:</strong> ${job.total_users}</p>
                                    <p><strong>Completed:</strong> ${job.completed}</p>
                                    <p><strong>Failed:</strong> ${job.failed}</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Started:</strong> ${new Date(job.started_at).toLocaleString()}</p>
                                    <p><strong>Completed:</strong> ${job.completed_at ? new Date(job.completed_at).toLocaleString() : 'N/A'}</p>
                                    <div class="progress">
                                        <div class="progress-bar" role="progressbar" style="width: ${progress}%"></div>
                                    </div>
                                    <small>Progress: ${progress}%</small>
                                    ${job.status === 'processing' ? `
                                                        <div class="mt-3">
                                                            <button type="button" class="btn btn-sm btn-danger" data-batch-id="${job.batch_id}" onclick="cancelBlastJob('${job.batch_id}', this)">
                                                                <i class="fas fa-stop"></i> Batalkan
                                                            </button>
                                                        </div>
                                                    ` : ''}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
                });

                html += '</div>';
                container.innerHTML = html;
            }

            // Function to get status class for styling
            function getStatusClass(status) {
                switch (status) {
                    case 'completed':
                    case 'finished':
                        return 'success';
                    case 'failed':
                        return 'danger';
                    case 'processing':
                        return 'warning';
                    case 'initializing':
                        return 'info';
                    default:
                        return 'secondary';
                }
            }

            // Initialize role selection functionality
            function initializeRoleSelection() {
                // Add event listeners to role checkboxes
                document.querySelectorAll('.role-checkbox').forEach(checkbox => {
                    checkbox.addEventListener('change', function() {
                        updateRoleStats();
                        validateRoleSelection();
                        loadUserList(); // Reload user list when roles change
                        if (usersTable) {
                            // Clear selection when roles change
                            selectedUserIds.clear();
                            updateSelectedCount();
                            usersTable.ajax.reload();
                        }
                    });
                });

                // Load initial role stats
                updateRoleStats();
            }

            function getSelectedRoleIds() {
                const selected = Array.from(document.querySelectorAll('.role-checkbox:checked')).map(cb => cb
                    .value);
                return selected.length ? selected : ['2'];
            }

            // Store selected user IDs
            let selectedUserIds = new Set();

            function initializeUsersTable() {
                const tableEl = $('#wa_users_table');
                usersTable = tableEl.DataTable({
                    processing: true,
                    serverSide: true,
                    searching: true,
                    lengthChange: true,
                    ajax: {
                        url: '{{ route('admin.whatsapp-blast.users-dt') }}',
                        data: function(d) {
                            d.role_ids = getSelectedRoleIds().join(',');
                            d.payment_status = document.getElementById('paymentFilter').value;
                            d.jenjang_id = document.getElementById('jenjangFilter').value;
                        }
                    },
                    order: [
                        [7, 'desc']
                    ], // Updated to column 7 (created_at) since we added id column
                    columns: [{
                            data: null,
                            orderable: false,
                            searchable: false,
                            width: '50px',
                            render: function(data, type, row) {
                                const userId = row.id || (row.DT_RowData && row.DT_RowData.id) ||
                                    '';
                                return '<input type="checkbox" class="form-check-input user-checkbox" data-user-id="' +
                                    userId + '">';
                            }
                        },
                        {
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'id',
                            name: 'id',
                            visible: false
                        }, // Hidden column to ensure id is available
                        {
                            data: 'full_name',
                            name: 'full_name'
                        },
                        {
                            data: 'phone',
                            name: 'phone'
                        },
                        {
                            data: 'role_name',
                            name: 'role_name',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'payment_status',
                            name: 'payment_status',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'created_at',
                            name: 'created_at'
                        }
                    ],
                    drawCallback: function(settings) {
                        // Restore checkbox states after table redraw
                        $('.user-checkbox').each(function() {
                            const userId = $(this).data('user-id');
                            if (selectedUserIds.has(userId.toString())) {
                                $(this).prop('checked', true);
                            }
                        });
                        updateSelectedCount();
                    }
                });

                // Handle select all checkbox in header
                $('#select-all-checkbox').on('change', function() {
                    const isChecked = $(this).prop('checked');
                    $('.user-checkbox').prop('checked', isChecked);

                    if (isChecked) {
                        // Get all user IDs from current page
                        usersTable.rows({
                            page: 'current'
                        }).every(function() {
                            const rowData = this.data();
                            if (rowData && rowData.id) {
                                selectedUserIds.add(rowData.id.toString());
                            }
                        });
                    } else {
                        // Remove all user IDs from current page
                        usersTable.rows({
                            page: 'current'
                        }).every(function() {
                            const rowData = this.data();
                            if (rowData && rowData.id) {
                                selectedUserIds.delete(rowData.id.toString());
                            }
                        });
                    }
                    updateSelectedCount();
                });

                // Handle individual checkbox change
                $(document).on('change', '.user-checkbox', function() {
                    const userId = $(this).data('user-id').toString();
                    if ($(this).prop('checked')) {
                        selectedUserIds.add(userId);
                    } else {
                        selectedUserIds.delete(userId);
                        $('#select-all-checkbox').prop('checked', false);
                    }
                    updateSelectedCount();
                });

                // Select all users button
                $('#select-all-users').on('click', function() {
                    // Select all users across all pages
                    usersTable.rows().every(function() {
                        const rowData = this.data();
                        if (rowData && rowData.id) {
                            selectedUserIds.add(rowData.id.toString());
                        }
                    });

                    // Check all checkboxes on current page
                    $('.user-checkbox').prop('checked', true);
                    $('#select-all-checkbox').prop('checked', true);
                    updateSelectedCount();
                });

                // Deselect all users button
                $('#deselect-all-users').on('click', function() {
                    selectedUserIds.clear();
                    $('.user-checkbox').prop('checked', false);
                    $('#select-all-checkbox').prop('checked', false);
                    updateSelectedCount();
                });
            }

            function updateSelectedCount() {
                const count = selectedUserIds.size;
                $('#selected-count').text(count);
            }

            function getSelectedUserIds() {
                return Array.from(selectedUserIds);
            }

            // No client fetch required

            // Update role statistics
            function updateRoleStats() {
                const selectedRoles = Array.from(document.querySelectorAll('.role-checkbox:checked'))
                    .map(cb => cb.value);

                if (selectedRoles.length === 0) {
                    // Hide all stats
                    document.querySelectorAll('.role-stats').forEach(stats => {
                        stats.style.display = 'none';
                    });
                    return;
                }

                // Fetch stats for selected roles
                fetch(`{{ route('admin.whatsapp-blast.stats-by-role') }}?role_ids=${selectedRoles.join(',')}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Update stats display
                            data.data.forEach(stat => {
                                const statsElement = document.getElementById(`stats_${stat.role_id}`);
                                if (statsElement) {
                                    statsElement.querySelector('.total-count').textContent = stat.total;
                                    statsElement.querySelector('.phone-count').textContent = stat
                                        .with_phone;
                                    statsElement.style.display = 'block';
                                }
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Failed to load role stats:', error);
                    });
            }

            // Validate role selection
            function validateRoleSelection() {
                const selectedRoles = document.querySelectorAll('.role-checkbox:checked');
                const sendBtn = document.getElementById('send-blast-btn');

                if (selectedRoles.length === 0) {
                    sendBtn.disabled = true;
                    sendBtn.title = 'Pilih minimal satu role untuk mengirim blast';
                } else {
                    sendBtn.disabled = false;
                    sendBtn.title = '';
                }
            }

            // Load available templates
            function loadTemplates() {
                console.log('Loading templates...');
                const select = document.getElementById('template_selection');
                if (select) {
                    select.innerHTML = '<option value="">-- Loading templates... --</option>';
                    select.disabled = true;
                }

                fetch('{{ route('admin.whatsapp-blast.templates') }}')
                    .then(response => {
                        console.log('Template response status:', response.status);
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        console.log('Template data:', data);
                        if (data.success) {
                            if (select) {
                                select.innerHTML = '<option value="">-- Pilih Template (Opsional) --</option>';
                                select.disabled = false;

                                if (data.data && data.data.length > 0) {
                                    data.data.forEach(template => {
                                        const option = document.createElement('option');
                                        option.value = template.id;
                                        option.textContent = `${template.name} (${template.type})`;
                                        select.appendChild(option);
                                    });
                                    console.log('Templates loaded successfully:', data.data.length);
                                } else {
                                    console.log('No templates found');
                                    const option = document.createElement('option');
                                    option.value = '';
                                    option.textContent = '-- Tidak ada template aktif --';
                                    select.appendChild(option);
                                }
                            } else {
                                console.error('Template selection element not found');
                            }
                        } else {
                            console.error('Failed to load templates:', data.message);
                            if (select) {
                                select.innerHTML = '<option value="">-- Error: ' + data.message +
                                    ' --</option>';
                                select.disabled = false;
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Failed to load templates:', error);
                        // Show error message to user
                        if (select) {
                            select.innerHTML = '<option value="">-- Error loading templates --</option>';
                            select.disabled = false;
                        }
                    });
            }

            // Load template for editing
            function loadTemplateForEdit(templateId) {
                fetch(`{{ route('admin.whatsapp-blast.template-details') }}?template_id=${templateId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Populate form with template data
                            document.getElementById('edit-template-id').value = data.data.id;
                            document.getElementById('edit-template-name').value = data.data.name;
                            document.getElementById('edit-template-type').value = data.data.type;
                            document.getElementById('edit-template-subject').value = data.data.subject || '';
                            document.getElementById('edit-template-content').value = data.data.content;
                            document.getElementById('edit-template-active').checked = data.data.is_active;

                            // Show modal
                            const modal = new bootstrap.Modal(document.getElementById('live-edit-modal'));
                            modal.show();
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message,
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error loading template:', error);
                        Swal.fire({
                            title: 'Error',
                            text: 'Gagal memuat template',
                            icon: 'error'
                        });
                    });
            }

            // Preview template button
            document.getElementById('preview-template-btn').addEventListener('click', function() {
                const content = document.getElementById('edit-template-content').value;

                if (!content.trim()) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Content template tidak boleh kosong',
                        icon: 'warning'
                    });
                    return;
                }

                const btn = this;
                const originalText = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preview...';

                fetch('{{ route('admin.whatsapp-blast.template-preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        },
                        body: JSON.stringify({
                            content: content,
                            template_id: document.getElementById('edit-template-id').value
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Show preview modal
                            document.getElementById('template-preview-content').value = data.data
                                .preview_content;
                            const previewModal = new bootstrap.Modal(document.getElementById(
                                'template-preview-modal'));
                            previewModal.show();
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message,
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error previewing template:', error);
                        Swal.fire({
                            title: 'Error',
                            text: 'Gagal membuat preview',
                            icon: 'error'
                        });
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    });
            });

            // Save template button
            document.getElementById('save-template-btn').addEventListener('click', function() {
                const form = document.getElementById('live-edit-form');
                const formData = new FormData(form);

                // Validate form
                if (!formData.get('name') || !formData.get('content')) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Nama dan content template tidak boleh kosong',
                        icon: 'warning'
                    });
                    return;
                }

                const btn = this;
                const originalText = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

                fetch('{{ route('admin.whatsapp-blast.template-update') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        },
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                title: 'Berhasil!',
                                text: data.message,
                                icon: 'success'
                            }).then(() => {
                                // Close modal
                                const modal = bootstrap.Modal.getInstance(document
                                    .getElementById('live-edit-modal'));
                                modal.hide();

                                // Reload templates
                                loadTemplates();
                            });
                        } else {
                            Swal.fire({
                                title: 'Error',
                                text: data.message,
                                icon: 'error'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error saving template:', error);
                        Swal.fire({
                            title: 'Error',
                            text: 'Gagal menyimpan template',
                            icon: 'error'
                        });
                    })
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    });
            });
        });
    </script>
@endpush
