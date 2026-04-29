@extends('layouts.main')

@section('title', 'Manajemen User')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-users mr-2"></i>
                            Manajemen User
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                                data-bs-target="#modal-user">
                                <i class="fas fa-plus mr-1"></i>
                                Tambah User
                            </button>
                            <button type="button" class="btn btn-success" id="exportBtn">
                                <i class="fas fa-download mr-1"></i>
                                Export
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Statistics Cards -->
                        <div class="row g-4 mb-6">
                            <div class="col-lg-3 col-md-6">
                                <div class="card bg-primary text-white h-100">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <div class="fs-2 fw-bold" id="totalUsers">{{ $stats['total_users'] ?? 0 }}</div>
                                            <div class="fs-6">Total User</div>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="ki-outline ki-people fs-3x text-white-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>


                            <div class="col-lg-4 col-md-6">
                                <div class="card bg-info text-white h-100">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <div class="fs-2 fw-bold" id="usersWithReferral">
                                                {{ $stats['users_with_referral_codes'] ?? 0 }}</div>
                                            <div class="fs-6">Dengan Kode Referral</div>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="ki-outline ki-gift fs-3x text-white-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4 col-md-6">
                                <div class="card bg-warning text-white h-100">
                                    <div class="card-body d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <div class="fs-2 fw-bold" id="activeReferralCodes">
                                                {{ $stats['active_referral_codes'] ?? 0 }}</div>
                                            <div class="fs-6">Kode Referral Aktif</div>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="ki-outline ki-tag fs-3x text-white-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Filters -->
                        <div class="row mb-3">
                            <div class="col-md-2">
                                <select class="form-control" id="roleFilter">
                                    <option value="">Semua Role</option>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="text" class="form-control" id="searchInput"
                                    placeholder="Cari nama, phone, atau jenis kelamin...">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-primary btn-block" id="searchBtn">
                                    <i class="fas fa-search"></i> Cari
                                </button>
                            </div>
                        </div>

                        <!-- Users Table -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="usersTable">
                                <thead>
                                    <tr>
                                        <th width="5%">ID</th>
                                        <th width="15%">Nama</th>
                                        <th width="12%">Phone</th>
                                        <th width="12%">Jenis Kelamin</th>
                                        <th width="10%">Role</th>
                                        <th width="10%">Assigned Jenjang</th>
                                        <th width="13%">Kode Referral</th>
                                        <th width="15%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Data will be loaded via DataTable -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- User Modal -->
    <div class="modal fade" id="modal-user" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title" id="modal-user-title">
                        <i class="fas fa-user-plus me-2"></i>Tambah User Baru
                    </h3>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                </div>
                <form action="{{ url('/admin/user-management') }}" method="post" id="userForm">
                    @csrf
                    <input type="hidden" name="id" id="user-id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="full_name" name="full_name"
                                        placeholder="" required />
                                    <label for="full_name" class="text-capitalize">Nama Lengkap</label>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="phone" name="phone"
                                        placeholder="" required />
                                    <label for="phone" class="text-capitalize">Phone</label>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                                        <option value="" selected disabled>Pilih Jenis Kelamin</option>
                                        <option value="Laki-laki">Laki-laki</option>
                                        <option value="Perempuan">Perempuan</option>
                                    </select>
                                    <label for="jenis_kelamin" class="text-capitalize">Jenis Kelamin</label>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="role_id" name="role_id" required>
                                        <option value="" selected disabled>Pilih Role</option>
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                    <label for="role_id" class="text-capitalize">Role</label>
                                </div>
                            </div>
                        </div>
                        <div class="row" id="santri-fields-row" style="display: none;">
                            <div class="col-lg-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="jenjang_id" name="jenjang_id">
                                        <option value="">Pilih Jenjang</option>
                                        @foreach ($jenjangList as $jenjang)
                                            <option value="{{ $jenjang->id }}">
                                                {{ $jenjang->jenjang }}
                                                @if($jenjang->jenjangKategori)
                                                    ({{ $jenjang->jenjangKategori->kategori }})
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <label for="jenjang_id" class="text-capitalize">Jenjang</label>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="kategori_id" name="kategori_id">
                                        <option value="">Pilih Kategori Siswa</option>
                                        @foreach ($kategoriList as $kategori)
                                            <option value="{{ $kategori->id }}">{{ $kategori->kategori }}</option>
                                        @endforeach
                                    </select>
                                    <label for="kategori_id" class="text-capitalize">Kategori Siswa</label>
                                </div>
                            </div>
                        </div>
                        <div class="row" id="assigned-jenjang-row" style="display: none;">
                            <div class="col-lg-12">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="assigned_jenjang_id" name="assigned_jenjang_id">
                                        <option value="">Pilih Jenjang (Kosongkan untuk Super Admin)</option>
                                        @foreach ($jenjangList as $jenjang)
                                            <option value="{{ $jenjang->id }}">
                                                {{ $jenjang->jenjang }}
                                                @if($jenjang->jenjangKategori)
                                                    ({{ $jenjang->jenjangKategori->kategori }})
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <label for="assigned_jenjang_id" class="text-capitalize">
                                        <i class="fas fa-graduation-cap me-1"></i> Assigned Jenjang (Admin Jenjang)
                                    </label>
                                    <div class="form-text">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle"></i>
                                            Kosongkan untuk Super Admin (akses semua jenjang). Pilih jenjang untuk Admin Jenjang (akses terbatas).
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="form-floating mb-3">
                                    <input type="password" class="form-control" id="pin" name="pin"
                                        placeholder="" />
                                    <label for="pin" class="text-capitalize">PIN</label>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-check mt-4">
                                    <input type="checkbox" class="form-check-input" id="generate_referral_code"
                                        name="generate_referral_code">
                                    <label class="form-check-label" for="generate_referral_code">
                                        Generate Kode Referral
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    {{-- Modal: Set Biaya Formulir per User --}}
    <div class="modal fade" id="modal-form-cost" tabindex="-1" aria-labelledby="modalFormCostLabel">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title text-dark" id="modalFormCostLabel">
                        <i class="ki-outline ki-wallet me-2"></i>Pengaturan Biaya Pendaftaran
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="form_cost_user_id">

                    <div class="alert alert-light-info mb-4">
                        <i class="ki-outline ki-information-2 fs-5 me-1"></i>
                        <strong>Prioritas:</strong> Pengaturan user ini akan menggantikan biaya jenjang dan global.
                    </div>

                    {{-- Toggle Gratis --}}
                    <div class="mb-4">
                        <div class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" id="is_free_toggle" />
                            <label class="form-check-label fw-bold" for="is_free_toggle">
                                Gratis Biaya Pendaftaran (Bebas Biaya)
                            </label>
                        </div>
                        <div class="form-text text-muted mt-1">
                            Jika diaktifkan, user akan dibebaskan dari seluruh biaya formulir.
                        </div>
                    </div>

                    {{-- Custom Nominal --}}
                    <div id="custom_cost_section">
                        <label class="form-label fw-semibold">Biaya Khusus (Rp)</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" id="custom_form_cost_input"
                                min="0" placeholder="Kosong = ikut jenjang/setting global" />
                        </div>
                        <div class="form-text text-muted">
                            <i class="ki-outline ki-information-2 fs-7 me-1"></i>
                            Biarkan kosong untuk menggunakan biaya jenjang atau setting global.
                        </div>
                    </div>

                    <div class="alert alert-warning mt-4 mb-0" id="form_cost_disabled_notice" style="display:none;">
                        <i class="ki-outline ki-shield-tick me-1"></i>
                        User sudah memiliki pembayaran formulir lunas. Biaya tidak dapat diubah.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-warning text-dark" id="saveFormCostBtn">
                        <i class="ki-outline ki-check me-1"></i>Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>


@endsection

@push('scripts')
    <link href="assets/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
    <script src="assets/plugins/custom/datatables/datatables.bundle.js"></script>
    <script>
        $(document).ready(function() {
            // Setup CSRF token for AJAX requests
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // Initialize DataTable
            var table = $('#usersTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('admin.user-management.get-users') }}',
                    data: function(d) {
                        d.role = $('#roleFilter').val();
                        d.status = $('#statusFilter').val();
                        d.search = $('#searchInput').val();
                    }
                },
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'full_name', name: 'full_name' },
                    { data: 'phone', name: 'phone' },
                    { data: 'jenis_kelamin', name: 'jenis_kelamin' },
                    { data: 'role_name', name: 'role_name' },
                    { data: 'assigned_jenjang_name', name: 'assigned_jenjang_name', orderable: false, searchable: false },
                    { data: 'referral_code', name: 'referral_code', orderable: false, searchable: false },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ],
                order: [[1, 'desc']]
            });

            // Reset form when modal is hidden
            $('#modal-user').on('hidden.bs.modal', function() {
                // Reset modal title
                $('#modal-user-title').html('<i class="fas fa-user-plus me-2"></i>Tambah User Baru');
                
                $('#user-id').val("");
                $('#full_name').val("");
                $('#phone').val("");
                $('#jenis_kelamin').val("").change();
                $('#role_id').val("").change();
                $('#assigned_jenjang_id').val("");
                $('#assigned-jenjang-row').hide();
                $('#jenjang_id').val("").change();
                $('#kategori_id').val("").change();
                $('#santri-fields-row').hide();
                $('#pin').val("");
                $('#generate_referral_code').prop('checked', false);
            });

            // Show/hide fields based on role selection
            $('#role_id').on('change', function() {
                const selectedRole = $(this).find('option:selected').text();
                
                // Show/hide assigned jenjang field for Administrator
                if (selectedRole === 'Administrator') {
                    $('#assigned-jenjang-row').show();
                } else {
                    $('#assigned-jenjang-row').hide();
                    $('#assigned_jenjang_id').val("");
                }
                
                // Show/hide santri fields (jenjang and kategori) for Santri
                if (selectedRole === 'Santri') {
                    $('#santri-fields-row').show();
                } else {
                    $('#santri-fields-row').hide();
                    $('#jenjang_id').val("").change();
                    $('#kategori_id').val("").change();
                }
            });



            // Handle filter changes
            $('#roleFilter').on('change', function() {
                table.ajax.reload();
            });


            $('#searchBtn').on('click', function() {
                table.ajax.reload();
            });

            // Handle Enter key in search input
            $('#searchInput').on('keypress', function(e) {
                if (e.which === 13) { // Enter key
                    table.ajax.reload();
                }
            });

            // Show loading state during filter changes
            $('#roleFilter, #searchBtn, #searchInput').on('change click keypress', function() {
                // Show loading indicator
                $('#usersTable tbody').html('<tr><td colspan="8" class="text-center"><i class="fas fa-spinner fa-spin"></i> Memuat data...</td></tr>');
            });

            // Add loading state to DataTable
            table.on('processing.dt', function(e, settings, processing) {
                if (processing) {
                    $('#usersTable tbody').html('<tr><td colspan="8" class="text-center"><i class="fas fa-spinner fa-spin"></i> Memuat data...</td></tr>');
                }
            });

            // Add error handling for DataTable
            table.on('error.dt', function(e, settings, techNote, message) {
                console.error('DataTable error:', message);
                $('#usersTable tbody').html('<tr><td colspan="8" class="text-center text-danger"><i class="fas fa-exclamation-triangle"></i> Gagal memuat data</td></tr>');
            });





            // User form submission
            $('#userForm').submit(function(e) {
                e.preventDefault();

                const userId = $('#user-id').val();
                const formData = new FormData(this);

                // Handle checkbox value properly
                if (!$('#generate_referral_code').is(':checked')) {
                    formData.delete('generate_referral_code');
                } else {
                    formData.set('generate_referral_code', '1');
                }

                // Debug: Log form data
                console.log('Form data being sent:');
                for (let [key, value] of formData.entries()) {
                    console.log(key, value);
                }

                // Validate required fields before sending
                const fullName = $('#full_name').val();
                const phone = $('#phone').val();
                const jenisKelamin = $('#jenis_kelamin').val();
                const roleId = $('#role_id').val();
                const assignedJenjangId = $('#assigned_jenjang_id').val();
                const selectedRole = $('#role_id option:selected').text();
                const jenjangId = $('#jenjang_id').val();
                const kategoriId = $('#kategori_id').val();

                if (!fullName || !phone || !jenisKelamin || !roleId) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan!',
                        text: 'Mohon lengkapi semua field yang wajib diisi'
                    });
                    return;
                }

                // Validate santri fields if role is Santri
                if (selectedRole === 'Santri') {
                    if (!jenjangId || !kategoriId) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Peringatan!',
                            text: 'Untuk role Santri, mohon pilih Jenjang dan Kategori Siswa'
                        });
                        return;
                    }
                }

                // Add assigned_jenjang_id to formData only if filled
                if (assignedJenjangId && assignedJenjangId !== '') {
                    formData.set('assigned_jenjang_id', assignedJenjangId);
                } else {
                    formData.delete('assigned_jenjang_id');
                }

                let url, method;

                if (userId) {
                    // Update existing user - add method spoofing for PUT
                    formData.append('_method', 'PUT');
                    url = `{{ url('admin/user-management') }}/${userId}`;
                    method = 'POST'; // Use POST with method spoofing
                } else {
                    // Create new user
                    url = '{{ route('admin.user-management.store') }}';
                    method = 'POST';
                }

                $.ajax({
                    url: url,
                    method: method,
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            const modal = bootstrap.Modal.getInstance(document.getElementById(
                                'modal-user'));
                            modal.hide();
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
                            });
                            table.ajax.reload();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message
                            });
                        }
                    },
                    error: function(xhr) {
                        const response = xhr.responseJSON;
                        const action = userId ? 'mengupdate' : 'menambah';

                        // Debug: Log error details
                        console.error('Error response:', response);
                        console.error('Status:', xhr.status);
                        console.error('Response text:', xhr.responseText);

                        // Show detailed error message
                        let errorMessage = response.message || `Gagal ${action} user`;
                        if (response.errors) {
                            errorMessage += '\n\nDetail error:';
                            for (let field in response.errors) {
                                errorMessage +=
                                    `\n- ${field}: ${response.errors[field].join(', ')}`;
                            }
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: errorMessage
                        });
                    }
                });
            });



            // Export functionality
            $('#exportBtn').click(function() {
                const filters = {
                    role: $('#roleFilter').val(),
                    search: $('#searchInput').val(),
                    format: 'excel'
                };

                $.ajax({
                    url: '{{ route('admin.user-management.export') }}',
                    method: 'GET',
                    data: filters,
                    success: function(response) {
                        if (response.success) {
                            // Create download link
                            const link = document.createElement('a');
                            link.href = response.data.file_path;
                            link.download = 'users_export.xlsx';
                            link.click();
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: 'Export berhasil',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Gagal export data'
                        });
                    }
                });
            });


        });

        // Global functions
        function editUser(userId) {
            // Load user data and show modal
            $.ajax({
                url: `{{ route('admin.user-management.show', '') }}/${userId}`,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        const user = response.data;
                        
                        // Update modal title
                        $('#modal-user-title').html('<i class="fas fa-user-edit me-2"></i>Edit User');
                        
                        $('#user-id').val(user.id);
                        $('#full_name').val(user.full_name);
                        $('#phone').val(user.phone);
                        $('#jenis_kelamin').val(user.jenis_kelamin || '').change();
                        $('#role_id').val(user.role_id).change();
                        
                        // Show assigned jenjang field if role is Administrator
                        if (user.role && user.role.name === 'Administrator') {
                            $('#assigned-jenjang-row').show();
                            $('#assigned_jenjang_id').val(user.assigned_jenjang_id || '');
                        } else {
                            $('#assigned-jenjang-row').hide();
                            $('#assigned_jenjang_id').val('');
                        }
                        
                        // Show santri fields if role is Santri
                        if (user.role && user.role.name === 'Santri') {
                            $('#santri-fields-row').show();
                            $('#jenjang_id').val(user.jenjang_id || '').change();
                            $('#kategori_id').val(user.kategori_id || '').change();
                        } else {
                            $('#santri-fields-row').hide();
                            $('#jenjang_id').val('').change();
                            $('#kategori_id').val('').change();
                        }
                        
                        $('#pin').val('');
                        $('#generate_referral_code').prop('checked', false);
                        const modal = new bootstrap.Modal(document.getElementById('modal-user'));
                        modal.show();
                    }
                }
            });
        }



        function generateReferralCode(userId) {
            // Show confirmation dialog
            Swal.fire({
                title: "Generate Referral Code?",
                text: "Apakah Anda yakin ingin membuat kode referral untuk user ini?",
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#28a745",
                confirmButtonText: "Ya, generate sekarang!",
                cancelButtonText: "Tidak, batalkan!",
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    Swal.fire({
                        title: 'Processing...',
                        text: 'Sedang membuat kode referral...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    

                    // Make AJAX request to generate referral code
                    $.ajax({
                        url: `{{ route('admin.user-management.generate-referral', ['id' => 'REPLACE_ID']) }}`.replace('REPLACE_ID', userId),
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.success) {
                                // Close loading dialog first
                                Swal.close();

                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: `Kode referral berhasil dibuat: ${response.data.code}`,
                                    timer: 2000,
                                    showConfirmButton: false
                                });

                                // Auto refresh data after a short delay
                                setTimeout(function() {
                                    table.ajax.reload();
                                }, 500);
                            } else {
                                Swal.close();
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: response.message
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.close();
                            const response = xhr.responseJSON;
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response?.message || 'Gagal membuat kode referral'
                            });
                        }
                    });
                }
            });
        }

        function deleteReferralCode(userId) {
            // Show confirmation dialog
            Swal.fire({
                title: "Hapus Referral Code?",
                text: "Apakah Anda yakin ingin menghapus kode referral untuk user ini?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#f39c12",
                confirmButtonText: "Ya, hapus sekarang!",
                cancelButtonText: "Tidak, batalkan!",
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    Swal.fire({
                        title: 'Processing...',
                        text: 'Sedang menghapus kode referral...',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Make AJAX request to delete referral code
                    $.ajax({                        
                        url: `{{ route('admin.user-management.delete-referral', ['id' => 'REPLACE_ID']) }}`.replace('REPLACE_ID', userId),
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.success) {
                                // Close loading dialog first
                                Swal.close();

                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: response.message,
                                    timer: 2000,
                                    showConfirmButton: false
                                });

                                // Auto refresh data after a short delay
                                setTimeout(function() {
                                    table.ajax.reload();
                                }, 500);
                            } else {
                                Swal.close();
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal!',
                                    text: response.message
                                });
                            }
                        },
                        error: function(xhr) {
                            Swal.close();
                            const response = xhr.responseJSON;
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response?.message || 'Gagal menghapus kode referral'
                            });
                        }
                    });
                }
            });
        }

        function deleteUser(userId) {
            // Get user data to show more specific confirmation
            $.ajax({
                url: `{{ route('admin.user-management.show', '') }}/${userId}`,
                method: 'GET',
                success: function(response) {
                    if (response.success) {
                        const user = response.data;
                        const roleName = user.role ? user.role.name : 'User';
                        const userName = user.full_name || 'User';

                        // Show SweetAlert2 confirmation
                        Swal.fire({
                            title: "Anda Yakin?",
                            text: `Apakah Anda yakin ingin menghapus ${roleName} "${userName}"?`,
                            icon: "warning",
                            showCancelButton: true,
                            confirmButtonColor: "#DD6B55",
                            confirmButtonText: "Ya, hapus sekarang!",
                            cancelButtonText: "Tidak, batalkan hapus!",
                        }).then((result) => {
                            if (result.isConfirmed) {
                                // Proceed with deletion
                                $.ajax({
                                    url: `{{ route('admin.user-management.show', '') }}/${userId}`,
                                    method: 'DELETE',
                                    data: {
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
                                            });
                                            table.ajax.reload();
                                        } else {
                                            Swal.fire({
                                                icon: 'error',
                                                title: 'Gagal!',
                                                text: response.message
                                            });
                                        }
                                    },
                                    error: function(xhr) {
                                        const response = xhr.responseJSON;
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Gagal!',
                                            text: response?.message ||
                                                'Gagal menghapus user'
                                        });
                                    }
                                });
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Gagal mengambil data user'
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: 'Gagal mengambil data user'
                    });
                }
            });
        }

        /**
         * Open the "Biaya Pendaftaran" modal for a specific user.
         * userData should contain: { id, is_free_registration, custom_form_cost }
         */
        function setFormCost(userId) {
            // Load fresh user data
            $.ajax({
                url: `{{ route('admin.user-management.show', '') }}/${userId}`,
                method: 'GET',
                success: function(response) {
                    if (!response.success) return;
                    const user = response.data;

                    $('#form_cost_user_id').val(userId);
                    $('#is_free_toggle').prop('checked', !!user.is_free_registration);
                    $('#custom_form_cost_input').val(user.custom_form_cost !== null ? user.custom_form_cost : '');

                    // Toggle custom section visibility
                    if (user.is_free_registration) {
                        $('#custom_cost_section').hide();
                    } else {
                        $('#custom_cost_section').show();
                    }

                    // If user already paid non-free, disable widgets
                    const hasLunas = user.has_paid_non_free ?? false; // resolved server-side if available
                    if (hasLunas) {
                        $('#is_free_toggle, #custom_form_cost_input, #saveFormCostBtn').prop('disabled', true);
                        $('#form_cost_disabled_notice').show();
                    } else {
                        $('#is_free_toggle, #custom_form_cost_input, #saveFormCostBtn').prop('disabled', false);
                        $('#form_cost_disabled_notice').hide();
                    }

                    const modal = new bootstrap.Modal(document.getElementById('modal-form-cost'));
                    modal.show();
                }
            });
        }

        // Toggle custom cost section when free flag changes
        $(document).on('change', '#is_free_toggle', function() {
            if ($(this).is(':checked')) {
                $('#custom_cost_section').slideUp(200);
            } else {
                $('#custom_cost_section').slideDown(200);
            }
        });

        // Save form cost
        $(document).on('click', '#saveFormCostBtn', function() {
            const userId = $('#form_cost_user_id').val();
            const isFree = $('#is_free_toggle').is(':checked') ? 1 : 0;
            const customCost = $('#custom_form_cost_input').val();

            $.ajax({
                url: `{{ route('admin.user-management.set-form-cost', ['id' => 'REPLACE_ID']) }}`.replace('REPLACE_ID', userId),
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    is_free: isFree,
                    custom_form_cost: customCost !== '' ? customCost : null,
                },
                success: function(response) {
                    if (response.status === 'success') {
                        bootstrap.Modal.getInstance(document.getElementById('modal-form-cost')).hide();
                        const fmtCost = response.effective_cost > 0
                            ? 'Rp ' + Number(response.effective_cost).toLocaleString('id-ID')
                            : 'Bebas Biaya';
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: `${response.message} (Biaya berlaku: ${fmtCost})`,
                            timer: 3000,
                            showConfirmButton: false
                        });
                        table.ajax.reload();
                    } else {
                        Swal.fire({ icon: 'error', title: 'Gagal!', text: response.message });
                    }
                },
                error: function(xhr) {
                    const res = xhr.responseJSON;
                    Swal.fire({ icon: 'error', title: 'Gagal!', text: res?.message || 'Terjadi kesalahan' });
                }
            });
        });

    </script>
@endpush

