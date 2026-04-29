@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-0">Relasi Referral</h1>
                        <p class="text-muted">Monitor hubungan referral antar pengguna</p>
                    </div>
                    <div>
                        <button class="btn btn-success me-2" onclick="showCreateRelationshipModal()">
                            <i class="ki-outline ki-plus fs-4 me-1"></i>
                            Tambah Relasi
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

                <!-- Stats Cards -->
                <div class="row g-4 mb-6">
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-primary text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold" id="totalRelationships">0</div>
                                    <div class="fs-6">Total Relasi</div>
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
                                    <div class="fs-2 fw-bold" id="completedRelationships">0</div>
                                    <div class="fs-6">Berhasil</div>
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
                                    <div class="fs-2 fw-bold" id="pendingRelationships">0</div>
                                    <div class="fs-6">Pending</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-hourglass fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-danger text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold" id="cancelledRelationships">0</div>
                                    <div class="fs-6">Dibatalkan</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-cross-circle fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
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
                            <button class="btn btn-sm btn-outline-secondary" onclick="resetFilters()">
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
                                    <option value="pending">Pending</option>
                                    <option value="completed">Berhasil</option>
                                    <option value="cancelled">Dibatalkan</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Pencarian</label>
                                <input type="text" class="form-control" id="searchInput"
                                    placeholder="Cari nama referrer atau referred...">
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
                    </div>
                </div>

                <!-- Data Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="ki-outline ki-people fs-4 me-2"></i>
                            Daftar Relasi Referral
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="relationshipsTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Pemilik Referral</th>
                                        <th>Penerima Referral</th>
                                        <th>Kode Digunakan</th>
                                        <th>Status</th>
                                        <th>Tanggal Dibuat</th>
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

    <!-- Relationship Details Modal -->
    <div class="modal fade" id="relationshipDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Relasi Referral</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="relationshipDetailsContent">
                    <!-- Content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Relationship Modal -->
    <div class="modal fade" id="createRelationshipModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <h5 class="modal-title text-white">Tambah Relasi Referral</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="createRelationshipForm">
                    <div class="modal-body">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Referrer (Pemberi Referral) <span class="text-danger">*</span></label>
                            <select class="form-select form-select-lg" id="referrer_id" name="referrer_id" data-control="select2" data-placeholder="Pilih User Referrer" required>
                                <option value="">Pilih User Referrer</option>
                            </select>
                            <div class="form-text">User yang memberikan referral</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Referred (Penerima Referral) <span class="text-danger">*</span></label>
                            <select class="form-select form-select-lg" id="referred_id" name="referred_id" data-control="select2" data-placeholder="Pilih User Referred" required>
                                <option value="">Pilih User Referred</option>
                            </select>
                            <div class="form-text">User yang menerima referral</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Kode Referral <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-lg" id="referral_code_used" name="referral_code_used" 
                                placeholder="Akan otomatis terisi dari referrer" style="text-transform: uppercase;" readonly>
                            <div class="form-text">Kode referral akan otomatis diambil dari referrer yang dipilih</div>
                            <div id="referral_code_error" class="text-danger mt-2" style="display: none;"></div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Status</label>
                                    <select class="form-select form-select-lg" id="status" name="status">
                                        <option value="completed" selected>Completed</option>
                                        <option value="pending">Pending</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Reward Status</label>
                                    <select class="form-select form-select-lg" id="reward_status" name="reward_status">
                                        <option value="pending" selected>Pending</option>
                                        <option value="given">Given</option>
                                        <option value="expired">Expired</option>
                                    </select>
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

        .btn-icon i {
            font-size: 14px;
        }

        /* Table action column - only center action column */
        .table td:has(.btn-icon) .d-flex {
            justify-content: center;
        }
        
        /* User name columns - keep left aligned */
        #relationshipsTable td:nth-child(2) .d-flex,
        #relationshipsTable td:nth-child(3) .d-flex {
            justify-content: flex-start !important;
        }
    </style>
    <script>
        let relationshipsTable;

        $(document).ready(function() {
            // Setup CSRF token for AJAX requests
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // Load stats
            loadStats();

            // Initialize DataTable
            relationshipsTable = $('#relationshipsTable').DataTable({
                processing: true,
                serverSide: true,
                buttons: [],
                ajax: {
                    url: '{{ route('admin.referral.api.relationships') }}',
                    data: function(d) {
                        d.status = $('#statusFilter').val();
                        d.custom_search = $('#searchInput').val();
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
                        data: 'referrer_name',
                        name: 'referrer_name',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'referred_name',
                        name: 'referred_name',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'referral_code_used_badge',
                        name: 'referral_code_used'
                    },
                    {
                        data: 'status_badge',
                        name: 'status',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'created_at_formatted',
                        name: 'created_at'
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
                relationshipsTable.draw();
            });

            $('#searchInput').on('keyup', debounce(function() {
                relationshipsTable.draw();
            }, 500));

            $('#startDate, #endDate').on('change', function() {
                relationshipsTable.draw();
            });


        });

        function loadStats() {
            fetch('{{ route('admin.referral.api.stats') }}')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('totalRelationships').textContent = data.data.total_relationships;
                        document.getElementById('completedRelationships').textContent = data.data
                            .completed_relationships;
                        document.getElementById('pendingRelationships').textContent = data.data.pending_relationships ||
                            0;
                        document.getElementById('cancelledRelationships').textContent = data.data
                            .cancelled_relationships || 0;
                    }
                })
                .catch(error => {
                    console.error('Error loading stats:', error);
                });
        }

        function applyFilters() {
            relationshipsTable.draw();
        }

        function resetFilters() {
            $('#statusFilter').val('');
            $('#searchInput').val('');
            $('#startDate').val('');
            $('#endDate').val('');
            relationshipsTable.draw();
            showSuccess('Filter berhasil direset');
        }

        function viewRelationshipDetails(relationshipId) {
            try {
                const modalElement = document.getElementById('relationshipDetailsModal');
                if (!modalElement) {
                    showError('Modal tidak ditemukan');
                    return;
                }

                const modal = new bootstrap.Modal(modalElement);
                const content = document.getElementById('relationshipDetailsContent');

                if (!content) {
                    showError('Content area tidak ditemukan');
                    return;
                }

                content.innerHTML = `
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                `;

                modal.show();

                // Load relationship details
                fetch(`{{ route('admin.referral.api.relationship-details', ['id' => ':id']) }}`.replace(':id', relationshipId))
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            content.innerHTML = generateRelationshipDetails(data.data);
                        } else {
                            content.innerHTML = '<div class="alert alert-danger">Gagal memuat detail relasi: ' + (data
                                .message || 'Unknown error') + '</div>';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        content.innerHTML = '<div class="alert alert-danger">Terjadi kesalahan saat memuat detail: ' +
                            error.message + '</div>';
                    });
            } catch (error) {
                console.error('Error initializing modal:', error);
                showError('Terjadi kesalahan saat membuka modal');
            }
        }

        function getStatusColor(status) {
            switch (status) {
                case 'completed':
                    return 'success';
                case 'pending':
                    return 'warning';
                case 'cancelled':
                    return 'danger';
                default:
                    return 'secondary';
            }
        }

        function getStatusText(status) {
            switch (status) {
                case 'completed':
                    return 'Berhasil';
                case 'pending':
                    return 'Pending';
                case 'cancelled':
                    return 'Dibatalkan';
                default:
                    return status;
            }
        }

        function getRewardStatusColor(status) {
            switch (status) {
                case 'given':
                    return 'success';
                case 'pending':
                    return 'warning';
                case 'expired':
                    return 'danger';
                default:
                    return 'secondary';
            }
        }

        function getRewardStatusText(status) {
            switch (status) {
                case 'given':
                    return 'Diberikan';
                case 'pending':
                    return 'Pending';
                case 'expired':
                    return 'Expired';
                default:
                    return status;
            }
        }

        function generateRelationshipDetails(relationship) {
            return `
        <div class="row">
            <div class="col-md-6">
                <h6 class="fw-bold">Referrer (Pemberi Referral)</h6>
                <div class="card bg-light-primary">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="symbol symbol-50px me-3">
                                <div class="symbol-label bg-primary">
                                    <i class="ki-outline ki-user fs-2x text-white"></i>
                                </div>
                            </div>
                            <div>
                                <div class="fw-bold fs-5">${relationship.referrer ? (relationship.referrer.full_name || relationship.referrer.name || 'User #' + relationship.referrer.id) : 'Unknown'}</div>
                                <div class="text-muted">${relationship.referrer ? relationship.referrer.phone : ''}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <h6 class="fw-bold">Referred (Penerima Referral)</h6>
                <div class="card bg-light-success">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="symbol symbol-50px me-3">
                                <div class="symbol-label bg-success">
                                    <i class="ki-outline ki-user fs-2x text-white"></i>
                                </div>
                            </div>
                            <div>
                                <div class="fw-bold fs-5">${relationship.referred ? (relationship.referred.full_name || relationship.referred.name || 'User #' + relationship.referred.id) : 'Unknown'}</div>
                                <div class="text-muted">${relationship.referred ? relationship.referred.phone : ''}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-6">
                <h6 class="fw-bold">Informasi Referral</h6>
                <table class="table table-sm">
                    <tr>
                        <td><strong>Kode Digunakan:</strong></td>
                        <td><span class="badge badge-light-info">${relationship.referral_code_used}</span></td>
                    </tr>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td><span class="badge badge-light-${getStatusColor(relationship.status)}">${getStatusText(relationship.status)}</span></td>
                    </tr>
                    <tr>
                        <td><strong>Reward Status:</strong></td>
                        <td><span class="badge badge-light-${getRewardStatusColor(relationship.reward_status)}">${getRewardStatusText(relationship.reward_status)}</span></td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6 class="fw-bold">Timeline</h6>
                <div class="timeline">
                    <div class="timeline-item">
                        <div class="timeline-line w-40px"></div>
                        <div class="timeline-icon symbol symbol-circle symbol-40px">
                            <div class="symbol-label bg-light-primary">
                                <i class="ki-outline ki-user fs-6"></i>
                            </div>
                        </div>
                        <div class="timeline-content m-0">
                            <div class="fs-6 fw-bold">Relasi Dibuat</div>
                            <div class="text-muted fs-7">${new Date(relationship.created_at).toLocaleString('id-ID')}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
        }

        function refreshData() {
            relationshipsTable.draw();
            loadStats();
            showSuccess('Data berhasil diperbarui');
        }

        function exportData() {
            const params = new URLSearchParams();
            const status = $('#statusFilter').val();
            const search = $('#searchInput').val();
            const startDate = $('#startDate').val();
            const endDate = $('#endDate').val();

            if (status) params.append('status', status);
            if (search) params.append('custom_search', search);
            if (startDate) params.append('start_date', startDate);
            if (endDate) params.append('end_date', endDate);

            const url = '{{ route('admin.referral.export.relationships') }}' + (params.toString() ? '?' + params.toString() : '');
            window.location.href = url;
        }

        function showCreateRelationshipModal() {
            const modal = new bootstrap.Modal(document.getElementById('createRelationshipModal'));
            modal.show();
            
            // Initialize Select2 after modal is shown
            setTimeout(function() {
                initializeSelect2Users('#referrer_id');
                initializeSelect2Users('#referred_id');
            }, 300);
        }

        function initializeSelect2Users(selector) {
            // Destroy existing select2 if any
            if ($(selector).hasClass('select2-hidden-accessible')) {
                $(selector).select2('destroy');
            }

            $(selector).select2({
                dropdownParent: $('#createRelationshipModal'),
                minimumInputLength: 2,
                allowClear: true,
                placeholder: $(selector).data('placeholder') || 'Pilih User',
                width: '100%',
                ajax: {
                    url: '{{ route('admin.user-management.get-users') }}',
                    type: 'GET',
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            search: params.term || '',
                            per_page: 20,
                            page: params.page || 1,
                            format: 'select2'
                        };
                    },
                    processResults: function(response, params) {
                        params.page = params.page || 1;
                        
                        if (response && response.success) {
                            // Handle Select2 format response
                            if (response.results && Array.isArray(response.results)) {
                                return {
                                    results: response.results,
                                    pagination: response.pagination || {
                                        more: response.results.length === 20
                                    }
                                };
                            }
                            
                            // Handle regular format response (paginated)
                            let users = [];
                            if (response.data) {
                                if (Array.isArray(response.data)) {
                                    users = response.data.map(function(user) {
                                        const name = user.full_name || user.name || ('User #' + user.id);
                                        const phone = user.phone || '';
                                        return {
                                            id: user.id,
                                            text: name + (phone ? ' - ' + phone : '')
                                        };
                                    });
                                } else if (response.data.data && Array.isArray(response.data.data)) {
                                    users = response.data.data.map(function(user) {
                                        const name = user.full_name || user.name || ('User #' + user.id);
                                        const phone = user.phone || '';
                                        return {
                                            id: user.id,
                                            text: name + (phone ? ' - ' + phone : '')
                                        };
                                    });
                                }
                            }

                            // Check if there are more pages
                            const hasMore = response.pagination ? 
                                (response.pagination.current_page < response.pagination.last_page) : 
                                (users.length === 20);

                            return {
                                results: users,
                                pagination: {
                                    more: hasMore
                                }
                            };
                        }

                        // Error or no data
                        console.error('Select2 AJAX Error:', response);
                        return {
                            results: [],
                            pagination: {
                                more: false
                            }
                        };
                    },
                    cache: true,
                    error: function(xhr, status, error) {
                        console.error('Select2 AJAX Error:', {
                            xhr: xhr,
                            status: status,
                            error: error,
                            response: xhr.responseJSON
                        });
                    }
                },
                language: {
                    inputTooShort: function() {
                        return 'Masukkan minimal 2 karakter untuk mencari';
                    },
                    searching: function() {
                        return 'Mencari...';
                    },
                    noResults: function() {
                        return 'Tidak ada user ditemukan';
                    },
                    loadingMore: function() {
                        return 'Memuat lebih banyak...';
                    }
                }
            });
        }

        // Handle referrer selection - auto-fill referral code
        $(document).on('select2:select', '#referrer_id', function(e) {
            const referrerId = e.params.data.id;
            if (referrerId) {
                loadReferralCode(referrerId);
            } else {
                $('#referral_code_used').val('');
                $('#referral_code_error').hide();
            }
        });

        // Handle referrer clear
        $(document).on('select2:clear', '#referrer_id', function() {
            $('#referral_code_used').val('');
            $('#referral_code_error').hide();
        });

        function loadReferralCode(userId) {
            $('#referral_code_used').val('Memuat...');
            $('#referral_code_error').hide();
            
            fetch(`{{ route('admin.referral.api.get-user-referral-code', ['id' => ':id']) }}`.replace(':id', userId))
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.code) {
                        $('#referral_code_used').val(data.code);
                        $('#referral_code_error').hide();
                    } else {
                        $('#referral_code_used').val('');
                        $('#referral_code_error').text(data.message || 'User belum memiliki kode referral').show();
                    }
                })
                .catch(error => {
                    console.error('Error loading referral code:', error);
                    $('#referral_code_used').val('');
                    $('#referral_code_error').text('Gagal memuat kode referral').show();
                });
        }

        // Handle modal close - destroy select2
        $('#createRelationshipModal').on('hidden.bs.modal', function() {
            if ($('#referrer_id').hasClass('select2-hidden-accessible')) {
                $('#referrer_id').select2('destroy');
            }
            if ($('#referred_id').hasClass('select2-hidden-accessible')) {
                $('#referred_id').select2('destroy');
            }
            // Reset form
            $('#createRelationshipForm')[0].reset();
            $('#referral_code_error').hide();
        });

        // Handle create relationship form submission
        $('#createRelationshipForm').on('submit', function(e) {
            e.preventDefault();
            
            const referralCode = $('#referral_code_used').val();
            if (!referralCode || referralCode === 'Memuat...') {
                showError('Kode referral belum dimuat. Pastikan referrer memiliki kode referral.');
                return;
            }

            const formData = {
                referrer_id: $('#referrer_id').val(),
                referred_id: $('#referred_id').val(),
                referral_code_used: referralCode.toUpperCase(),
                status: $('#status').val(),
                reward_status: $('#reward_status').val()
            };

            $.ajax({
                url: '{{ route('admin.referral.api.create-relationship') }}',
                method: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        showSuccess(response.message);
                        $('#createRelationshipModal').modal('hide');
                        $('#createRelationshipForm')[0].reset();
                        relationshipsTable.draw();
                        loadStats();
                    } else {
                        showError(response.message || 'Gagal membuat relasi');
                    }
                },
                error: function(xhr) {
                    let errorMessage = 'Terjadi kesalahan saat membuat relasi';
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

        function deleteRelationship(id) {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: 'Relasi referral akan dihapus beserta reward dan aktivitas terkait. Tindakan ini tidak dapat dibatalkan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ route('admin.referral.api.delete-relationship', ['id' => ':id']) }}`.replace(':id', id),
                        method: 'DELETE',
                        success: function(response) {
                            if (response.success) {
                                showSuccess(response.message);
                                relationshipsTable.draw();
                                loadStats();
                            } else {
                                showError(response.message || 'Gagal menghapus relasi');
                            }
                        },
                        error: function(xhr) {
                            let errorMessage = 'Terjadi kesalahan saat menghapus relasi';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            }
                            showError(errorMessage);
                        }
                    });
                }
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
