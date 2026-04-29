@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-0">Manajemen Reward</h1>
                        <p class="text-muted">Kelola reward dan hadiah untuk sistem referral</p>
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
                                    <div class="fs-2 fw-bold" id="totalRewards">0</div>
                                    <div class="fs-6">Total Reward</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-gift fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-warning text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold" id="pendingRewards">0</div>
                                    <div class="fs-6">Pending</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-hourglass fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-success text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold" id="claimedRewards">0</div>
                                    <div class="fs-6">Diklaim</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-check-circle fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-danger text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold" id="expiredRewards">0</div>
                                    <div class="fs-6">Expired</div>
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
                                    <option value="claimed">Diklaim</option>
                                    <option value="rejected">Ditolak</option>
                                    <option value="expired">Expired</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Jenis Reward</label>
                                <select class="form-select" id="typeFilter">
                                    <option value="">Semua Jenis</option>
                                    <option value="points">Points</option>
                                    <option value="discount">Discount</option>
                                    <option value="cashback">Cashback</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Pencarian</label>
                                <input type="text" class="form-control" id="searchInput" placeholder="Cari nama user...">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal</label>
                                <input type="date" class="form-control" id="dateFilter">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Data Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="ki-outline ki-gift fs-4 me-2"></i>
                            Daftar Reward
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="rewardsTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>User</th>
                                        <th>Jenis Reward</th>
                                        <th>Nilai</th>
                                        <th>Status</th>
                                        <th>Tanggal Dibuat</th>
                                        <th>Tanggal Diklaim</th>
                                        <th>Expired</th>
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

    <!-- Approve/Reject Modal -->
    <div class="modal fade" id="actionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="actionModalTitle">Konfirmasi Aksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="actionModalMessage"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="confirmAction">Konfirmasi</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reward Details Modal -->
    <div class="modal fade" id="rewardDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Reward</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="rewardDetailsContent">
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

        .btn-icon.btn-success {
            background-color: #50cd89;
            color: white;
        }

        .btn-icon.btn-success:hover {
            background-color: #47be7d;
            color: white;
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
        #rewardsTable td:nth-child(2) .d-flex {
            justify-content: flex-start !important;
        }
    </style>
    <script>
        let rewardsTable;
        let currentRewardId = null;
        let currentAction = null;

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
            rewardsTable = $('#rewardsTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('admin.referral.api.rewards') }}',
                    data: function(d) {
                        d.status = $('#statusFilter').val();
                        d.type = $('#typeFilter').val();
                        d.search = $('#searchInput').val();
                        d.date = $('#dateFilter').val();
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
                        data: 'reward_type_badge',
                        name: 'reward_type',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'reward_value_formatted',
                        name: 'reward_value',
                        orderable: false,
                        searchable: false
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
                        data: 'claimed_at_formatted',
                        name: 'claimed_at',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'expires_at_formatted',
                        name: 'expires_at',
                        orderable: false,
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
                    [5, 'desc']
                ]
            });

            // Add event listeners for filters
            $('#statusFilter, #typeFilter, #dateFilter').on('change', function() {
                rewardsTable.draw();
            });

            $('#searchInput').on('keyup', debounce(function() {
                rewardsTable.draw();
            }, 500));

            // Disable DataTables default search box
            rewardsTable.on('preXhr.dt', function(e, settings, data) {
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
                        document.getElementById('totalRewards').textContent = data.data.total_rewards;
                        document.getElementById('pendingRewards').textContent = data.data.pending_rewards;
                        document.getElementById('claimedRewards').textContent = data.data.claimed_rewards;
                        document.getElementById('expiredRewards').textContent = data.data.expired_rewards || 0;
                    }
                })
                .catch(error => {
                    console.error('Error loading stats:', error);
                });
        }


        function approveReward(rewardId) {
            currentRewardId = rewardId;
            currentAction = 'approve';

            const modal = new bootstrap.Modal(document.getElementById('actionModal'));
            document.getElementById('actionModalTitle').textContent = 'Approve Reward';
            document.getElementById('actionModalMessage').textContent = 'Apakah Anda yakin ingin menyetujui reward ini?';
            document.getElementById('confirmAction').className = 'btn btn-success';
            document.getElementById('confirmAction').textContent = 'Approve';

            modal.show();
        }

        function rejectReward(rewardId) {
            currentRewardId = rewardId;
            currentAction = 'reject';

            const modal = new bootstrap.Modal(document.getElementById('actionModal'));
            document.getElementById('actionModalTitle').textContent = 'Reject Reward';
            document.getElementById('actionModalMessage').textContent = 'Apakah Anda yakin ingin menolak reward ini?';
            document.getElementById('confirmAction').className = 'btn btn-danger';
            document.getElementById('confirmAction').textContent = 'Reject';

            modal.show();
        }

        // Add event listener for confirm action
        $(document).ready(function() {
            $(document).on('click', '#confirmAction', function() {
                if (currentAction === 'approve') {
                    performAction(`{{ route('admin.referral.api.approve-reward', ['id' => ':id']) }}`.replace(':id', currentRewardId), 'POST');
                } else if (currentAction === 'reject') {
                    performAction(`{{ route('admin.referral.api.reject-reward', ['id' => ':id']) }}`.replace(':id', currentRewardId), 'POST');
                }
            });
        });

        function performAction(url, method) {
            fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccess(data.message);
                        rewardsTable.draw();
                        loadStats();
                        bootstrap.Modal.getInstance(document.getElementById('actionModal')).hide();
                    } else {
                        showError(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Terjadi kesalahan saat melakukan aksi');
                });
        }

        function viewRewardDetails(rewardId) {
            try {
                const modalElement = document.getElementById('rewardDetailsModal');
                if (!modalElement) {
                    showError('Modal tidak ditemukan');
                    return;
                }

                const modal = new bootstrap.Modal(modalElement);
                const content = document.getElementById('rewardDetailsContent');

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

                // Load reward details
                fetch(`{{ route('admin.referral.api.reward-details', ['id' => ':id']) }}`.replace(':id', rewardId))
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            content.innerHTML = generateRewardDetails(data.data);
                        } else {
                            content.innerHTML = '<div class="alert alert-danger">Gagal memuat detail reward: ' + (data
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

        function getTypeColor(type) {
            switch (type) {
                case 'points':
                    return 'primary';
                case 'discount':
                    return 'success';
                case 'cashback':
                    return 'warning';
                default:
                    return 'secondary';
            }
        }

        function getTypeText(type) {
            switch (type) {
                case 'points':
                    return 'Points';
                case 'discount':
                    return 'Discount';
                case 'cashback':
                    return 'Cashback';
                default:
                    return type;
            }
        }

        function getStatusColor(status) {
            switch (status) {
                case 'claimed':
                    return 'success';
                case 'pending':
                    return 'warning';
                case 'expired':
                    return 'danger';
                case 'rejected':
                    return 'danger';
                default:
                    return 'secondary';
            }
        }

        function getStatusText(status) {
            switch (status) {
                case 'claimed':
                    return 'Diklaim';
                case 'pending':
                    return 'Pending';
                case 'expired':
                    return 'Expired';
                case 'rejected':
                    return 'Ditolak';
                default:
                    return status;
            }
        }

        function formatRewardValue(value, type) {
            switch (type) {
                case 'points':
                    return `${parseInt(value).toLocaleString('id-ID')} Points`;
                case 'discount':
                    return `${value}%`;
                case 'cashback':
                    return `Rp ${parseInt(value).toLocaleString('id-ID')}`;
                default:
                    return value;
            }
        }

        function generateRewardDetails(reward) {
            const referrer = reward.referral_relationship ? reward.referral_relationship.referrer : null;
            const referred = reward.referral_relationship ? reward.referral_relationship.referred : null;

            return `
        <div class="row">
            <div class="col-md-6">
                <h6 class="fw-bold mb-3">Informasi Reward</h6>
                <table class="table table-sm">
                    <tr>
                        <td><strong>Jenis:</strong></td>
                        <td><span class="badge badge-light-${getTypeColor(reward.reward_type)}">${getTypeText(reward.reward_type)}</span></td>
                    </tr>
                    <tr>
                        <td><strong>Nilai:</strong></td>
                        <td><strong>${formatRewardValue(reward.reward_value, reward.reward_type)}</strong></td>
                    </tr>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td><span class="badge badge-light-${getStatusColor(reward.status)}">${getStatusText(reward.status)}</span></td>
                    </tr>
                    <tr>
                        <td><strong>Dibuat:</strong></td>
                        <td>${new Date(reward.created_at).toLocaleString('id-ID')}</td>
                    </tr>
                    <tr>
                        <td><strong>Diklaim:</strong></td>
                        <td>${reward.claimed_at ? new Date(reward.claimed_at).toLocaleString('id-ID') : '-'}</td>
                    </tr>
                    <tr>
                        <td><strong>Expired:</strong></td>
                        <td>${reward.expires_at ? new Date(reward.expires_at).toLocaleString('id-ID') : '-'}</td>
                    </tr>
                    ${reward.description ? `
                                            <tr>
                                                <td><strong>Deskripsi:</strong></td>
                                                <td>${reward.description}</td>
                                            </tr>
                                            ` : ''}
                </table>
            </div>
            <div class="col-md-6">
                <h6 class="fw-bold mb-3">Penerima Reward</h6>
                <div class="card bg-light-primary mb-3">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="symbol symbol-50px me-3">
                                <div class="symbol-label bg-primary">
                                    <i class="ki-outline ki-user fs-2x text-white"></i>
                                </div>
                            </div>
                            <div>
                                <div class="fw-bold fs-5">${reward.user ? (reward.user.full_name || reward.user.name || 'User #' + reward.user.id) : 'Unknown'}</div>
                                <div class="text-muted">${reward.user ? reward.user.phone : ''}</div>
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
    `;
        }

        function applyFilters() {
            rewardsTable.draw();
        }

        function resetFilters() {
            $('#statusFilter').val('');
            $('#typeFilter').val('');
            $('#searchInput').val('');
            $('#dateFilter').val('');
            rewardsTable.draw();
            showSuccess('Filter berhasil direset');
        }

        function refreshData() {
            rewardsTable.draw();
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

        function deleteReward(id) {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: 'Reward akan dihapus. Tindakan ini tidak dapat dibatalkan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ route('admin.referral.api.delete-reward', ['id' => ':id']) }}`.replace(':id', id),
                        method: 'DELETE',
                        success: function(response) {
                            if (response.success) {
                                showSuccess(response.message);
                                rewardsTable.draw();
                            } else {
                                showError(response.message || 'Gagal menghapus reward');
                            }
                        },
                        error: function(xhr) {
                            let errorMessage = 'Terjadi kesalahan saat menghapus reward';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            }
                            showError(errorMessage);
                        }
                    });
                }
            });
        }
    </script>
@endpush
