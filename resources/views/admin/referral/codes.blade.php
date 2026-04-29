@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-0">Manajemen Kode Referral</h1>
                        <p class="text-muted">Kelola semua kode referral yang telah dibuat</p>
                    </div>
                    <div>
                        <button class="btn btn-success me-2" onclick="showCreateCodeModal()">
                            <i class="ki-outline ki-plus fs-4 me-1"></i>
                            Tambah Kode
                        </button>
                        <button class="btn btn-outline-primary me-2" onclick="refreshData()">
                            <i class="ki-outline ki-arrows-circle fs-4 me-1"></i>
                            Refresh
                        </button>
                        <button class="btn btn-primary" onclick="exportData()">
                            <i class="ki-outline ki-exit-up fs-4 me-1"></i>
                            Export
                        </button>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">
                                <i class="ki-outline ki-filter fs-4 me-2"></i>
                                Filter & Pencarian
                            </h5>
                            <button class="btn btn-sm btn-outline-secondary" onclick="clearFilters()">
                                <i class="ki-outline ki-cross fs-6 me-1"></i>
                                Reset Filter
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" id="statusFilter">
                                    <option value="">Semua Status</option>
                                    <option value="active">Aktif</option>
                                    <option value="inactive">Tidak Aktif</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Pencarian</label>
                                <input type="text" class="form-control" id="searchInput"
                                    placeholder="Cari kode, nama, phone, atau email...">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" id="startDate">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal Akhir</label>
                                <input type="date" class="form-control" id="endDate">
                            </div>
                        </div>

                        <!-- Active Filters Display -->
                        <div id="activeFilters" class="mt-3" style="display: none;">
                            <div class="d-flex flex-wrap gap-2">
                                <span class="text-muted">Filter aktif:</span>
                                <div id="filterTags"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Data Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="ki-outline ki-tag fs-4 me-2"></i>
                            Daftar Kode Referral
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="codesTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Kode Referral</th>
                                        <th>Pemilik</th>
                                        <th>Status</th>
                                        <th>Tanggal Dibuat</th>
                                        <th>Tanggal Expired</th>
                                        <th>Total Digunakan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toggle Status Modal -->
    <div class="modal fade" id="toggleStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Perubahan Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="toggleStatusMessage"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="confirmToggle">Ya, Ubah Status</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Code Details Modal -->
    <div class="modal fade" id="codeDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="ki-outline ki-tag fs-4 me-2"></i>
                        Detail Kode Referral
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="codeDetailsContent">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <div class="mt-2 text-muted">Memuat detail kode...</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Code Modal -->
    <div class="modal fade" id="createCodeModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h5 class="modal-title text-white">
                        <i class="ki-outline ki-plus fs-4 me-2"></i>
                        Tambah Kode Referral
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="createCodeForm">
                    <div class="modal-body">
                        <div class="mb-4">
                            <label class="form-label fw-bold">User <span class="text-danger">*</span></label>
                            <select class="form-select form-select-lg" id="user_id" name="user_id" required>
                                <option value="">Pilih User</option>
                            </select>
                            <div class="form-text">User yang akan memiliki kode referral ini</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Kode Referral</label>
                            <input type="text" class="form-control form-control-lg" id="referral_code"
                                name="referral_code" placeholder="Kosongkan untuk generate otomatis"
                                style="text-transform: uppercase;">
                            <div class="form-text">Kosongkan untuk generate otomatis (format: REF123456)</div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Status</label>
                                    <select class="form-select form-select-lg" id="is_active" name="is_active">
                                        <option value="1" selected>Aktif</option>
                                        <option value="0">Tidak Aktif</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Tanggal Expired</label>
                                    <input type="date" class="form-control form-control-lg" id="expires_at"
                                        name="expires_at">
                                    <div class="form-text">Kosongkan untuk tidak ada expired</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="ki-outline ki-check fs-4 me-2"></i>
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <link href="assets/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
    <script src="assets/plugins/custom/datatables/datatables.bundle.js"></script>
    <style>
        /* Action Buttons Styling */
        .btn-icon {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.475rem;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-icon:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .btn-icon:active {
            transform: translateY(0);
        }

        .btn-icon.btn-primary {
            background-color: #009ef7;
            color: white;
        }

        .btn-icon.btn-primary:hover {
            background-color: #0095e8;
            color: white;
        }

        .btn-icon.btn-success {
            background-color: #50cd89;
            color: white;
        }

        .btn-icon.btn-success:hover {
            background-color: #47be7d;
            color: white;
        }

        .btn-icon.btn-warning {
            background-color: #ffc700;
            color: #000;
        }

        .btn-icon.btn-warning:hover {
            background-color: #ffb800;
            color: #000;
        }

        .btn-icon.btn-danger {
            background-color: #f1416c;
            color: white;
        }

        .btn-icon.btn-danger:hover {
            background-color: #e91e63;
            color: white;
        }

        .btn-icon i {
            font-size: 14px;
        }

        /* Table action column - only center action column */
        .table td:has(.btn-icon) .d-flex {
            justify-content: center;
        }

        /* User name column - keep left aligned */
        #codesTable td:nth-child(3) .d-flex {
            justify-content: flex-start !important;
        }
    </style>
    <script>
        let codesTable;

        $(document).ready(function() {
            // Setup CSRF token for AJAX requests
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // Initialize DataTable
            codesTable = $('#codesTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('admin.referral.api.codes') }}',
                    data: function(d) {
                        d.status = $('#statusFilter').val();
                        d.search = $('#searchInput').val();
                        d.start_date = $('#startDate').val();
                        d.end_date = $('#endDate').val();
                    }
                },
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'referral_code_formatted',
                        name: 'referral_code'
                    },
                    {
                        data: 'user_name',
                        name: 'user_name',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'status_badge',
                        name: 'is_active',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'created_at_formatted',
                        name: 'created_at'
                    },
                    {
                        data: 'expires_at_formatted',
                        name: 'expires_at',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'usage_count',
                        name: 'usage_count',
                        orderable: true,
                        searchable: false
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ],
                order: [
                    [6, 'desc']
                ]
            });

            // Add event listeners for filters
            $('#statusFilter').on('change', function() {
                codesTable.draw();
            });

            $('#searchInput').on('keyup', debounce(function() {
                codesTable.draw();
            }, 500));

            $('#startDate, #endDate').on('change', function() {
                codesTable.draw();
            });

            // Disable DataTables default search box
            codesTable.on('preXhr.dt', function(e, settings, data) {
                // Clear DataTables default search if we have custom search
                if ($('#searchInput').val()) {
                    data.search.value = '';
                }
            });
        });

        function applyFilters() {
            codesTable.draw();
        }

        function removeFilter(filterKey) {
            switch (filterKey) {
                case 'status':
                    $('#statusFilter').val('').trigger('change');
                    break;
                case 'search':
                    $('#searchInput').val('');
                    codesTable.draw();
                    break;
                case 'start_date':
                    $('#startDate').val('').trigger('change');
                    break;
                case 'end_date':
                    $('#endDate').val('').trigger('change');
                    break;
            }
        }

        function clearFilters() {
            $('#statusFilter').val('');
            $('#searchInput').val('');
            $('#startDate').val('');
            $('#endDate').val('');
            codesTable.draw();
        }

        function toggleCodeStatus(codeId, currentStatus) {
            const modal = new bootstrap.Modal(document.getElementById('toggleStatusModal'));
            const message = document.getElementById('toggleStatusMessage');
            const confirmBtn = document.getElementById('confirmToggle');

            const newStatus = !currentStatus;
            message.textContent =
                `Apakah Anda yakin ingin ${newStatus ? 'mengaktifkan' : 'menonaktifkan'} kode referral ini?`;

            confirmBtn.onclick = function() {
                fetch(`{{ route('admin.referral.api.toggle-code', ['id' => ':id']) }}`.replace(':id', codeId), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showSuccess(data.message);
                            codesTable.draw();
                            modal.hide();
                        } else {
                            showError(data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showError('Terjadi kesalahan saat mengubah status');
                    });
            };

            modal.show();
        }

        function viewCodeDetails(codeId) {
            const modal = new bootstrap.Modal(document.getElementById('codeDetailsModal'));
            const contentDiv = document.getElementById('codeDetailsContent');

            // Show loading state
            contentDiv.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <div class="mt-2 text-muted">Memuat detail kode...</div>
                </div>
            `;

            modal.show();

            // Fetch code details
            fetch(`{{ route('admin.referral.api.code-details', ['id' => ':id']) }}`.replace(':id', codeId))
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayCodeDetails(data.data);
                    } else {
                        contentDiv.innerHTML = `
                            <div class="text-center py-4">
                                <i class="ki-outline ki-cross-circle fs-1 text-danger mb-3"></i>
                                <p class="text-danger">Gagal memuat detail kode</p>
                                <p class="text-muted">${data.message || 'Terjadi kesalahan'}</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    contentDiv.innerHTML = `
                        <div class="text-center py-4">
                            <i class="ki-outline ki-cross-circle fs-1 text-danger mb-3"></i>
                            <p class="text-danger">Terjadi kesalahan</p>
                            <p class="text-muted">Gagal memuat detail kode referral</p>
                        </div>
                    `;
                });
        }

        function displayCodeDetails(code) {
            const contentDiv = document.getElementById('codeDetailsContent');

            // Calculate usage statistics
            const usageCount = code.usage_count || 0;
            const isActive = code.is_active;
            const isExpired = code.expires_at && new Date(code.expires_at) < new Date();

            contentDiv.innerHTML = `
                <div class="row">
                    <!-- Code Information -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title mb-0">
                                    <i class="ki-outline ki-tag fs-5 me-2"></i>
                                    Informasi Kode
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Kode Referral</label>
                                    <div class="d-flex align-items-center">
                                        <span class="badge badge-light-primary fs-6 me-2">${code.referral_code}</span>
                                        <button class="btn btn-sm btn-outline-secondary" onclick="copyToClipboard('${code.referral_code}')">
                                            <i class="ki-outline ki-copy fs-6"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Status</label>
                                    <div>
                                        <span class="badge badge-light-${isActive ? 'success' : 'danger'} me-2">
                                            ${isActive ? 'Aktif' : 'Tidak Aktif'}
                                        </span>
                                        ${isExpired ? '<span class="badge badge-light-warning">Expired</span>' : ''}
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Total Digunakan</label>
                                    <div>
                                        <span class="badge badge-light-info fs-6">${usageCount} kali</span>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Tanggal Dibuat</label>
                                    <div class="text-muted">${new Date(code.created_at).toLocaleString('id-ID')}</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Tanggal Expired</label>
                                    <div class="text-muted">${code.expires_at ? new Date(code.expires_at).toLocaleString('id-ID') : 'Tidak ada'}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Owner Information -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title mb-0">
                                    <i class="ki-outline ki-user fs-5 me-2"></i>
                                    Informasi Pemilik
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="symbol symbol-50px me-3">
                                        <div class="symbol-label bg-light-primary">
                                            <i class="ki-outline ki-user fs-2"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="fw-bold fs-6">${code.user ? (code.user.full_name || code.user.name || 'Unknown') : 'Unknown'}</div>
                                        <div class="text-muted fs-7">ID: ${code.user ? code.user.id : 'N/A'}</div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Phone</label>
                                    <div class="text-muted">${code.user ? code.user.phone || 'Tidak ada' : 'Tidak ada'}</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Email</label>
                                    <div class="text-muted">${code.user ? code.user.email || 'Tidak ada' : 'Tidak ada'}</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Role</label>
                                    <div>
                                        <span class="badge badge-light-info">${code.user && code.user.role ? code.user.role.name : 'N/A'}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Usage Statistics -->
                    <div class="col-12 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title mb-0">
                                    <i class="ki-outline ki-chart-simple fs-5 me-2"></i>
                                    Statistik Penggunaan
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="text-center">
                                            <div class="fs-2 fw-bold text-primary">${usageCount}</div>
                                            <div class="text-muted">Total Digunakan</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="text-center">
                                            <div class="fs-2 fw-bold text-success">${isActive ? 'Aktif' : 'Tidak Aktif'}</div>
                                            <div class="text-muted">Status Kode</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="text-center">
                                            <div class="fs-2 fw-bold text-info">${code.created_at ? new Date(code.created_at).toLocaleDateString('id-ID') : 'N/A'}</div>
                                            <div class="text-muted">Tanggal Dibuat</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Summary Valid / Tidak Valid -->
                    <div class="col-12 mb-3">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="card card-bordered border-success">
                                    <div class="card-body py-3">
                                        <div class="d-flex align-items-center">
                                            <i class="ki-outline ki-check-circle fs-2x text-success me-3"></i>
                                            <div>
                                                <span class="fs-2 fw-bold text-success">${code.total_valid ?? 0}</span>
                                                <div class="text-muted fs-7">Total Valid (Sudah Bayar ${code.active_condition === 'term' ? 'Daftar Ulang' : 'Formulir'})</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card card-bordered border-danger">
                                    <div class="card-body py-3">
                                        <div class="d-flex align-items-center">
                                            <i class="ki-outline ki-cross-circle fs-2x text-danger me-3"></i>
                                            <div>
                                                <span class="fs-2 fw-bold text-danger">${code.total_tidak_valid ?? 0}</span>
                                                <div class="text-muted fs-7">Total Tidak Valid (Belum Bayar)</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Siswa yang Menggunakan Kode -->
                    <div class="col-12 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title mb-0">
                                    <i class="ki-outline ki-people fs-5 me-2"></i>
                                    Siswa yang Menggunakan Kode
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="codeDetailUsagesTable" class="table table-striped table-hover table-row-dashed align-middle gs-0 gy-3">
                                        <thead>
                                            <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                                                <th>No</th>
                                                <th>Nama Siswa</th>
                                                <th>No. Pendaftaran</th>
                                                <th>Telepon</th>
                                                <th>Status Formulir</th>
                                                <th>Status Daftar Ulang</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Init DataTable for usages (destroy if re-opened on same modal content)
            const usagesTable = document.getElementById('codeDetailUsagesTable');
            if (usagesTable && $.fn.DataTable.isDataTable('#codeDetailUsagesTable')) {
                $('#codeDetailUsagesTable').DataTable().destroy();
                $('#codeDetailUsagesTable').empty();
            }
            if (usagesTable) {
                $(usagesTable).DataTable({
                    data: code.usages || [],
                    columns: [{
                            data: 'no',
                            title: 'No',
                            className: 'text-center'
                        },
                        {
                            data: 'nama',
                            title: 'Nama Siswa'
                        },
                        {
                            data: 'nomor_pendaftaran',
                            title: 'No. Pendaftaran'
                        },
                        {
                            data: 'phone',
                            title: 'Telepon'
                        },
                        {
                            data: 'is_paid_formulir',
                            title: 'Status Formulir',
                            render: function(data) {
                                return data ?
                                    '<span class="badge badge-light-success">Sudah Bayar</span>' :
                                    '<span class="badge badge-light-danger">Belum Bayar</span>';
                            }
                        },
                        {
                            data: 'is_paid_term',
                            title: 'Status Daftar Ulang',
                            render: function(data) {
                                return data ?
                                    '<span class="badge badge-light-success">Sudah Bayar</span>' :
                                    '<span class="badge badge-light-danger">Belum Bayar</span>';
                            }
                        }
                    ],
                    pageLength: 10,
                    paging: true,
                    searching: true,
                    ordering: true,
                    info: true,
                    language: {
                        emptyTable: 'Tidak ada siswa yang menggunakan kode ini',
                        zeroRecords: 'Tidak ada data yang cocok'
                    }
                });
            }
        }

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                showSuccess('Kode referral berhasil disalin!');
            }, function(err) {
                showError('Gagal menyalin kode referral');
            });
        }

        function refreshData() {
            codesTable.draw();
            showSuccess('Data berhasil diperbarui');
        }

        function showCreateCodeModal() {
            // Load users for dropdown
            loadUsersForSelect('#user_id');

            const modal = new bootstrap.Modal(document.getElementById('createCodeModal'));
            modal.show();
        }

        function loadUsersForSelect(selector) {
            fetch('{{ route('admin.user-management.get-users') }}?per_page=1000')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data) {
                        const select = document.querySelector(selector);
                        select.innerHTML = '<option value="">Pilih User</option>';
                        const users = Array.isArray(data.data) ? data.data : (data.data.data || []);
                        users.forEach(user => {
                            const option = document.createElement('option');
                            option.value = user.id;
                            option.textContent =
                                `${user.full_name || user.name || 'User #' + user.id} - ${user.phone || ''}`;
                            select.appendChild(option);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading users:', error);
                    showError('Gagal memuat daftar user');
                });
        }

        // Handle create code form submission
        $('#createCodeForm').on('submit', function(e) {
            e.preventDefault();

            const formData = {
                user_id: $('#user_id').val(),
                referral_code: $('#referral_code').val(),
                is_active: $('#is_active').val(),
                expires_at: $('#expires_at').val() || null
            };

            $.ajax({
                url: '{{ route('admin.referral.api.create-code') }}',
                method: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        showSuccess(response.message);
                        $('#createCodeModal').modal('hide');
                        $('#createCodeForm')[0].reset();
                        codesTable.draw();
                    } else {
                        showError(response.message || 'Gagal membuat kode');
                    }
                },
                error: function(xhr) {
                    let errorMessage = 'Terjadi kesalahan saat membuat kode';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        const errors = Object.values(xhr.responseJSON.errors).flat();
                        errorMessage = errors.join(', ');
                    }
                    showError(errorMessage);
                }
            });
        });

        function deleteCode(id) {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: 'Kode referral akan dihapus. Jika kode sudah digunakan, tidak dapat dihapus. Tindakan ini tidak dapat dibatalkan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ route('admin.referral.api.delete-code', ['id' => ':id']) }}`.replace(':id',
                            id),
                        method: 'DELETE',
                        success: function(response) {
                            if (response.success) {
                                showSuccess(response.message);
                                codesTable.draw();
                            } else {
                                showError(response.message || 'Gagal menghapus kode');
                            }
                        },
                        error: function(xhr) {
                            let errorMessage = 'Terjadi kesalahan saat menghapus kode';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            }
                            showError(errorMessage);
                        }
                    });
                }
            });
        }

        function exportData() {
            // Get current filters
            const filters = {
                status: document.getElementById('statusFilter').value,
                search: document.getElementById('searchInput').value,
                start_date: document.getElementById('startDate').value,
                end_date: document.getElementById('endDate').value,
                format: 'csv'
            };

            // Remove empty filters
            Object.keys(filters).forEach(key => {
                if (!filters[key]) {
                    delete filters[key];
                }
            });

            // Show loading state
            const exportBtn = document.querySelector('button[onclick="exportData()"]');
            const originalText = exportBtn.innerHTML;
            exportBtn.innerHTML = '<i class="ki-outline ki-loading fs-4 me-1"></i>Exporting...';
            exportBtn.disabled = true;

            // Show info about what's being exported
            const activeFilters = Object.keys(filters).filter(key => filters[key] && key !== 'format');
            let exportMessage = 'Export data kode referral';
            if (activeFilters.length > 0) {
                exportMessage += ' dengan filter: ' + activeFilters.map(key => {
                    switch (key) {
                        case 'status':
                            return `Status: ${filters[key] === 'active' ? 'Aktif' : 'Tidak Aktif'}`;
                        case 'search':
                            return `Pencarian: "${filters[key]}"`;
                        case 'start_date':
                            return `Dari: ${new Date(filters[key]).toLocaleDateString('id-ID')}`;
                        case 'end_date':
                            return `Sampai: ${new Date(filters[key]).toLocaleDateString('id-ID')}`;
                        default:
                            return `${key}: ${filters[key]}`;
                    }
                }).join(', ');
            }

            showInfo(exportMessage);

            // Create URL with filters
            const params = new URLSearchParams(filters);
            const exportUrl = `{{ route('admin.referral.export.codes') }}?${params}`;

            // Create download link
            const link = document.createElement('a');
            link.href = exportUrl;
            link.download = `referral_codes_export_${new Date().toISOString().slice(0, 19).replace(/:/g, '-')}.csv`;

            // Trigger download
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            // Reset button state
            setTimeout(() => {
                exportBtn.innerHTML = originalText;
                exportBtn.disabled = false;
                showSuccess('Export berhasil! File akan segera terdownload.');
            }, 1000);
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

        // Debounce function
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
    </script>
@endpush
