@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-0">Aktivitas Referral</h1>
                        <p class="text-muted">Monitor semua aktivitas dalam sistem referral</p>
                    </div>
                    <div>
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
                                    <div class="fs-2 fw-bold" id="totalActivities">0</div>
                                    <div class="fs-6">Total Aktivitas</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-notepad-edit fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-success text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold" id="codeGenerated">0</div>
                                    <div class="fs-6">Kode Dibuat</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-tag fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-info text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold" id="referralsUsed">0</div>
                                    <div class="fs-6">Referral Digunakan</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-people fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-warning text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold" id="rewardsClaimed">0</div>
                                    <div class="fs-6">Reward Diklaim</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-gift fs-3x text-white-50"></i>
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
                                <label class="form-label">Jenis Aktivitas</label>
                                <select class="form-select" id="activityTypeFilter">
                                    <option value="">Semua Jenis</option>
                                    <option value="code_generated">Kode Dibuat</option>
                                    <option value="code_shared">Kode Dibagikan</option>
                                    <option value="referral_used">Referral Digunakan</option>
                                    <option value="reward_claimed">Reward Diklaim</option>
                                    <option value="code_activated">Kode Diaktifkan</option>
                                    <option value="code_deactivated">Kode Dinonaktifkan</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Pencarian</label>
                                <input type="text" class="form-control" id="searchInput"
                                    placeholder="Cari nama user atau kode...">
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
                            <i class="ki-outline ki-notepad-edit fs-4 me-2"></i>
                            Daftar Aktivitas
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="activitiesTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>User</th>
                                        <th>Jenis Aktivitas</th>
                                        <th>Kode Referral</th>
                                        <th>Deskripsi</th>
                                        <th>IP Address</th>
                                        <th>Tanggal</th>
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

    <!-- Activity Details Modal -->
    <div class="modal fade" id="activityDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Aktivitas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="activityDetailsContent">
                    <!-- Content will be loaded here -->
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
        
        /* User name column - keep left aligned */
        #activitiesTable td:nth-child(2) .d-flex {
            justify-content: flex-start !important;
        }
    </style>
    <script>
        let activitiesTable;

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
            activitiesTable = $('#activitiesTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('admin.referral.api.activities') }}',
                    data: function(d) {
                        d.activity_type = $('#activityTypeFilter').val();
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
                        data: 'user_name',
                        name: 'user_name',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'activity_type_badge',
                        name: 'activity_type',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'referral_code_badge',
                        name: 'referral_code',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'description',
                        name: 'description',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'ip_address',
                        name: 'ip_address',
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
            $('#activityTypeFilter').on('change', function() {
                activitiesTable.draw();
            });

            $('#searchInput').on('keyup', debounce(function() {
                activitiesTable.draw();
            }, 500));

            $('#startDate, #endDate').on('change', function() {
                activitiesTable.draw();
            });

            // Disable DataTables default search box
            activitiesTable.on('preXhr.dt', function(e, settings, data) {
                // Clear DataTables default search if we have custom search
                if ($('#searchInput').val()) {
                    data.search.value = '';
                }
            });
        });

        function loadStats() {
            fetch('{{ route('admin.referral.api.stats') }}')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('totalActivities').textContent = data.data.total_activities;
                        document.getElementById('codeGenerated').textContent = data.data.code_generated || 0;
                        document.getElementById('referralsUsed').textContent = data.data.referrals_used || 0;
                        document.getElementById('rewardsClaimed').textContent = data.data.rewards_claimed || 0;
                    }
                })
                .catch(error => {
                    console.error('Error loading stats:', error);
                });
        }

        function applyFilters() {
            activitiesTable.draw();
        }

        function resetFilters() {
            $('#activityTypeFilter').val('');
            $('#searchInput').val('');
            $('#startDate').val('');
            $('#endDate').val('');
            activitiesTable.draw();
            showSuccess('Filter berhasil direset');
        }

        function viewActivityDetails(activityId) {
            try {
                const modalElement = document.getElementById('activityDetailsModal');
                if (!modalElement) {
                    showError('Modal tidak ditemukan');
                    return;
                }

                const modal = new bootstrap.Modal(modalElement);
                const content = document.getElementById('activityDetailsContent');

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

                // Load activity details
                fetch(`{{ route('admin.referral.api.activity-details', ['id' => ':id']) }}`.replace(':id', activityId))
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            content.innerHTML = generateActivityDetails(data.data);
                        } else {
                            content.innerHTML = '<div class="alert alert-danger">Gagal memuat detail aktivitas: ' + (
                                data.message || 'Unknown error') + '</div>';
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

        function getActivityTypeColor(type) {
            switch (type) {
                case 'code_generated':
                    return 'primary';
                case 'code_shared':
                    return 'info';
                case 'referral_used':
                    return 'success';
                case 'reward_claimed':
                    return 'warning';
                case 'code_activated':
                    return 'success';
                case 'code_deactivated':
                    return 'danger';
                default:
                    return 'secondary';
            }
        }

        function getActivityTypeText(type) {
            switch (type) {
                case 'code_generated':
                    return 'Kode Dibuat';
                case 'code_shared':
                    return 'Kode Dibagikan';
                case 'referral_used':
                    return 'Referral Digunakan';
                case 'reward_claimed':
                    return 'Reward Diklaim';
                case 'code_activated':
                    return 'Kode Diaktifkan';
                case 'code_deactivated':
                    return 'Kode Dinonaktifkan';
                default:
                    return type;
            }
        }

        function getActivityDescription(type) {
            switch (type) {
                case 'code_generated':
                    return 'User membuat kode referral baru';
                case 'code_shared':
                    return 'User membagikan kode referral';
                case 'referral_used':
                    return 'Kode referral digunakan untuk registrasi';
                case 'reward_claimed':
                    return 'User mengklaim reward';
                case 'code_activated':
                    return 'Kode referral diaktifkan';
                case 'code_deactivated':
                    return 'Kode referral dinonaktifkan';
                default:
                    return 'Aktivitas referral';
            }
        }

        function generateActivityDetails(activity) {
            const referrer = activity.referral_relationship ? activity.referral_relationship.referrer : null;
            const referred = activity.referral_relationship ? activity.referral_relationship.referred : null;

            return `
        <div class="row">
            <div class="col-md-6">
                <h6 class="fw-bold mb-3">Informasi Aktivitas</h6>
                <table class="table table-sm">
                    <tr>
                        <td><strong>Jenis:</strong></td>
                        <td><span class="badge badge-light-${getActivityTypeColor(activity.activity_type)}">${getActivityTypeText(activity.activity_type)}</span></td>
                    </tr>
                    <tr>
                        <td><strong>Deskripsi:</strong></td>
                        <td>${getActivityDescription(activity.activity_type)}</td>
                    </tr>
                    <tr>
                        <td><strong>Kode Referral:</strong></td>
                        <td>${activity.referral_code ? `<span class="badge badge-light-info">${activity.referral_code}</span>` : '-'}</td>
                    </tr>
                    <tr>
                        <td><strong>IP Address:</strong></td>
                        <td><code>${activity.ip_address || '-'}</code></td>
                    </tr>
                    <tr>
                        <td><strong>User Agent:</strong></td>
                        <td><small class="text-muted">${activity.user_agent ? activity.user_agent.substring(0, 100) + (activity.user_agent.length > 100 ? '...' : '') : '-'}</small></td>
                    </tr>
                    <tr>
                        <td><strong>Waktu:</strong></td>
                        <td>
                            <div class="fw-bold">${new Date(activity.created_at).toLocaleDateString('id-ID')}</div>
                            <div class="text-muted fs-7">${new Date(activity.created_at).toLocaleTimeString('id-ID')}</div>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6 class="fw-bold mb-3">User yang Melakukan Aktivitas</h6>
                <div class="card bg-light-primary mb-3">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="symbol symbol-50px me-3">
                                <div class="symbol-label bg-primary">
                                    <i class="ki-outline ki-user fs-2x text-white"></i>
                                </div>
                            </div>
                            <div>
                                <div class="fw-bold fs-5">${activity.user ? (activity.user.full_name || activity.user.name || 'User #' + activity.user.id) : 'Unknown'}</div>
                                <div class="text-muted">${activity.user ? activity.user.phone : ''}</div>
                                <div class="text-muted fs-7">ID: ${activity.user ? activity.user.id : 'N/A'}</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                ${referrer || referred ? `
                                            <h6 class="fw-bold mb-3">Informasi Referral</h6>
                                            <div class="row">
                                                ${referrer ? `
                    <div class="col-12 mb-2">
                        <div class="card bg-light-success">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="symbol symbol-40px me-3">
                                        <div class="symbol-label bg-success">
                                            <i class="ki-outline ki-user fs-6 text-white"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="fw-bold">Referrer</div>
                                        <div class="text-muted fs-7">${referrer.full_name || referrer.name || 'User #' + referrer.id}</div>
                                        <div class="text-muted fs-7">${referrer.phone || ''}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    ` : ''}
                                                
                                                ${referred ? `
                    <div class="col-12 mb-2">
                        <div class="card bg-light-info">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="symbol symbol-40px me-3">
                                        <div class="symbol-label bg-info">
                                            <i class="ki-outline ki-user fs-6 text-white"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="fw-bold">Referred</div>
                                        <div class="text-muted fs-7">${referred.full_name || referred.name || 'User #' + referred.id}</div>
                                        <div class="text-muted fs-7">${referred.phone || ''}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    ` : ''}
                                            </div>
                                            ` : ''}
            </div>
        </div>
        
        ${activity.metadata ? `
                                        <div class="row mt-4">
                                            <div class="col-12">
                                                <h6 class="fw-bold">Data Tambahan (Metadata)</h6>
                                                <div class="card bg-light-info">
                                                    <div class="card-body">
                                                        <pre class="mb-0" style="max-height: 200px; overflow-y: auto;">${JSON.stringify(activity.metadata, null, 2)}</pre>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        ` : ''}
    `;
        }

        function refreshData() {
            activitiesTable.draw();
            loadStats();
            showSuccess('Data berhasil diperbarui');
        }

        function exportData() {
            showInfo('Fitur export akan segera tersedia');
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
