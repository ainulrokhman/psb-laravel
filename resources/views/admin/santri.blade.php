@php
    // Cek apakah user adalah admin jenjang
    $sessionUser = Session::get('user');
    $isAdminJenjang =
        $sessionUser && isset($sessionUser->assigned_jenjang_id) && $sessionUser->assigned_jenjang_id !== null;
    $adminJenjangId = $isAdminJenjang ? $sessionUser->assigned_jenjang_id : null;
@endphp

@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Data Santri</h3>
                    </div>

                    <!-- Payment Summary Cards -->
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-xl-3 col-md-6 mb-4">
                                <div class="card stat-card border-left-primary shadow h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                    Total Santri
                                                </div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                    {{ $payment_summary['total_santri'] ?? 0 }}
                                                </div>
                                                <div class="text-xs text-muted">Terdaftar</div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-users fa-2x text-gray-300"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-3 col-md-6 mb-4">
                                <div class="card stat-card border-left-success shadow h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                    Sudah Bayar (Lunas)
                                                </div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                    {{ $payment_summary['sudah_bayar'] ?? 0 }}
                                                </div>
                                                <div class="text-xs text-muted">Paid + Settlement</div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-3 col-md-6 mb-4">
                                <div class="card stat-card border-left-warning shadow h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                    Belum Bayar
                                                </div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                    {{ $payment_summary['belum_bayar'] ?? 0 }}
                                                </div>
                                                <div class="text-xs text-muted">Menunggu Pembayaran</div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-clock fa-2x text-gray-300"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-3 col-md-6 mb-4">
                                <div class="card stat-card border-left-info shadow h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                    Uang Terkumpul
                                                </div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                    Rp
                                                    {{ number_format($payment_summary['total_uang_terkumpul'] ?? 0, 0, ',', '.') }}
                                                </div>
                                                <div class="text-xs text-muted">Lunas (Paid + Settlement)</div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Percentage -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card border-left-info shadow">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                    Persentase Pembayaran Lunas
                                                </div>
                                                <div class="row no-gutters align-items-center">
                                                    <div class="col-auto">
                                                        <div class="h5 mb-0 mr-3 font-weight-bold text-gray-800">
                                                            {{ $payment_summary['persentase_bayar'] ?? 0 }}%
                                                        </div>
                                                    </div>
                                                    <div class="col">
                                                        <div class="progress progress-sm mr-2">
                                                            <div class="progress-bar bg-info" role="progressbar"
                                                                style="width: {{ $payment_summary['persentase_bayar'] ?? 0 }}%"
                                                                aria-valuenow="{{ $payment_summary['persentase_bayar'] ?? 0 }}"
                                                                aria-valuemin="0" aria-valuemax="100"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-percentage fa-2x text-gray-300"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Filter Section -->
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="mb-0">Filter Data Santri</h5>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="resetFilters">
                                            <i class="fas fa-undo"></i> Reset Filter
                                        </button>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label for="paymentFilter" class="form-label">Status Pembayaran:</label>
                                        <select id="paymentFilter" class="form-select">
                                            <option value="">Semua Status Pembayaran</option>
                                            <option value="lunas">Lunas (Paid + Settlement)</option>
                                            <option value="belum_bayar">Belum Bayar</option>
                                        </select>
                                    </div>

                                    @if (!$isAdminJenjang)
                                        <div class="col-md-3">
                                            <label for="jenjangFilter" class="form-label">Jenjang:</label>
                                            <select id="jenjangFilter" class="form-select">
                                                <option value="">Semua Jenjang</option>
                                                @foreach ($jenjang_options as $jenjang)
                                                    <option value="{{ $jenjang->id }}">{{ $jenjang->jenjang }}
                                                        ({{ $jenjang->jenjangKategori ? $jenjang->jenjangKategori->kategori : 'N/A' }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif

                                    <div class="col-md-3">
                                        <label for="kategoriFilter" class="form-label">Kategori:</label>
                                        <select id="kategoriFilter" class="form-select">
                                            <option value="">Semua Kategori</option>
                                            @foreach ($kategori_options as $kategori)
                                                <option value="{{ $kategori->id }}">{{ $kategori->kategori }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label for="jenisKelaminFilter" class="form-label">Jenis Kelamin:</label>
                                        <select id="jenisKelaminFilter" class="form-select">
                                            <option value="">Semua Jenis Kelamin</option>
                                            @foreach ($jenis_kelamin_options as $jenis)
                                                <option value="{{ $jenis }}">{{ $jenis }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-md-3" id="ageGroupFilterContainer" style="display: none;">
                                        <label for="ageGroupFilter" class="form-label">Kelompok Usia:</label>
                                        <select id="ageGroupFilter" class="form-select">
                                            <option value="">Semua Kelompok Usia</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label for="progressStepFilter" class="form-label">Progress Step:</label>
                                        <select id="progressStepFilter" class="form-select">
                                            <option value="">Semua Progress</option>
                                            <option value="not_started">Belum Mulai</option>
                                            <option value="registration">Pendaftaran</option>
                                            <option value="payment">Pembayaran</option>
                                            <option value="biodata_anak">Biodata Anak</option>
                                            <option value="biodata_ortu">Biodata Orang Tua</option>
                                            <option value="form_keuangan">Form Keuangan</option>
                                            <option value="kesiapan">Form Kesiapan Orang Tua</option>
                                            <option value="survey">Survey</option>
                                            <option value="all_completed">Semua Selesai</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <table id="tbl_list" class="table table-stripped table-bordered">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nomor Pendaftaran</th>
                                    <th>NIK</th>
                                    <th>Nama</th>
                                    <th>Usia</th>
                                    <th>Asal Sekolah</th>
                                    <th>Jenjang</th>
                                    <th>Kategori</th>
                                    <th>Kelompok Usia</th>
                                    <th>Registrasi</th>
                                    <th>Lihat Akte</th>
                                    <th>Progress</th>
                                    <th>Jenis Kelamin</th>
                                    <th>No Handphone</th>
                                    <th>Email</th>
                                    <th>Tempat, Tanggal Lahir</th>
                                    <th>Tanggal Pendaftaran</th>
                                    <th class="no-export">Aksi</th>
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

    <div class="modal fade" tabindex="-1" id="show-user" data-bs-backdrop="true" data-bs-keyboard="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <h3 class="modal-title fw-bold">
                        <i class="fas fa-user-circle text-primary me-2"></i>Detail Data Santri
                    </h3>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal"
                        aria-label="Close" id="closeModalBtn">
                        <i class="ki-duotone ki-cross fs-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </button>
                </div>

                <div class="modal-body p-0">
                    <!-- Tabs Navigation -->
                    <ul class="nav nav-tabs nav-line-tabs nav-line-tabs-2x border-0 px-6 pt-6" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#tab_santri">
                                <i class="fas fa-user me-2"></i>Data Santri
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab_wali">
                                <i class="fas fa-users me-2"></i>Data Wali
                            </a>
                        </li>
                        <li class="nav-item" id="tab_profile_completion_nav" style="display: none;">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab_profile_completion">
                                <i class="fas fa-user-check me-2"></i>Lengkapi Profile
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tab_santri" role="tabpanel">
                            <!-- Loading State -->
                            <div class="text-center py-15" id="detailLoadingState">
                                <div class="spinner-border text-primary mb-4" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="text-muted fs-6">Memuat data santri...</p>
                            </div>

                            <!-- Field Dinamis Sesuai Config -->
                            <div id="dynamicFieldsDetailCard" style="display: none;">
                                <div class="px-6 py-6" id="dynamicFieldsDetailContainer">
                                    <!-- Field dinamis akan di-render di sini -->
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="tab_wali" role="tabpanel">
                            <div class="px-6 py-6">
                                <!-- Wali Tabs Navigation -->
                                <ul class="nav nav-pills nav-pills-custom mb-6" role="tablist">
                                    <li class="nav-item me-3 mb-2">
                                        <a class="nav-link active d-flex align-items-center" data-bs-toggle="tab"
                                            href="#ayah">
                                            <i class="fas fa-male me-2"></i>
                                            <span>Ayah</span>
                                        </a>
                                    </li>
                                    <li class="nav-item me-3 mb-2">
                                        <a class="nav-link d-flex align-items-center" data-bs-toggle="tab"
                                            href="#ibu">
                                            <i class="fas fa-female me-2"></i>
                                            <span>Ibu</span>
                                        </a>
                                    </li>
                                    <li class="nav-item mb-2">
                                        <a class="nav-link d-flex align-items-center" data-bs-toggle="tab"
                                            href="#wali">
                                            <i class="fas fa-user-shield me-2"></i>
                                            <span>Wali</span>
                                        </a>
                                    </li>
                                </ul>

                                <div class="tab-content">
                                    <div class="tab-pane fade show active" id="ayah" role="tabpanel">
                                        <div class="text-center py-10">
                                            <div class="spinner-border text-primary mb-3" role="status">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                            <p class="text-muted">Memuat data ayah...</p>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="ibu" role="tabpanel">
                                        <div class="text-center py-10">
                                            <div class="spinner-border text-primary mb-3" role="status">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                            <p class="text-muted">Memuat data ibu...</p>
                                        </div>
                                    </div>
                                    <div class="tab-pane fade" id="wali" role="tabpanel">
                                        <div class="text-center py-10">
                                            <div class="spinner-border text-primary mb-3" role="status">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                            <p class="text-muted">Memuat data wali...</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="tab_profile_completion" role="tabpanel">
                            <!-- Loading State -->
                            <div class="text-center py-15" id="profileCompletionLoadingState">
                                <div class="spinner-border text-primary mb-4" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="text-muted fs-6">Memuat data profile completion...</p>
                            </div>

                            <!-- Profile Completion Content -->
                            <div id="profileCompletionDetailCard" style="display: none;">
                                <div class="px-6 py-6" id="profileCompletionDetailContainer">
                                    <!-- Profile completion fields akan di-render di sini -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Tutup
                    </button>
                    <button type="button" class="btn btn-warning" id="btnEditFromDetail">
                        <i class="fas fa-edit me-2"></i>Edit Data
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" tabindex="-1" id="edit-user" data-bs-backdrop="true" data-bs-keyboard="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">
                        <i class="fas fa-edit text-warning me-2"></i>Edit Data Santri
                    </h3>
                    <button type="button" class="btn btn-icon btn-sm btn-active-light-primary ms-2"
                        data-bs-dismiss="modal" aria-label="Close" id="closeEditModalBtn">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </button>
                </div>
                <form id="editSantriForm">
                    <div class="modal-body">
                        <input type="hidden" id="edit_santri_id" name="id">

                        <!-- Informasi Sistem (tetap hardcoded karena penting untuk sistem) -->
                        <div class="card mb-5">
                            <div class="card-header border-0 pt-6">
                                <h3 class="card-title align-items-start flex-column">
                                    <span class="card-label fw-bold fs-3 mb-1">
                                        <i class="fas fa-cog text-primary me-2"></i>Pengaturan Sistem
                                    </span>
                                </h3>
                            </div>
                            <div class="card-body pt-0">
                                <div class="row g-5">
                                    <div class="col-md-6">
                                        <div class="mb-5">
                                            <label class="form-label fw-bold text-gray-600 mb-2">
                                                <i class="fas fa-graduation-cap text-primary me-2"></i>Daftar Ke Tingkat
                                            </label>
                                            <select class="form-select" id="edit_jenjang_id" name="jenjang_id">
                                                <option value="">Pilih Jenjang</option>
                                                @foreach ($jenjang_options as $jenjang)
                                                    <option value="{{ $jenjang->id }}">{{ $jenjang->jenjang }}
                                                        ({{ $jenjang->jenjangKategori ? $jenjang->jenjangKategori->kategori : 'N/A' }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-5">
                                            <label class="form-label fw-bold text-gray-600 mb-2">
                                                <i class="fas fa-tag text-primary me-2"></i>Kategori
                                            </label>
                                            <select class="form-select" id="edit_kategori_id" name="kategori_id">
                                                <option value="">Pilih Kategori</option>
                                                @foreach ($kategori_options as $kategori)
                                                    <option value="{{ $kategori->id }}">{{ $kategori->kategori }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Dynamic Fields dari Biodata Config -->
                        @if (isset($configService))
                            <div class="card mb-5" id="dynamicFieldsCard">
                                <div class="card-header border-0 pt-6">
                                    <h3 class="card-title align-items-start flex-column">
                                        <span class="card-label fw-bold fs-3 mb-1">
                                            <i class="fas fa-list text-info me-2"></i>Data Santri
                                        </span>
                                    </h3>
                                </div>
                                <div class="card-body pt-0" id="dynamicFieldsContainer">
                                    <!-- Dynamic fields akan di-render via JavaScript -->
                                    <div class="text-center py-10">
                                        <i class="fas fa-spinner fa-spin fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">Memuat form...</p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus Data Santri</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Peringatan!</strong> Tindakan ini tidak dapat dibatalkan.
                    </div>
                    <p id="deleteConfirmMessage">Apakah Anda yakin ingin menghapus data santri ini?</p>
                    <div class="alert alert-danger">
                        <strong>PERINGATAN PENTING:</strong>
                        <ul>
                            <li><strong>Data santri akan dihapus secara permanen</strong></li>
                            <li><strong>Semua data terkait akan ikut terhapus:</strong>
                                <ul>
                                    <li>Data wali (ayah, ibu, wali)</li>
                                    <li>Form answers (jawaban form)</li>
                                    <li>Referral codes (kode referral)</li>
                                    <li>Referral relationships (hubungan referral)</li>
                                    <li>Referral rewards (hadiah referral)</li>
                                    <li>Referral activities (aktivitas referral)</li>
                                </ul>
                            </li>
                            <li><strong>Tindakan ini tidak dapat dibatalkan</strong></li>
                            <li><strong>Semua data akan hilang selamanya</strong></li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                        <i class="fas fa-trash"></i> Hapus Data Santri
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Column Selector -->
    <div class="modal fade" id="columnSelectorModal" tabindex="-1" aria-labelledby="columnSelectorModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="columnSelectorModalLabel">
                        <i class="fas fa-file-csv me-2"></i>Export CSV - Pilih Kolom
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">
                                <i class="fas fa-check-circle me-1"></i>Kolom yang Dipilih
                            </h6>
                            <div id="selectedColumns" class="border rounded p-3"
                                style="min-height: 200px; background-color: #f8f9fa;">
                                <p class="text-muted text-center">Pilih kolom dari daftar di sebelah kanan</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-secondary mb-3">
                                <i class="fas fa-list me-1"></i>Semua Kolom Tersedia
                            </h6>
                            <div id="availableColumns" class="border rounded p-3"
                                style="min-height: 200px; background-color: #f8f9fa;">
                                <!-- Will be populated by JavaScript -->
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllColumns">
                                <i class="fas fa-check-double"></i> Pilih Semua
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="clearAllColumns">
                                <i class="fas fa-times"></i> Hapus Semua
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-info" id="resetToDefault">
                                <i class="fas fa-undo"></i> Reset ke Default
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="button" class="btn btn-success" id="exportSelectedColumns">
                        <i class="fas fa-download"></i> Download CSV
                    </button>
                </div>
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
    <style>
        .progress-steps {
            max-width: 200px;
            font-size: 11px;
        }

        .progress-steps .d-flex {
            line-height: 1.2;
        }

        .progress-steps .fas {
            width: 12px;
            text-align: center;
        }

        .progress-steps .text-success {
            color: #28a745 !important;
        }

        .progress-steps .text-muted {
            color: #6c757d !important;
        }

        .cursor-pointer {
            cursor: pointer;
        }

        .column-item:hover {
            background-color: #e9ecef !important;
            transform: translateY(-1px);
            transition: all 0.2s ease;
        }

        .column-item {
            transition: all 0.2s ease;
        }

        .dt-buttons {
            margin-bottom: 15px;
        }

        .dt-buttons .btn {
            margin-right: 5px;
        }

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

        /* Table action column */
        .table td .d-flex {
            justify-content: center;
        }

        /* Detail Modal Styling */
        #show-user .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom: none;
        }

        #show-user .modal-header .modal-title {
            color: white;
        }

        #show-user .modal-header .btn-icon {
            color: white;
        }

        #show-user .nav-tabs {
            border-bottom: 2px solid #e4e6ef;
        }

        #show-user .nav-tabs .nav-link {
            border: none;
            border-bottom: 3px solid transparent;
            color: #7e8299;
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
        }

        #show-user .nav-tabs .nav-link:hover {
            color: #009ef7;
            border-bottom-color: #e4e6ef;
        }

        #show-user .nav-tabs .nav-link.active {
            color: #009ef7;
            border-bottom-color: #009ef7;
            background: transparent;
        }

        #show-user .nav-pills .nav-link {
            border: 1px solid #e4e6ef;
            color: #7e8299;
            padding: 0.75rem 1.5rem;
            transition: all 0.3s ease;
        }

        #show-user .nav-pills .nav-link:hover {
            background-color: #f1f1f2;
            color: #009ef7;
        }

        #show-user .nav-pills .nav-link.active {
            background-color: #009ef7;
            color: white;
            border-color: #009ef7;
        }

        /* Field Detail Styling */
        #dynamicFieldsDetailContainer .mb-8 {
            margin-bottom: 2.5rem;
        }

        #dynamicFieldsDetailContainer .border-bottom {
            border-bottom: 2px solid #e4e6ef !important;
        }

        #dynamicFieldsDetailContainer label {
            letter-spacing: 0.5px;
            font-size: 0.75rem;
        }

        #dynamicFieldsDetailContainer .text-gray-800 {
            word-break: break-word;
            line-height: 1.6;
        }

        /* Empty State */
        .py-15 {
            padding-top: 4rem;
            padding-bottom: 4rem;
        }
    </style>
    <script type="text/javascript">
        // Helper function untuk generate URL file biodata
        function getBiodataFileUrl(filePath) {
            if (!filePath) return '#';
            // Remove 'storage/' prefix if exists
            const cleanPath = filePath.replace(/^storage\//, '');
            // Encode path untuk URL
            const encodedPath = encodeURIComponent(cleanPath);
            // Generate URL dengan query parameter
            return '{{ route('biodata.file.serve') }}?path=' + encodedPath;
        }

        $(document).ready(function() {

            var table = $('#tbl_list').DataTable({
                processing: true,
                serverSide: true,
                searchDelay: 2000,
                dom: 'Bfrtip',
                order: [
                    [1, 'desc']
                ], // Sort by nomor_pendaftaran descending
                ajax: {
                    url: '{{ route('admin.santri.index') }}',
                    data: function(d) {
                        d.payment_status = $('#paymentFilter').val();
                        @if ($isAdminJenjang)
                            d.jenjang_id = {{ $adminJenjangId }};
                        @else
                            d.jenjang_id = $('#jenjangFilter').length ? $('#jenjangFilter').val() : '';
                        @endif
                        d.kategori_id = $('#kategoriFilter').val();
                        d.jenis_kelamin = $('#jenisKelaminFilter').val();
                        d.age_group = $('#ageGroupFilter').val();
                        d.progress_step = $('#progressStepFilter').val();
                    }
                },
                buttons: [{
                        extend: 'colvis',
                        text: '<i class="fas fa-columns"></i> Kolom',
                        className: 'btn btn-info btn-sm',
                        columns: ':not(.no-export)'
                    },
                    {
                        extend: 'csv',
                        text: '<i class="fas fa-file-csv"></i> Export CSV',
                        className: 'btn btn-success btn-sm',
                        action: function(e, dt, button, config) {
                            showColumnSelectorModal(dt, 'csv');
                        }
                    },
                    {
                        text: '<i class="fas fa-file-excel"></i> Export Excel',
                        className: 'btn btn-primary btn-sm',
                        action: function(e, dt, button, config) {
                            showColumnSelectorModal(dt, 'excel');
                        }
                    }
                ],
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'nomor_pendaftaran',
                        name: 'nomor_pendaftaran',
                        orderable: true,
                        searchable: false
                    }, {
                        data: 'nik',
                        visible: false
                    },
                    {
                        data: 'full_name',
                    },
                    {
                        data: 'usia'
                    },
                    {
                        data: 'asal_sekolah',
                    },
                    {
                        data: 'jenjang',
                        name: 'jenjang.jenjang',
                        render: function(data, type, row) {
                            return data ? data.jenjang : 'N/A';
                        }
                    },
                    {
                        data: 'kategori',
                        name: 'kategori.kategori',
                        render: function(data, type, row) {
                            return data ? data.kategori : 'N/A';
                        }
                    },
                    {
                        data: 'age_group',
                        name: 'age_group',
                        orderable: false,
                        searchable: false,
                        title: 'Kelompok Usia',
                        visible: false
                    },
                    {
                        data: 'payment_status',
                        name: 'payment_status',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'view_akte',
                        name: 'view_akte',
                        orderable: false,
                        searchable: false,
                        visible: false
                    },
                    {
                        data: 'progress_combined',
                        name: 'progress_combined',
                        orderable: false,
                        searchable: false,
                        visible: false
                    },
                    {
                        data: 'jenis_kelamin',
                        visible: false
                    },
                    {
                        data: 'phone',
                        visible: false
                    },
                    {
                        data: 'email',
                        visible: false
                    },
                    {
                        data: 'ttl',
                        visible: false
                    },
                    {
                        data: 'created_at',
                        name: 'created_at',
                        visible: false,
                        render: function(data, type, row) {
                            if (data) {
                                return new Date(data).toLocaleDateString('id-ID', {
                                    year: 'numeric',
                                    month: 'long',
                                    day: 'numeric',
                                    hour: '2-digit',
                                    minute: '2-digit'
                                });
                            }
                            return '-';
                        }
                    },
                    {
                        data: 'action'
                    },

                ]
            });

            // Handle jenjang filter change - load age groups
            @if (!$isAdminJenjang)
                $('#jenjangFilter').on('change', function() {
                    const jenjangId = $(this).val();
                    loadAgeGroupsForJenjang(jenjangId);
                    table.ajax.reload();
                });
            @endif

            // Handle other filter changes
            $('#paymentFilter, #kategoriFilter, #jenisKelaminFilter, #ageGroupFilter, #progressStepFilter')
                .on(
                    'change',
                    function() {
                        table.ajax.reload();
                    });

            /**
             * Load age groups for selected jenjang
             */
            function loadAgeGroupsForJenjang(jenjangId) {
                const $ageGroupContainer = $('#ageGroupFilterContainer');
                const $ageGroupSelect = $('#ageGroupFilter');

                // Hide container by default
                $ageGroupContainer.hide();
                $ageGroupSelect.html('<option value="">Semua Kelompok Usia</option>');

                if (!jenjangId) {
                    return;
                }

                // Load age groups from server
                $.ajax({
                    url: '{{ route('admin.santri.age-groups') }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        jenjang_id: jenjangId
                    },
                    success: function(response) {
                        if (response.success && response.age_grouping_active && response.age_groups &&
                            response.age_groups.length > 0) {
                            // Show filter container
                            $ageGroupContainer.show();

                            // Populate age groups
                            $ageGroupSelect.html('<option value="">Semua Kelompok Usia</option>');
                            response.age_groups.forEach(function(groupName) {
                                $ageGroupSelect.append('<option value="' + groupName + '">' +
                                    groupName + '</option>');
                            });
                        } else {
                            // Hide filter container if age grouping is not active or no groups
                            $ageGroupContainer.hide();
                            $ageGroupSelect.html('<option value="">Semua Kelompok Usia</option>');
                        }
                    },
                    error: function() {
                        // Hide on error
                        $ageGroupContainer.hide();
                        $ageGroupSelect.html('<option value="">Semua Kelompok Usia</option>');
                    }
                });
            }

            // Load age groups on page load if jenjang is already selected
            @if (!$isAdminJenjang)
                $(document).ready(function() {
                    const initialJenjangId = $('#jenjangFilter').val();
                    if (initialJenjangId) {
                        loadAgeGroupsForJenjang(initialJenjangId);
                    }
                });
            @else
                // For admin jenjang, load age groups for their assigned jenjang
                $(document).ready(function() {
                    const adminJenjangId = {{ $adminJenjangId }};
                    if (adminJenjangId) {
                        loadAgeGroupsForJenjang(adminJenjangId);
                    }
                });
            @endif

            // Handle reset filters button
            $('#resetFilters').on('click', function() {
                $('#paymentFilter').val('');
                @if (!$isAdminJenjang)
                    $('#jenjangFilter').val('');
                @endif
                $('#kategoriFilter').val('');
                $('#jenisKelaminFilter').val('');
                $('#ageGroupFilter').val('');
                $('#progressStepFilter').val('');
                // Hide age group filter container when resetting
                $('#ageGroupFilterContainer').hide();
                table.ajax.reload();
            });


            // Column selector functionality
            let selectedColumns = [];
            let availableColumns = [{
                    key: 'nik',
                    title: 'NIK',
                    default: true
                },
                {
                    key: 'full_name',
                    title: 'Nama Lengkap',
                    default: true
                },
                {
                    key: 'jenis_kelamin',
                    title: 'Jenis Kelamin',
                    default: true
                },
                {
                    key: 'tempat_lahir',
                    title: 'Tempat Lahir',
                    default: false
                },
                {
                    key: 'tanggal_lahir',
                    title: 'Tanggal Lahir',
                    default: false
                },
                {
                    key: 'nisn',
                    title: 'NISN',
                    default: false
                },
                {
                    key: 'asal_sekolah',
                    title: 'Asal Sekolah',
                    default: true
                },
                {
                    key: 'kab_kota',
                    title: 'Asal Daerah',
                    default: false
                },
                {
                    key: 'tempat_tinggal',
                    title: 'Tempat Tinggal',
                    default: false
                },
                {
                    key: 'kewarganegaraan',
                    title: 'Kewarganegaraan',
                    default: false
                },
                {
                    key: 'saudara_kandung',
                    title: 'Saudara Kandung',
                    default: false
                },
                {
                    key: 'saudara_tiri',
                    title: 'Saudara Tiri',
                    default: false
                },
                {
                    key: 'anak_ke',
                    title: 'Anak Ke',
                    default: false
                },
                {
                    key: 'berat_badan',
                    title: 'Berat Badan',
                    default: false
                },
                {
                    key: 'tinggi_badan',
                    title: 'Tinggi Badan',
                    default: false
                },
                {
                    key: 'golongan_darah',
                    title: 'Golongan Darah',
                    default: false
                },
                {
                    key: 'riwayat_penyakit',
                    title: 'Riwayat Penyakit',
                    default: false
                },
                {
                    key: 'phone',
                    title: 'No Handphone',
                    default: true
                },
                {
                    key: 'email',
                    title: 'Email',
                    default: false
                },
                {
                    key: 'jenjang',
                    title: 'Daftar Ke Tingkat',
                    default: true
                },
                {
                    key: 'kategori',
                    title: 'Kategori',
                    default: true
                },
                {
                    key: 'age_group',
                    title: 'Kelompok Usia',
                    default: true
                },
                {
                    key: 'payment_status',
                    title: 'Status Pembayaran',
                    default: true
                },
                {
                    key: 'created_at',
                    title: 'Tanggal Daftar',
                    default: true
                },
                {
                    key: 'ayah_nama',
                    title: 'Nama Ayah',
                    default: false
                },
                {
                    key: 'ayah_pekerjaan',
                    title: 'Pekerjaan Ayah',
                    default: false
                },
                {
                    key: 'ayah_no_hp',
                    title: 'No HP Ayah',
                    default: false
                },
                {
                    key: 'ibu_nama',
                    title: 'Nama Ibu',
                    default: false
                },
                {
                    key: 'ibu_pekerjaan',
                    title: 'Pekerjaan Ibu',
                    default: false
                },
                {
                    key: 'ibu_no_hp',
                    title: 'No HP Ibu',
                    default: false
                },
                {
                    key: 'wali_nama',
                    title: 'Nama Wali',
                    default: false
                },
                {
                    key: 'wali_pekerjaan',
                    title: 'Pekerjaan Wali',
                    default: false
                },
                {
                    key: 'wali_no_hp',
                    title: 'No HP Wali',
                    default: false
                },
                {
                    key: 'nomor_pendaftaran',
                    title: 'No Pendaftaran',
                    default: true
                }
            ];

            // Initialize default selected columns
            selectedColumns = availableColumns.filter(col => col.default);

            // Store current export format
            let currentExportFormat = 'csv';

            // Function to show column selector modal
            window.showColumnSelectorModal = function(dt, format = 'csv') {
                currentExportFormat = format;
                populateColumnSelector();

                // Update modal title and button based on format
                if (format === 'excel') {
                    $('#columnSelectorModalLabel').html(
                        '<i class="fas fa-file-excel me-2"></i>Export Excel - Pilih Kolom');
                    $('#exportSelectedColumns').html('<i class="fas fa-download"></i> Download Excel')
                        .removeClass('btn-success').addClass('btn-primary');
                } else {
                    $('#columnSelectorModalLabel').html(
                        '<i class="fas fa-file-csv me-2"></i>Export CSV - Pilih Kolom');
                    $('#exportSelectedColumns').html('<i class="fas fa-download"></i> Download CSV')
                        .removeClass('btn-primary').addClass('btn-success');
                }

                $('#columnSelectorModal').modal('show');
            };

            // Function to populate column selector
            function populateColumnSelector() {
                const availableDiv = $('#availableColumns');
                const selectedDiv = $('#selectedColumns');

                // Clear existing content
                availableDiv.empty();
                selectedDiv.empty();

                // Populate available columns
                availableColumns.forEach(col => {
                    if (!selectedColumns.find(selected => selected.key === col.key)) {
                        const colElement = $(`
                            <div class="column-item p-2 mb-2 border rounded cursor-pointer" data-key="${col.key}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>${col.title}</span>
                                    <i class="fas fa-plus text-success"></i>
                                </div>
                            </div>
                        `);
                        colElement.click(() => selectColumn(col.key));
                        availableDiv.append(colElement);
                    }
                });

                // Populate selected columns
                selectedColumns.forEach(col => {
                    const colElement = $(`
                        <div class="column-item p-2 mb-2 border rounded cursor-pointer bg-light" data-key="${col.key}">
                            <div class="d-flex justify-content-between align-items-center">
                                <span>${col.title}</span>
                                <i class="fas fa-times text-danger"></i>
                            </div>
                        </div>
                    `);
                    colElement.click(() => deselectColumn(col.key));
                    selectedDiv.append(colElement);
                });

                // Show empty state if no columns
                if (availableDiv.children().length === 0) {
                    availableDiv.html('<p class="text-muted text-center">Semua kolom sudah dipilih</p>');
                }
                if (selectedDiv.children().length === 0) {
                    selectedDiv.html(
                        '<p class="text-muted text-center">Pilih kolom dari daftar di sebelah kanan</p>');
                }
            }

            // Function to select column
            function selectColumn(key) {
                const col = availableColumns.find(c => c.key === key);
                if (col && !selectedColumns.find(c => c.key === key)) {
                    selectedColumns.push(col);
                    populateColumnSelector();
                }
            }

            // Function to deselect column
            function deselectColumn(key) {
                selectedColumns = selectedColumns.filter(c => c.key !== key);
                populateColumnSelector();
            }

            // Event handlers for column selector buttons
            $('#selectAllColumns').click(() => {
                selectedColumns = [...availableColumns];
                populateColumnSelector();
            });

            $('#clearAllColumns').click(() => {
                selectedColumns = [];
                populateColumnSelector();
            });

            $('#resetToDefault').click(() => {
                selectedColumns = availableColumns.filter(col => col.default);
                populateColumnSelector();
            });

            // Export selected columns
            $('#exportSelectedColumns').click(() => {
                if (selectedColumns.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: 'Pilih minimal satu kolom untuk di-export'
                    });
                    return;
                }

                // Close modal
                $('#columnSelectorModal').modal('hide');

                // Determine export format and route
                const exportFormat = currentExportFormat || 'csv';
                const exportRoute = exportFormat === 'excel' ?
                    '{{ route('admin.santri.export.excel') }}' :
                    '{{ route('admin.santri.export') }}';
                const formatText = exportFormat === 'excel' ? 'Excel' : 'CSV';

                // Show loading
                Swal.fire({
                    title: 'Memproses...',
                    text: `Sedang menyiapkan file ${formatText}`,
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Get current filter values
                const filters = {
                    payment_status: $('#paymentFilter').val(),
                    @if ($isAdminJenjang)
                        jenjang_id: {{ $adminJenjangId }},
                    @else
                        jenjang_id: $('#jenjangFilter').length ? $('#jenjangFilter').val() : '',
                    @endif
                    kategori_id: $('#kategoriFilter').val(),
                    jenis_kelamin: $('#jenisKelaminFilter').val(),
                    progress_step: $('#progressStepFilter').val(),
                    age_group: $('#ageGroupFilter').val(),
                    selected_columns: selectedColumns.map(col => col.key)
                };

                // Create form and submit
                const form = $('<form>', {
                    method: 'GET',
                    action: exportRoute
                });

                Object.keys(filters).forEach(key => {
                    if (filters[key] !== '' && filters[key] !== null) {
                        if (key === 'selected_columns') {
                            filters[key].forEach(col => {
                                form.append($('<input>', {
                                    type: 'hidden',
                                    name: 'selected_columns[]',
                                    value: col
                                }));
                            });
                        } else {
                            form.append($('<input>', {
                                type: 'hidden',
                                name: key,
                                value: filters[key]
                            }));
                        }
                    }
                });

                $('body').append(form);
                form.submit();
                form.remove();

                // Hide loading after delay
                setTimeout(() => {
                    Swal.close();
                }, 2000);
            });
        });
        let currentDeleteSantriId = null;

        // Handle modal close and reset
        $('#show-user').on('hidden.bs.modal', function() {
            // Remove backdrop if exists
            $('.modal-backdrop').remove();

            // Remove modal-open class from body
            $('body').removeClass('modal-open');
            $('body').css('overflow', '');
            $('body').css('padding-right', '');

            // Reset tabs to first tab
            $('#show-user .nav-link').removeClass('active');
            $('#show-user .tab-pane').removeClass('show active');
            $('#show-user .nav-link[href="#tab_santri"]').addClass('active');
            $('#show-user #tab_santri').addClass('show active');

            // Reset wali tabs
            $('#show-user .nav-pills .nav-link').removeClass('active');
            $('#show-user .nav-pills .nav-link[href="#ayah"]').addClass('active');
            $('#show-user #ayah, #show-user #ibu, #show-user #wali').removeClass('show active');
            $('#show-user #ayah').addClass('show active');

            // Reset current detail santri ID
            currentDetailSantriId = null;

            // Reset loading state
            $('#detailLoadingState').show();

            // Reset dynamic fields
            $('#dynamicFieldsDetailContainer').empty();
            $('#dynamicFieldsDetailCard').hide();

            // Reset wali content
            $('#ayah, #ibu, #wali').html(`
                <div class="text-center py-10">
                    <i class="fas fa-spinner fa-spin fa-3x text-muted mb-3"></i>
                    <p class="text-muted">Memuat data...</p>
                </div>
            `);
        });

        // Handle close button click (optional - Bootstrap already handles data-bs-dismiss)
        $(document).on('click', '#closeModalBtn', function(e) {
            e.preventDefault();
            const modalElement = document.getElementById('show-user');
            const modal = bootstrap.Modal.getInstance(modalElement);
            if (modal) {
                modal.hide();
            } else {
                // Fallback if modal instance doesn't exist
                $(modalElement).modal('hide');
            }
        });

        // Global cleanup for all modals when closed
        $(document).on('hidden.bs.modal', '.modal', function() {
            // Remove all backdrops
            $('.modal-backdrop').remove();

            // Remove modal-open class from body
            $('body').removeClass('modal-open');
            $('body').css({
                'overflow': '',
                'padding-right': ''
            });
        });

        // Additional cleanup on backdrop click
        $(document).on('click', '.modal-backdrop', function() {
            $(this).remove();
            $('body').removeClass('modal-open');
            $('body').css({
                'overflow': '',
                'padding-right': ''
            });
        });

        // Cleanup on ESC key press
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' && $('.modal.show').length > 0) {
                setTimeout(function() {
                    $('.modal-backdrop').remove();
                    $('body').removeClass('modal-open');
                    $('body').css({
                        'overflow': '',
                        'padding-right': ''
                    });
                }, 100);
            }
        });

        // Variable to store current detail santri ID
        let currentDetailSantriId = null;

        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id');
            currentDetailSantriId = id; // Store ID for edit button
            const modal = new bootstrap.Modal(document.getElementById('show-user'));

            // Reset tabs to first tab
            $('#show-user .nav-link').removeClass('active');
            $('#show-user .tab-pane').removeClass('show active');
            $('#show-user .nav-link[href="#tab_santri"]').addClass('active');
            $('#show-user #tab_santri').addClass('show active');

            // Show loading state for detail
            $('#detailLoadingState').show();
            $('#dynamicFieldsDetailCard').hide();
            $('#dynamicFieldsDetailContainer').empty();

            // Show loading state for wali tabs
            $('#ayah, #ibu, #wali').html(`
                <div class="text-center py-10">
                    <i class="fas fa-spinner fa-spin fa-3x text-muted mb-3"></i>
                    <p class="text-muted">Memuat data...</p>
                </div>
            `);

            $.ajax({
                url: '{{ route('admin.santri.get') }}',
                method: 'post',
                dataType: 'json',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "id": id
                },
                success: function(user) {
                    // Hide loading state
                    $('#detailLoadingState').hide();

                    // Check if user data exists
                    if (!user || !user.id) {
                        // Show empty state if no user data
                        $('#dynamicFieldsDetailCard').show();
                        $('#dynamicFieldsDetailContainer').html(`
                            <div class="col-12">
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Peringatan:</strong> Data santri tidak ditemukan.
                                </div>
                            </div>
                        `);

                        // Show empty state for wali
                        $('#ayah, #ibu, #wali').html(`
                            <div class="text-center py-15">
                                <i class="fas fa-inbox text-muted mb-4" style="font-size: 4rem; opacity: 0.3;"></i>
                                <p class="text-muted fs-6 mb-0">Data wali belum tersedia</p>
                            </div>
                        `);

                        // Show modal
                        modal.show();
                        return;
                    }

                    // Load dan render field dinamis (semua field yang visible dari config)
                    if (user.jenjang_id) {
                        loadDynamicFieldsDetail(user.jenjang_id, user);
                    } else {
                        // Jika jenjang_id belum ada, tampilkan pesan
                        $('#dynamicFieldsDetailCard').show();
                        $('#dynamicFieldsDetailContainer').html(`
                            <div class="col-12">
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Peringatan:</strong> Jenjang belum dipilih untuk santri ini.
                                </div>
                            </div>
                        `);
                    }

                    // Populate wali data dengan field dinamis
                    if (user.jenjang_id) {
                        loadDynamicWaliDetail(user.jenjang_id, user);
                    } else {
                        // Jika tidak ada jenjang_id, tampilkan wali data statis (backward compatibility)
                        const waliTypes = ['ayah', 'ibu', 'wali'];
                        waliTypes.forEach(waliType => {
                            const wali = user.wali ? user.wali.find(w => w.type === waliType) :
                                null;
                            if (wali) {
                                renderWaliDetailStatic(wali, waliType);
                            } else {
                                renderWaliEmptyState(waliType);
                            }
                        });
                    }

                    // Load profile completion data jika profile_active aktif
                    if (user.jenjang && user.jenjang.profile_active) {
                        $('#tab_profile_completion_nav').show();
                        loadProfileCompletionDetail(user.jenjang_id, user);
                    } else {
                        $('#tab_profile_completion_nav').hide();
                    }

                    // Show modal
                    modal.show();
                },
                error: function(xhr, status, error) {
                    // Hide loading state on error
                    $('#detailLoadingState').hide();

                    // Show empty state for wali
                    $('#ayah, #ibu, #wali').html(`
                        <div class="text-center py-15">
                            <i class="fas fa-inbox text-muted mb-4" style="font-size: 4rem; opacity: 0.3;"></i>
                            <p class="text-muted fs-6 mb-0">Data wali belum tersedia</p>
                        </div>
                    `);

                    // Show error message
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal memuat data santri'
                    });
                }
            });
        })

        // Handle edit button from detail modal
        $(document).on('click', '#btnEditFromDetail', function() {
            if (!currentDetailSantriId) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'ID santri tidak ditemukan'
                });
                return;
            }

            // Close detail modal
            const detailModal = bootstrap.Modal.getInstance(document.getElementById('show-user'));
            if (detailModal) {
                detailModal.hide();
            }

            // Trigger edit button click with stored ID
            // Simulate click on edit button
            $('.btn-edit[data-id="' + currentDetailSantriId + '"]').trigger('click');
        });

        // Handle edit button click
        $(document).on('click', '.btn-edit', function() {
            const id = $(this).data('id');

            // Show loading
            Swal.fire({
                title: 'Memuat data...',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: '{{ route('admin.santri.get') }}',
                method: 'post',
                dataType: 'json',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "id": id
                },
                success: function(user) {
                    Swal.close();

                    // Populate hidden field
                    $('#edit_santri_id').val(user.id);

                    // Populate pengaturan sistem
                    $('#edit_jenjang_id').val(user.jenjang_id || '');
                    $('#edit_kategori_id').val(user.kategori_id || '');

                    // Load dynamic fields jika ada configService
                    @if (isset($configService))
                        if (user.jenjang_id) {
                            loadDynamicFields(user.jenjang_id, user);
                        } else {
                            // Jika jenjang_id belum ada, tampilkan pesan tapi tetap tampilkan form
                            $('#dynamicFieldsContainer').html(`
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <strong>Peringatan:</strong> Jenjang belum dipilih. Silakan pilih jenjang terlebih dahulu untuk menampilkan form biodata.
                                </div>
                            `);
                            $('#dynamicFieldsCard').show();
                        }

                        // Handle change event untuk jenjang_id
                        $('#edit_jenjang_id').off('change').on('change', function() {
                            const selectedJenjangId = $(this).val();
                            if (selectedJenjangId) {
                                loadDynamicFields(selectedJenjangId, user);
                            } else {
                                $('#dynamicFieldsContainer').html(`
                                    <div class="alert alert-warning">
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>Peringatan:</strong> Silakan pilih jenjang terlebih dahulu untuk menampilkan form biodata.
                                    </div>
                                `);
                            }
                        });
                    @endif

                    // Show modal
                    const modal = new bootstrap.Modal(document.getElementById('edit-user'));
                    modal.show();
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Gagal memuat data santri'
                    });
                }
            });
        });

        // Handle edit form submit
        $('#editSantriForm').on('submit', function(e) {
            e.preventDefault();

            // Show loading
            Swal.fire({
                title: 'Menyimpan data...',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Check if form has file input
            const hasFileInput = $(this).find('input[type="file"]').length > 0;
            let formData;
            let contentType = 'application/x-www-form-urlencoded; charset=UTF-8';
            let processData = true;

            if (hasFileInput) {
                // Use FormData for file upload
                formData = new FormData(this);
                formData.append('_token', '{{ csrf_token() }}');
                contentType = false;
                processData = false;
            } else {
                // Use serialize for regular form
                formData = $(this).serialize() + '&_token={{ csrf_token() }}';
            }

            $.ajax({
                url: '{{ route('admin.santri.update') }}',
                method: 'post',
                dataType: 'json',
                data: formData,
                contentType: contentType,
                processData: processData,
                success: function(response) {
                    Swal.close();

                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            // Close modal
                            const modal = bootstrap.Modal.getInstance(document.getElementById(
                                'edit-user'));
                            modal.hide();

                            // Reload table
                            $('#tbl_list').DataTable().ajax.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message
                        });
                    }
                },
                error: function(xhr) {
                    Swal.close();

                    if (xhr.status === 422) {
                        const errors = xhr.responseJSON.errors;
                        let errorMessage = 'Validasi gagal:\n';
                        for (const field in errors) {
                            errorMessage += '- ' + errors[field][0] + '\n';
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Validasi Gagal',
                            text: errorMessage
                        });
                    } else {
                        const response = xhr.responseJSON;
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response?.message || 'Gagal mengupdate data santri'
                        });
                    }
                }
            });
        });

        // Handle edit modal close and reset
        $('#edit-user').on('hidden.bs.modal', function() {
            // Remove backdrop if exists
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open');
            $('body').css({
                'overflow': '',
                'padding-right': ''
            });

            // Reset form
            $('#editSantriForm')[0].reset();
            $('#edit_santri_id').val('');

            // Reset dynamic fields
            $('#dynamicFieldsContainer').empty();
            $('#dynamicFieldsCard').hide();
        });

        // Handle delete button click
        $(document).on('click', '.btn-delete', function() {
            const id = $(this).data('id');
            currentDeleteSantriId = id;

            // Get santri data for confirmation
            $.ajax({
                url: '{{ route('admin.santri.get') }}',
                method: 'post',
                dataType: 'json',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "id": id
                },
                success: function(user) {
                    $('#deleteConfirmMessage').html(
                        `<strong>Apakah Anda yakin ingin menghapus data santri "${user.full_name}"?</strong><br><br>Semua data terkait akan dihapus secara permanen dan tidak dapat dikembalikan.`
                    );
                    const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
                    modal.show();
                },
                error: function() {
                    alert('Gagal mengambil data santri');
                }
            });
        });

        // Handle confirm delete button click
        $('#confirmDeleteBtn').click(function() {
            if (currentDeleteSantriId) {
                $.ajax({
                    url: '{{ route('admin.santri.delete') }}',
                    method: 'post',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "id": currentDeleteSantriId
                    },
                    success: function(response) {
                        if (response.success) {
                            alert(response.message);
                            $('#tbl_list').DataTable().ajax.reload();
                            const modal = bootstrap.Modal.getInstance(document.getElementById(
                                'deleteConfirmModal'));
                            modal.hide();
                        } else {
                            alert(response.message);
                        }
                    },
                    error: function(xhr) {
                        const response = xhr.responseJSON;
                        alert(response?.message || 'Gagal menghapus data santri');
                    }
                });
            }
        });

        // Function to load and render dynamic fields
        @if (isset($configService))
            /**
             * Load field configs dari server untuk form edit
             */
            function loadDynamicFields(jenjangId, userData) {
                if (!jenjangId) {
                    $('#dynamicFieldsCard').hide();
                    return;
                }

                $.ajax({
                    url: '{{ route('admin.santri.field-configs') }}',
                    method: 'post',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "jenjang_id": jenjangId
                    },
                    success: function(response) {
                        if (response.success && response.fields && response.fields.length > 0) {
                            renderDynamicFields(response.fields, userData);
                        } else {
                            $('#dynamicFieldsCard').hide();
                        }
                    },
                    error: function() {
                        $('#dynamicFieldsCard').hide();
                    }
                });
            }

            /**
             * Render field dinamis untuk form edit sesuai config
             */
            function renderDynamicFields(fields, userData) {
                const container = $('#dynamicFieldsContainer');
                container.empty();

                // List field yang tidak boleh ditampilkan (field sistem/internal)
                const systemFields = [
                    'id', 'jenjang_id', 'kategori_id', 'jenjang', 'kategori', 'wali', 'biodata_fields',
                    'created_at', 'updated_at', 'role', 'role_id', 'password', 'remember_token'
                ];

                let hasDynamicFields = false;
                let html = '';

                // Group fields by step
                const fieldsByStep = {};
                fields.forEach(function(field) {
                    // Skip jika field adalah system field atau tidak visible
                    const isSystemField = systemFields.indexOf(field.field_name) !== -1;

                    if (!isSystemField && field.is_visible) {
                        if (!fieldsByStep[field.step_slug]) {
                            fieldsByStep[field.step_slug] = {
                                step_name: field.step_name,
                                fields: []
                            };
                        }
                        fieldsByStep[field.step_slug].fields.push(field);
                    }
                });

                // Render fields grouped by step
                for (const stepSlug in fieldsByStep) {
                    const stepData = fieldsByStep[stepSlug];
                    if (!stepData || !stepData.fields || stepData.fields.length === 0) {
                        continue; // Skip jika step tidak punya fields
                    }
                    html += '<div class="col-12 mb-5">';
                    html += '<h5 class="text-gray-700 mb-3"><i class="fas fa-layer-group text-primary me-2"></i>' + stepData
                        .step_name + '</h5>';
                    html += '<div class="row g-5">';

                    stepData.fields.forEach(function(field) {
                        hasDynamicFields = true;
                        const fieldValue = getFieldValueForEdit(field.field_name, userData);
                        const fieldId = 'edit_' + field.field_name;
                        const fieldName = field.field_name;

                        // Escape HTML untuk security
                        const escapedLabel = $('<div>').text(field.field_label).html();
                        const escapedPlaceholder = field.placeholder ? $('<div>').text(field.placeholder).html() :
                            '';
                        const escapedTooltip = field.tooltip ? $('<div>').text(field.tooltip).html() : '';

                        // Handle divider type
                        if (field.field_type === 'divider') {
                            html += '<div class="col-12 mb-7">';
                            html += '<div class="separator separator-dashed border-gray-300 my-3">';
                            if (escapedLabel) {
                                html += '<span class="separator-label fw-semibold fs-6 text-gray-700">' +
                                    escapedLabel + '</span>';
                            }
                            html += '</div>';
                            html += '</div>';
                        } else {
                            html += '<div class="col-md-6 d-flex flex-column mb-7">';
                            html +=
                                '<label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2" for="' +
                                fieldId + '">';
                            if (field.is_required) {
                                html += '<span class="required">' + escapedLabel + '</span>';
                            } else {
                                html += '<span>' + escapedLabel + '</span>';
                            }
                            if (escapedTooltip) {
                                html +=
                                    '<span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top" title="' +
                                    escapedTooltip + '">';
                                html += '<i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>';
                                html += '</span>';
                            }
                            html += '</label>';

                            // Render field sesuai dengan field_type
                            html += renderFieldInput(field, fieldId, fieldName, fieldValue, escapedPlaceholder,
                                escapedTooltip);

                            html += '</div>';
                        }
                    });

                    html += '</div>';
                    html += '</div>';
                }

                if (hasDynamicFields) {
                    container.html(html);
                    $('#dynamicFieldsCard').show();

                    // Check if there's a file field, add enctype to form
                    const hasFileField = fields.some(function(field) {
                        return field.field_type === 'file' && field.is_visible;
                    });
                    if (hasFileField) {
                        $('#editSantriForm').attr('enctype', 'multipart/form-data');
                    }

                    // Initialize tooltips
                    $('[data-bs-toggle="tooltip"]').tooltip();
                } else {
                    $('#dynamicFieldsCard').hide();
                }
            }

            /**
             * Render input field sesuai dengan field type
             */
            function renderFieldInput(field, fieldId, fieldName, fieldValue, placeholder, tooltip) {
                let html = '';
                const escapedValue = $('<div>').text(fieldValue || '').html();
                const requiredAttr = field.is_required ? 'required' : '';

                switch (field.field_type) {
                    case 'text':
                        html += '<input type="text" class="form-control form-control-solid" id="' + fieldId + '" name="' +
                            fieldName + '" value="' + escapedValue + '" placeholder="' + placeholder + '" ' + requiredAttr +
                            '>';
                        break;
                    case 'textarea':
                        html += '<textarea class="form-control form-control-solid" id="' + fieldId + '" name="' +
                            fieldName + '" rows="3" placeholder="' + placeholder + '" ' + requiredAttr + '>' +
                            escapedValue + '</textarea>';
                        break;
                    case 'select':
                        html += '<select class="form-select form-select-solid" id="' + fieldId + '" name="' + fieldName +
                            '" ' + requiredAttr + '>';
                        html += '<option value="">Pilih ' + field.field_label + '</option>';

                        // Parse options
                        let options = [];
                        if (field.options) {
                            try {
                                options = typeof field.options === 'string' ?
                                    JSON.parse(field.options) :
                                    field.options;
                            } catch (e) {
                                // Ignore parse error
                            }
                        }

                        if (Array.isArray(options)) {
                            options.forEach(function(option) {
                                const optValue = option.value || option;
                                const optLabel = option.label || option.value || option;
                                const selected = optValue == fieldValue ? 'selected' : '';
                                html += '<option value="' + $('<div>').text(optValue).html() + '" ' + selected +
                                    '>' + $('<div>').text(optLabel).html() + '</option>';
                            });
                        }

                        html += '</select>';
                        break;
                    case 'radio':
                        html += '<div class="d-flex flex-wrap gap-3">';

                        // Parse options
                        let radioOptions = [];
                        if (field.options) {
                            try {
                                radioOptions = typeof field.options === 'string' ?
                                    JSON.parse(field.options) :
                                    field.options;
                            } catch (e) {
                                // Ignore parse error
                            }
                        }

                        if (Array.isArray(radioOptions)) {
                            radioOptions.forEach(function(option, index) {
                                const optValue = option.value || option;
                                const optLabel = option.label || option.value || option;
                                const radioId = fieldId + '_' + index;
                                const checked = optValue == fieldValue ? 'checked' : '';
                                // Only add required to first radio button (for HTML5 validation)
                                const radioRequired = requiredAttr && index === 0 ? requiredAttr : '';
                                html += '<div class="form-check">';
                                html += '<input class="form-check-input" type="radio" id="' + radioId + '" name="' +
                                    fieldName + '" value="' + $('<div>').text(optValue).html() + '" ' + checked +
                                    ' ' + radioRequired + '>';
                                html += '<label class="form-check-label" for="' + radioId + '">' + $('<div>').text(
                                    optLabel).html() + '</label>';
                                html += '</div>';
                            });
                        }

                        html += '</div>';
                        break;
                    case 'date':
                        // Format value untuk date input (YYYY-MM-DD)
                        let dateValue = '';
                        if (fieldValue) {
                            try {
                                const date = new Date(fieldValue);
                                if (!isNaN(date.getTime())) {
                                    dateValue = date.toISOString().split('T')[0];
                                }
                            } catch (e) {
                                // Ignore parse error
                            }
                        }
                        html += '<input type="date" class="form-control form-control-solid" id="' + fieldId + '" name="' +
                            fieldName + '" value="' + dateValue + '" ' + requiredAttr + '>';
                        break;
                    case 'file':
                        // Parse validation_rules untuk file
                        let validationRules = {};
                        if (field.validation_rules) {
                            try {
                                validationRules = typeof field.validation_rules === 'string' ?
                                    JSON.parse(field.validation_rules) :
                                    field.validation_rules;
                            } catch (e) {
                                // Ignore parse error
                            }
                        }

                        // Build accept attribute
                        let acceptAttr = '';
                        if (validationRules.accept) {
                            acceptAttr = ' accept="' + validationRules.accept + '"';
                        }

                        // Build data-max-size attribute
                        let maxSizeAttr = '';
                        if (validationRules.max_size) {
                            maxSizeAttr = ' data-max-size="' + validationRules.max_size + '"';
                        }

                        // Check if multiple upload is enabled (handle both boolean true and string "true")
                        const isMultiple = validationRules.multiple === true ||
                            validationRules.multiple === 'true' ||
                            validationRules.multiple === 1 ||
                            validationRules.multiple === '1';
                        const fieldNameInput = isMultiple ? fieldName + '[]' : fieldName;
                        const multipleAttr = isMultiple ? ' multiple' : '';

                        html += '<input type="file" class="form-control form-control-solid" id="' + fieldId + '" name="' +
                            fieldNameInput + '" ' + requiredAttr + acceptAttr + maxSizeAttr + multipleAttr + '>';

                        // Show current file(s) if exists
                        if (fieldValue) {
                            let files = [];
                            try {
                                // Try to parse as JSON array (for multiple files)
                                const parsed = JSON.parse(fieldValue);
                                if (Array.isArray(parsed)) {
                                    files = parsed;
                                } else if (typeof parsed === 'string' && parsed.indexOf('biodata/') !== -1) {
                                    files = [parsed];
                                }
                            } catch (e) {
                                // Not JSON, treat as single file string
                                if (fieldValue.indexOf('biodata/') !== -1) {
                                    files = [fieldValue];
                                }
                            }

                            if (files.length > 0) {
                                if (isMultiple || files.length > 1) {
                                    html += '<div class="mt-2">';
                                    html += '<small class="text-muted d-block mb-2">File saat ini:</small>';
                                    html += '<div class="d-flex flex-wrap gap-2">';
                                    files.forEach(function(filePath, index) {
                                        if (filePath) {
                                            const fileUrl = getBiodataFileUrl(filePath);
                                            const fileName = filePath.split('/').pop();
                                            html += '<div class="d-flex align-items-center gap-1">';
                                            html += '<a href="' + fileUrl +
                                                '" target="_blank" class="btn btn-sm btn-info">';
                                            html += '<i class="ki-outline ki-file"></i> ' + fileName;
                                            html += '</a>';
                                            html +=
                                                '<button type="button" class="btn btn-sm btn-danger btn-delete-file" ';
                                            html += 'data-field-name="' + fieldName + '" ';
                                            html += 'data-file-path="' + filePath + '" ';
                                            html += 'data-file-index="' + index + '" ';
                                            html += 'title="Hapus file">';
                                            html += '<i class="ki-outline ki-trash"></i>';
                                            html += '</button>';
                                            html += '</div>';
                                        }
                                    });
                                    html += '</div>';
                                    html += '</div>';
                                } else {
                                    const fileUrl = getBiodataFileUrl(files[0]);
                                    const fileName = files[0].split('/').pop();
                                    html += '<div class="mt-2">';
                                    html += '<small class="text-muted">File saat ini: </small>';
                                    html += '<a href="' + fileUrl + '" target="_blank" class="text-primary ms-2">';
                                    html += '<i class="ki-outline ki-file"></i> Lihat File';
                                    html += '</a>';
                                    html += '<button type="button" class="btn btn-sm btn-danger ms-2 btn-delete-file" ';
                                    html += 'data-field-name="' + fieldName + '" ';
                                    html += 'data-file-path="' + files[0] + '" ';
                                    html += 'title="Hapus file">';
                                    html += '<i class="ki-outline ki-trash"></i>';
                                    html += '</button>';
                                    html += '</div>';
                                }
                            }
                        }

                        // Get allowed file types
                        let allowedTypes = [];
                        if (validationRules.mimes) {
                            allowedTypes = validationRules.mimes.split(',').map(function(t) {
                                return t.trim().toUpperCase();
                            });
                        } else if (validationRules.mime_types) {
                            allowedTypes = validationRules.mime_types.split(',').map(function(t) {
                                return t.trim().toUpperCase();
                            });
                        } else if (validationRules.accept) {
                            const accept = validationRules.accept;
                            allowedTypes = accept.split(',').map(function(t) {
                                t = t.trim();
                                t = t.replace(/^\./, '');
                                t = t.replace(/^(application|image|text)\//, '');
                                return t.toUpperCase();
                            });
                        }

                        // Remove duplicates
                        allowedTypes = [...new Set(allowedTypes)];

                        if (allowedTypes.length > 0) {
                            html += '<small class="text-muted d-block mt-1">';
                            html += '<i class="ki-outline ki-information-5"></i> ';
                            html += 'Jenis file yang diizinkan: ' + allowedTypes.join(', ');
                            html += '</small>';
                        }

                        // Show max size
                        if (validationRules.max_size) {
                            const maxSizeMB = validationRules.max_size / 1024;
                            const maxSizeFormatted = maxSizeMB < 1 ?
                                maxSizeMB.toFixed(1) :
                                Math.round(maxSizeMB);
                            html += '<small class="text-muted d-block mt-1">';
                            html += '<i class="ki-outline ki-information-5"></i> ';
                            html += 'Maksimal ukuran: ' + maxSizeFormatted + ' MB';
                            html += '</small>';
                        }

                        break;
                    case 'number':
                        // Parse validation_rules untuk min/max
                        let numberValidationRules = {};
                        if (field.validation_rules) {
                            try {
                                numberValidationRules = typeof field.validation_rules === 'string' ?
                                    JSON.parse(field.validation_rules) :
                                    field.validation_rules;
                            } catch (e) {
                                // Ignore parse error
                            }
                        }

                        let minAttr = numberValidationRules.min ? ' min="' + numberValidationRules.min + '"' : '';
                        let maxAttr = numberValidationRules.max ? ' max="' + numberValidationRules.max + '"' : '';

                        html += '<input type="number" class="form-control form-control-solid" id="' + fieldId + '" name="' +
                            fieldName + '" value="' + escapedValue + '" placeholder="' + placeholder + '" ' + requiredAttr +
                            minAttr + maxAttr + '>';
                        break;
                    case 'email':
                        html += '<input type="email" class="form-control form-control-solid" id="' + fieldId + '" name="' +
                            fieldName + '" value="' + escapedValue + '" placeholder="' + placeholder + '" ' + requiredAttr +
                            '>';
                        break;
                    default:
                        // Default: text input
                        html += '<input type="text" class="form-control form-control-solid" id="' + fieldId + '" name="' +
                            fieldName + '" value="' + escapedValue + '" placeholder="' + placeholder + '" ' + requiredAttr +
                            '>';
                        break;
                }

                return html;
            }

            /**
             * Get field value untuk form edit (dari users table atau biodata_fields)
             */
            function getFieldValueForEdit(fieldName, userData) {
                // Check di userData langsung dengan field name dulu (karena sudah di-merge di getSantri)
                if (userData[fieldName] !== undefined && userData[fieldName] !== null && userData[fieldName] !== '') {
                    return userData[fieldName];
                }

                // Check di biodata_fields (untuk field yang tidak ada di users table)
                if (userData.biodata_fields && userData.biodata_fields.length > 0) {
                    const biodataField = userData.biodata_fields.find(function(f) {
                        return f.field_name === fieldName;
                    });
                    if (biodataField && biodataField.field_value !== null && biodataField.field_value !== undefined &&
                        biodataField.field_value !== '') {
                        return biodataField.field_value;
                    }
                }

                // Mapping field name ke column name (untuk backward compatibility)
                const fieldToColumnMapping = {
                    'fullname': 'full_name',
                    'address': 'tempat_tinggal',
                    'gender': 'jenis_kelamin',
                    'birthday': 'tanggal_lahir',
                    'bb': 'berat_badan',
                    'tb': 'tinggi_badan',
                    'gol': 'golongan_darah',
                    'riwayat': 'riwayat_penyakit',
                    'sekolah': 'asal_sekolah',
                    'sekolah_manual': 'asal_sekolah',
                };

                const columnName = fieldToColumnMapping[fieldName] || fieldName;
                if (userData[columnName] !== undefined && userData[columnName] !== null && userData[columnName] !== '') {
                    return userData[columnName];
                }

                return '';
            }

            /**
             * Load dan render field dinamis untuk detail view
             */
            function loadDynamicFieldsDetail(jenjangId, userData) {
                $.ajax({
                    url: '{{ route('admin.santri.field-configs') }}',
                    method: 'post',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "jenjang_id": jenjangId
                    },
                    success: function(response) {
                        // Ensure loading state is hidden
                        $('#detailLoadingState').hide();

                        if (response.success && response.fields && response.fields.length > 0) {
                            renderDynamicFieldsDetail(response.fields, userData);
                            $('#dynamicFieldsDetailCard').show();
                        } else {
                            // Show message if no fields found
                            $('#dynamicFieldsDetailCard').show();
                            $('#dynamicFieldsDetailContainer').html(`
                            <div class="col-12">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Info:</strong> Tidak ada field konfigurasi untuk jenjang ini.
                                </div>
                            </div>
                        `);
                        }
                    },
                    error: function() {
                        // Ensure loading state is hidden on error
                        $('#detailLoadingState').hide();

                        // Show error message
                        $('#dynamicFieldsDetailCard').show();
                        $('#dynamicFieldsDetailContainer').html(`
                        <div class="col-12">
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Error:</strong> Gagal memuat konfigurasi field.
                            </div>
                        </div>
                    `);
                    }
                });
            }

            /**
             * Render field dinamis untuk detail view
             */
            function renderDynamicFieldsDetail(fields, userData) {
                const container = $('#dynamicFieldsDetailContainer');
                container.empty();

                // List field sistem/internal yang tidak boleh ditampilkan
                const systemFields = [
                    'id', 'jenjang_id', 'kategori_id', 'jenjang', 'kategori', 'wali', 'biodata_fields',
                    'created_at', 'updated_at', 'role', 'role_id', 'password', 'remember_token'
                ];

                let hasDynamicFields = false;
                let html = '';

                // Group fields by step
                const fieldsByStep = {};
                fields.forEach(function(field) {
                    // Skip jika field adalah system field atau tidak visible
                    const isSystemField = systemFields.indexOf(field.field_name) !== -1;

                    if (!isSystemField && field.is_visible) {
                        if (!fieldsByStep[field.step_slug]) {
                            fieldsByStep[field.step_slug] = {
                                step_name: field.step_name,
                                fields: []
                            };
                        }
                        fieldsByStep[field.step_slug].fields.push(field);
                    }
                });

                // Render fields grouped by step
                for (const stepSlug in fieldsByStep) {
                    const stepData = fieldsByStep[stepSlug];

                    // Step header
                    html += '<div class="mb-8">';
                    html += '<div class="d-flex align-items-center mb-5 pb-2 border-bottom">';
                    html += '<i class="fas fa-folder-open text-primary me-3 fs-4"></i>';
                    html += '<h4 class="mb-0 fw-bold text-gray-800">' + stepData.step_name + '</h4>';
                    html += '</div>';
                    html += '<div class="row g-4">';

                    stepData.fields.forEach(function(field) {
                        hasDynamicFields = true;

                        // Escape HTML untuk security
                        const escapedLabel = $('<div>').text(field.field_label).html();

                        // Handle divider type
                        if (field.field_type === 'divider') {
                            html += '<div class="col-12 mb-7">';
                            html += '<div class="separator separator-dashed border-gray-300 my-3">';
                            if (escapedLabel) {
                                html += '<span class="separator-label fw-semibold fs-6 text-gray-700">' +
                                    escapedLabel + '</span>';
                            }
                            html += '</div>';
                            html += '</div>';
                        } else {
                            const fieldValue = getFieldValue(field.field_name, userData);
                            const displayValue = formatFieldValue(field, fieldValue);

                            // Escape HTML untuk security (kecuali untuk file yang sudah return HTML)
                            const isHtmlValue = typeof displayValue === 'string' && displayValue.indexOf('<') !== -
                                1;
                            const escapedValue = isHtmlValue ? displayValue : $('<div>').text(displayValue).html();

                            html += '<div class="col-md-6 col-lg-4">';
                            html += '<div class="d-flex flex-column mb-4">';
                            html += '<label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">';
                            html += escapedLabel;
                            if (field.is_required) {
                                html += ' <span class="text-danger">*</span>';
                            }
                            html += '</label>';
                            if (isHtmlValue) {
                                html += '<div class="text-gray-800 fs-6 fw-normal">' + escapedValue + '</div>';
                            } else {
                                html += '<div class="text-gray-800 fs-6 fw-normal">' + escapedValue + '</div>';
                            }
                            html += '</div>';
                            html += '</div>';
                        }
                    });

                    html += '</div>';
                    html += '</div>';
                }

                if (hasDynamicFields) {
                    container.html(html);
                    $('#dynamicFieldsDetailCard').show();
                } else {
                    $('#dynamicFieldsDetailCard').hide();
                }
            }

            /**
             * Load dan render wali detail secara dinamis berdasarkan config
             */
            function loadDynamicWaliDetail(jenjangId, userData) {
                $.ajax({
                    url: '{{ route('admin.santri.field-configs') }}',
                    method: 'post',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "jenjang_id": jenjangId,
                        "category": "wali"
                    },
                    success: function(response) {
                        if (response.success && response.fields && response.fields.length > 0) {
                            // Group fields by step_slug
                            const fieldsByStep = {};
                            response.fields.forEach(field => {
                                if (!fieldsByStep[field.step_slug]) {
                                    fieldsByStep[field.step_slug] = [];
                                }
                                if (field.is_visible) {
                                    fieldsByStep[field.step_slug].push(field);
                                }
                            });

                            // Map step slug ke wali type
                            const stepToWaliType = {
                                'wali1': 'ayah',
                                'wali2': 'ibu',
                                'wali3': 'wali'
                            };

                            // Render untuk setiap wali type (ayah, ibu, wali)
                            const waliTypes = ['ayah', 'ibu', 'wali'];
                            waliTypes.forEach(waliType => {
                                const wali = userData.wali ? userData.wali.find(w => w.type ===
                                    waliType) : null;
                                const stepSlug = Object.keys(stepToWaliType).find(key => stepToWaliType[
                                    key] === waliType);

                                if (wali) {
                                    // Ada data wali, render dengan config jika ada
                                    if (stepSlug && fieldsByStep[stepSlug] && fieldsByStep[stepSlug]
                                        .length > 0) {
                                        renderWaliDetailDynamic(wali, waliType, fieldsByStep[stepSlug]);
                                    } else {
                                        // Fallback ke static render jika tidak ada config
                                        renderWaliDetailStatic(wali, waliType);
                                    }
                                } else {
                                    // Tidak ada data wali untuk type ini, tampilkan empty state
                                    renderWaliEmptyState(waliType);
                                }
                            });
                        } else {
                            // Fallback ke static render jika tidak ada config
                            const waliTypes = ['ayah', 'ibu', 'wali'];
                            waliTypes.forEach(waliType => {
                                const wali = userData.wali ? userData.wali.find(w => w.type ===
                                    waliType) : null;
                                if (wali) {
                                    renderWaliDetailStatic(wali, waliType);
                                } else {
                                    renderWaliEmptyState(waliType);
                                }
                            });
                        }
                    },
                    error: function() {
                        // Fallback ke static render jika error
                        const waliTypes = ['ayah', 'ibu', 'wali'];
                        waliTypes.forEach(waliType => {
                            const wali = userData.wali ? userData.wali.find(w => w.type === waliType) :
                                null;
                            if (wali) {
                                renderWaliDetailStatic(wali, waliType);
                            } else {
                                renderWaliEmptyState(waliType);
                            }
                        });
                    }
                });
            }

            /**
             * Render wali detail secara dinamis berdasarkan field config
             */
            function renderWaliDetailDynamic(wali, waliType, fields) {
                const waliTitle = waliType === 'ayah' ? 'Ayah' : waliType === 'ibu' ? 'Ibu' : 'Wali';
                const waliIcon = waliType === 'ayah' ? 'fa-male' : waliType === 'ibu' ? 'fa-female' : 'fa-user-shield';
                const waliColor = waliType === 'ayah' ? 'primary' : waliType === 'ibu' ? 'danger' : 'info';

                let html = `
                <div class="mb-6">
                    <div class="d-flex align-items-center mb-5 pb-2 border-bottom">
                        <i class="fas ${waliIcon} text-${waliColor} me-3 fs-4"></i>
                        <h4 class="mb-0 fw-bold text-gray-800">Informasi ${waliTitle}</h4>
                    </div>
                    <div class="row g-4">
            `;

                // Sort fields by field_order
                const sortedFields = fields.sort((a, b) => (a.field_order || 0) - (b.field_order || 0));

                sortedFields.forEach(field => {
                    if (field.field_type === 'divider') {
                        // Skip divider untuk detail view
                        return;
                    }

                    const fieldName = field.field_name;
                    const fieldLabel = field.field_label || fieldName;
                    const fieldValue = getWaliFieldValue(fieldName, wali, waliType);
                    const displayValue = formatFieldValue(field, fieldValue);

                    // Escape HTML untuk security
                    const escapedLabel = $('<div>').text(fieldLabel).html();
                    const isHtmlValue = typeof displayValue === 'string' && displayValue.indexOf('<') !== -1;
                    const escapedValue = isHtmlValue ? displayValue : $('<div>').text(displayValue || '-').html();

                    html += '<div class="col-md-6 col-lg-4">';
                    html += '<div class="d-flex flex-column mb-4">';
                    html += '<label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">';
                    html += escapedLabel;
                    if (field.is_required) {
                        html += ' <span class="text-danger">*</span>';
                    }
                    html += '</label>';
                    html += '<div class="text-gray-800 fs-6 fw-normal">' + escapedValue + '</div>';
                    html += '</div>';
                    html += '</div>';
                });

                html += '</div></div>';
                $(`#${waliType}`).html(html);
            }

            /**
             * Render wali detail secara statis (backward compatibility)
             */
            function renderWaliDetailStatic(wali, waliType) {
                const waliTitle = waliType === 'ayah' ? 'Ayah' : waliType === 'ibu' ? 'Ibu' : 'Wali';
                const waliIcon = waliType === 'ayah' ? 'fa-male' : waliType === 'ibu' ? 'fa-female' : 'fa-user-shield';
                const waliColor = waliType === 'ayah' ? 'primary' : waliType === 'ibu' ? 'danger' : 'info';

                const qna = `
                <div class="mb-6">
                    <div class="d-flex align-items-center mb-5 pb-2 border-bottom">
                        <i class="fas ${waliIcon} text-${waliColor} me-3 fs-4"></i>
                        <h4 class="mb-0 fw-bold text-gray-800">Informasi ${waliTitle}</h4>
                    </div>
                    <div class="row g-4">
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Nama Lengkap</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.nama || '-'}</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Tempat Lahir</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.tempat_lahir || '-'}</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Tanggal Lahir</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.tanggal_lahir || '-'}</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Status</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.status || '-'}</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Tempat Tinggal</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.tempat_tinggal || '-'}</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Nomor Handphone</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.no_hp || '-'}</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Pekerjaan</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.pekerjaan || '-'}</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Jabatan</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.jabatan || '-'}</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Nama Instansi</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.instansi || '-'}</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Pendidikan Terakhir</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.pendidikan || '-'}</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Penghasilan Rata-rata Perbulan</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.penghasilan || '-'}</div>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4">
                            <div class="d-flex flex-column mb-4">
                                <label class="text-gray-600 mb-2 fs-7 fw-semibold text-uppercase">Jumlah Keluarga Yang Ditanggung</label>
                                <div class="text-gray-800 fs-6 fw-normal">${wali.tanggungan || '-'}</div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
                $(`#${waliType}`).html(qna);
            }

            /**
             * Render empty state untuk wali yang tidak ada datanya
             */
            function renderWaliEmptyState(waliType) {
                const waliTitle = waliType === 'ayah' ? 'Ayah' : waliType === 'ibu' ? 'Ibu' : 'Wali';
                const html = `
                <div class="text-center py-15">
                    <i class="fas fa-inbox text-muted mb-4" style="font-size: 4rem; opacity: 0.3;"></i>
                    <p class="text-muted fs-6 mb-0">Data ${waliTitle} belum tersedia</p>
                </div>
            `;
                $(`#${waliType}`).html(html);
            }

            /**
             * Get field value untuk wali (dari wali object atau biodata_fields dengan prefix)
             */
            function getWaliFieldValue(fieldName, wali, waliType) {
                // Cek di wali object langsung (untuk field statis)
                if (wali[fieldName] !== undefined && wali[fieldName] !== null && wali[fieldName] !== '') {
                    return wali[fieldName];
                }

                // Note: userData sudah di-merge di getSantri di backend,
                // jadi field dinamis dengan prefix (ayah_nik, ibu_nik, dll) 
                // sudah di-convert ke field name tanpa prefix (nik) di wali object
                // Jadi kita hanya perlu cek di wali object
                return wali[fieldName] || null;
            }

            /**
             * Get field value dari userData (bisa dari users table atau biodata_fields)
             * Mengikuti logika yang sama dengan getFieldValueForEdit
             */
            function getFieldValue(fieldName, userData) {
                // Check di userData langsung dengan field name dulu (karena sudah di-merge di getSantri)
                if (userData[fieldName] !== undefined && userData[fieldName] !== null && userData[fieldName] !== '') {
                    // Jika value adalah object (relasi), ambil property yang relevan
                    if (typeof userData[fieldName] === 'object' && userData[fieldName] !== null) {
                        // Untuk relasi seperti jenjang, kategori, dll
                        if (userData[fieldName].jenjang) {
                            return userData[fieldName].jenjang;
                        }
                        if (userData[fieldName].kategori) {
                            return userData[fieldName].kategori;
                        }
                        // Jika object memiliki property yang sama dengan fieldName, ambil property tersebut
                        if (userData[fieldName][fieldName] !== undefined) {
                            return userData[fieldName][fieldName];
                        }
                        // Default: return string representation
                        return JSON.stringify(userData[fieldName]);
                    }
                    return userData[fieldName];
                }

                // Check di biodata_fields (untuk field yang tidak ada di users table)
                if (userData.biodata_fields && userData.biodata_fields.length > 0) {
                    const biodataField = userData.biodata_fields.find(function(f) {
                        return f.field_name === fieldName;
                    });
                    if (biodataField && biodataField.field_value !== null && biodataField.field_value !== undefined &&
                        biodataField.field_value !== '') {
                        return biodataField.field_value;
                    }
                }

                // Mapping field name ke column name (untuk backward compatibility)
                const fieldToColumnMapping = {
                    'fullname': 'full_name',
                    'address': 'tempat_tinggal',
                    'gender': 'jenis_kelamin',
                    'birthday': 'tanggal_lahir',
                    'bb': 'berat_badan',
                    'tb': 'tinggi_badan',
                    'gol': 'golongan_darah',
                    'riwayat': 'riwayat_penyakit',
                    'sekolah': 'asal_sekolah',
                    'sekolah_manual': 'asal_sekolah',
                };

                const columnName = fieldToColumnMapping[fieldName] || fieldName;
                if (userData[columnName] !== undefined && userData[columnName] !== null && userData[columnName] !== '') {
                    // Jika value adalah object (relasi), ambil property yang relevan
                    if (typeof userData[columnName] === 'object' && userData[columnName] !== null) {
                        // Untuk relasi seperti jenjang, kategori, dll
                        if (userData[columnName].jenjang) {
                            return userData[columnName].jenjang;
                        }
                        if (userData[columnName].kategori) {
                            return userData[columnName].kategori;
                        }
                        // Jika object memiliki property yang sama dengan columnName, ambil property tersebut
                        if (userData[columnName][columnName] !== undefined) {
                            return userData[columnName][columnName];
                        }
                        // Default: return string representation
                        return JSON.stringify(userData[columnName]);
                    }
                    return userData[columnName];
                }

                return '';
            }

            /**
             * Format field value sesuai dengan field type
             */
            function formatFieldValue(field, value) {
                // Handle null, undefined, atau empty string
                if (value === null || value === undefined || value === '') {
                    return '-';
                }

                // Convert value to string untuk pengecekan
                const valueStr = String(value).trim();
                if (valueStr === '' || valueStr === 'null' || valueStr === 'undefined') {
                    return '-';
                }

                switch (field.field_type) {
                    case 'file':
                        // Handle multiple files (stored as JSON array) or single file (string)
                        let files = [];
                        if (value) {
                            try {
                                // Try to parse as JSON array (for multiple files)
                                const parsed = JSON.parse(value);
                                if (Array.isArray(parsed)) {
                                    files = parsed;
                                } else if (typeof parsed === 'string' && (parsed.indexOf('biodata/') !== -1 || parsed
                                        .indexOf('storage/') !== -1 || parsed.indexOf('profile/') !== -1)) {
                                    files = [parsed];
                                }
                            } catch (e) {
                                // Not JSON, treat as single file string
                                if (value.indexOf('biodata/') !== -1 || value.indexOf('storage/') !== -1 || value.indexOf(
                                        'profile/') !== -1) {
                                    files = [value];
                                }
                            }
                        }

                        if (files.length > 0) {
                            // Check if multiple upload is enabled (handle both boolean true and string "true")
                            const validationRules = field.validation_rules || {};
                            const isMultiple = validationRules.multiple === true ||
                                validationRules.multiple === 'true' ||
                                validationRules.multiple === 1 ||
                                validationRules.multiple === '1';

                            // Determine file URL function based on file path
                            const isProfileFile = files[0].indexOf('profile/') !== -1;
                            const getFileUrl = isProfileFile ? (typeof getProfileFileUrl !== 'undefined' ?
                                getProfileFileUrl : getBiodataFileUrl) : getBiodataFileUrl;

                            if (isMultiple || files.length > 1) {
                                // Display multiple files
                                let html = '<div class="d-flex flex-wrap gap-2">';
                                files.forEach(function(filePath, index) {
                                    if (filePath) {
                                        const fileUrl = getFileUrl(filePath);
                                        const fileName = filePath.split('/').pop();
                                        html += '<div class="d-flex align-items-center gap-1">';
                                        html += '<a href="' + fileUrl +
                                            '" target="_blank" class="btn btn-sm btn-info">' +
                                            '<i class="fas fa-file-pdf me-1"></i>' + fileName +
                                            '</a>';
                                        html +=
                                            '<button type="button" class="btn btn-sm btn-danger btn-delete-file" ';
                                        html += 'data-field-name="' + field.field_name + '" ';
                                        html += 'data-file-path="' + filePath + '" ';
                                        html += 'data-file-index="' + index + '" ';
                                        html += 'title="Hapus file">';
                                        html += '<i class="ki-outline ki-trash"></i>';
                                        html += '</button>';
                                        html += '</div>';
                                    }
                                });
                                html += '</div>';
                                return html;
                            } else {
                                // Display single file
                                const fileUrl = getFileUrl(files[0]);
                                const fileName = files[0].split('/').pop();
                                return '<div class="d-flex align-items-center gap-1">' +
                                    '<a href="' + fileUrl + '" target="_blank" class="btn btn-sm btn-info">' +
                                    '<i class="fas fa-file-pdf me-1"></i>View ' + fileName +
                                    '</a>' +
                                    '<button type="button" class="btn btn-sm btn-danger btn-delete-file" ' +
                                    'data-field-name="' + field.field_name + '" ' +
                                    'data-file-path="' + files[0] + '" ' +
                                    'title="Hapus file">' +
                                    '<i class="ki-outline ki-trash"></i>' +
                                    '</button>' +
                                    '</div>';
                            }
                        }
                        return value || '-';
                    case 'select':
                    case 'radio':
                        // Jika ada options, cari label dari value
                        if (field.options) {
                            try {
                                const options = typeof field.options === 'string' ?
                                    JSON.parse(field.options) :
                                    field.options;
                                if (Array.isArray(options)) {
                                    const option = options.find(function(opt) {
                                        // Handle both object and string options
                                        if (typeof opt === 'object') {
                                            return opt.value == value || opt.label == value;
                                        }
                                        return opt == value;
                                    });
                                    if (option) {
                                        return typeof option === 'object' ? (option.label || option.value || option) :
                                            option;
                                    }
                                }
                            } catch (e) {
                                // Ignore parse error
                            }
                        }
                        return value;
                    case 'checkbox':
                    case 'boolean':
                        // Handle boolean values
                        if (value === true || value === 'true' || value === '1' || value === 1) {
                            return 'Ya';
                        }
                        if (value === false || value === 'false' || value === '0' || value === 0) {
                            return 'Tidak';
                        }
                        return value;
                    case 'date':
                        // Format tanggal jika value adalah date string
                        if (value) {
                            try {
                                const date = new Date(value);
                                if (!isNaN(date.getTime())) {
                                    return date.toLocaleDateString('id-ID', {
                                        year: 'numeric',
                                        month: 'long',
                                        day: 'numeric'
                                    });
                                }
                            } catch (e) {
                                // Ignore parse error
                            }
                        }
                        return value;
                    case 'number':
                        // Format number dengan locale Indonesia
                        if (value !== null && value !== undefined && value !== '') {
                            const numValue = parseFloat(value);
                            if (!isNaN(numValue)) {
                                return numValue.toLocaleString('id-ID');
                            }
                        }
                        return value;
                    case 'email':
                        // Return email as is, bisa ditambahkan link jika diperlukan
                        return value;
                    case 'textarea':
                        // Return textarea value as is (bisa ditambahkan formatting jika diperlukan)
                        return value;
                    default:
                        return value;
                }
            }

            // Delete file handler (admin)
            $(document).on('click', '.btn-delete-file', function(e) {
                e.preventDefault();
                const button = $(this);
                const fieldName = button.data('field-name');
                const filePath = button.data('file-path');
                const fileName = filePath.split('/').pop();

                // Get user ID from edit form or detail modal
                let userId = $('#edit_santri_id').val();
                if (!userId) {
                    // Try to get from detail modal
                    userId = currentDetailSantriId;
                }

                if (!userId) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'User ID tidak ditemukan. Silakan buka form edit atau detail terlebih dahulu.'
                    });
                    return;
                }

                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: 'File "' + fileName + '" akan dihapus secara permanen.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Show loading
                        button.prop('disabled', true);
                        button.html('<i class="ki-outline ki-loading fs-2"></i>');

                        $.ajax({
                            url: '{{ route('admin.santri.file.delete') }}',
                            method: 'DELETE',
                            data: {
                                _token: '{{ csrf_token() }}',
                                field_name: fieldName,
                                file_path: filePath,
                                user_id: userId
                            },
                            success: function(response) {
                                if (response.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Berhasil',
                                        text: response.message,
                                        timer: 1500,
                                        showConfirmButton: false
                                    }).then(() => {
                                        // Reload form data to refresh file list
                                        if (userId) {
                                            // Check if we're in edit modal or detail modal
                                            if ($('#edit-user').hasClass('show')) {
                                                // Reload edit form
                                                $('.btn-edit[data-id="' + userId + '"]')
                                                    .click();
                                            } else if ($('#show-user').hasClass(
                                                    'show')) {
                                                // Reload detail view
                                                $('.btn-detail[data-id="' + userId +
                                                    '"]').click();
                                            } else {
                                                location.reload();
                                            }
                                        } else {
                                            location.reload();
                                        }
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: response.message || 'Gagal menghapus file'
                                    });
                                    button.prop('disabled', false);
                                    button.html('<i class="ki-outline ki-trash"></i>');
                                }
                            },
                            error: function(xhr) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: (xhr.responseJSON && xhr.responseJSON
                                            .message) ||
                                        'Terjadi kesalahan saat menghapus file'
                                });
                                button.prop('disabled', false);
                                button.html('<i class="ki-outline ki-trash"></i>');
                            }
                        });
                    }
                });
            });

            /**
             * Load dan render profile completion detail
             */
            function loadProfileCompletionDetail(jenjangId, userData) {
                // Show loading state
                $('#profileCompletionLoadingState').show();
                $('#profileCompletionDetailCard').hide();
                $('#profileCompletionDetailContainer').empty();

                $.ajax({
                    url: '{{ route('admin.santri.field-configs') }}',
                    method: 'post',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "jenjang_id": jenjangId,
                        "category": "profile"
                    },
                    success: function(response) {
                        $('#profileCompletionLoadingState').hide();

                        if (response.success && response.fields && response.fields.length > 0) {
                            renderProfileCompletionDetail(response.fields, userData);
                            $('#profileCompletionDetailCard').show();
                        } else {
                            $('#profileCompletionDetailCard').show();
                            $('#profileCompletionDetailContainer').html(`
                            <div class="card">
                                <div class="card-body">
                                    <div class="text-center py-15">
                                        <div class="symbol symbol-100px mb-5">
                                            <div class="symbol-label bg-light">
                                                <i class="ki-outline ki-inbox fs-2x text-muted"></i>
                                            </div>
                                        </div>
                                        <h4 class="text-gray-600 fw-semibold mb-2">Data Profile Completion Belum Tersedia</h4>
                                        <p class="text-muted fs-6 mb-0">Tidak ada field konfigurasi untuk profile completion pada jenjang ini</p>
                                    </div>
                                </div>
                            </div>
                        `);
                        }
                    },
                    error: function() {
                        $('#profileCompletionLoadingState').hide();
                        $('#profileCompletionDetailCard').show();
                        $('#profileCompletionDetailContainer').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Error:</strong> Gagal memuat data profile completion.
                        </div>
                    `);
                    }
                });
            }

            /**
             * Render profile completion detail
             */
            function renderProfileCompletionDetail(fields, userData) {
                const container = $('#profileCompletionDetailContainer');
                container.empty();

                // List field sistem/internal yang tidak boleh ditampilkan
                const systemFields = [
                    'id', 'jenjang_id', 'kategori_id', 'jenjang', 'kategori', 'wali', 'biodata_fields',
                    'created_at', 'updated_at', 'role', 'role_id', 'password', 'remember_token'
                ];

                let hasFields = false;
                let html = '';

                // Group fields by step
                const fieldsByStep = {};
                fields.forEach(function(field) {
                    // Skip jika field adalah system field atau tidak visible
                    const isSystemField = systemFields.indexOf(field.field_name) !== -1;

                    if (!isSystemField && field.is_visible) {
                        if (!fieldsByStep[field.step_slug]) {
                            fieldsByStep[field.step_slug] = {
                                step_name: field.step_name,
                                fields: []
                            };
                        }
                        fieldsByStep[field.step_slug].fields.push(field);
                    }
                });

                // Render fields grouped by step
                for (const stepSlug in fieldsByStep) {
                    const stepData = fieldsByStep[stepSlug];

                    // Step card header
                    html += '<div class="card mb-5">';
                    html += '<div class="card-header border-0 pt-6">';
                    html += '<div class="card-title">';
                    html += '<div class="d-flex align-items-center">';
                    html += '<i class="ki-outline ki-folder text-primary me-3 fs-2x"></i>';
                    html += '<div>';
                    html += '<h3 class="fw-bold text-gray-900 mb-1">' + stepData.step_name + '</h3>';
                    html += '<span class="text-muted fs-7">Informasi ' + stepData.step_name.toLowerCase() + '</span>';
                    html += '</div>';
                    html += '</div>';
                    html += '</div>';
                    html += '</div>';
                    html += '<div class="card-body pt-0">';
                    html += '<div class="row g-5">';

                    stepData.fields.forEach(function(field) {
                        hasFields = true;

                        // Escape HTML untuk security
                        const escapedLabel = $('<div>').text(field.field_label).html();

                        // Handle divider type
                        if (field.field_type === 'divider') {
                            html += '<div class="col-12">';
                            html += '<div class="separator separator-dashed my-5">';
                            if (escapedLabel) {
                                html += '<span class="separator-label fw-semibold fs-6 text-gray-700">' +
                                    escapedLabel + '</span>';
                            }
                            html += '</div>';
                            html += '</div>';
                        } else {
                            const fieldValue = getProfileFieldValue(field.field_name, userData);
                            const displayValue = formatFieldValue(field, fieldValue);

                            // Escape HTML untuk security (kecuali untuk file yang sudah return HTML)
                            const isHtmlValue = typeof displayValue === 'string' && displayValue.indexOf('<') !== -
                                1;
                            const escapedValue = isHtmlValue ? displayValue : $('<div>').text(displayValue || '-')
                                .html();

                            html += '<div class="col-md-6 col-lg-4">';
                            html += '<div class="mb-5">';
                            html += '<label class="form-label fw-semibold text-gray-600 mb-2">';
                            html += escapedLabel;
                            if (field.is_required) {
                                html += ' <span class="text-danger">*</span>';
                            }
                            html += '</label>';
                            html += '<div class="text-gray-800 fs-6 fw-normal">' + escapedValue + '</div>';
                            html += '</div>';
                            html += '</div>';
                        }
                    });

                    html += '</div>';
                    html += '</div>';
                    html += '</div>';
                }

                if (hasFields) {
                    container.html(html);
                } else {
                    container.html(`
                    <div class="card">
                        <div class="card-body">
                            <div class="text-center py-15">
                                <div class="symbol symbol-100px mb-5">
                                    <div class="symbol-label bg-light">
                                        <i class="ki-outline ki-inbox fs-2x text-muted"></i>
                                    </div>
                                </div>
                                <h4 class="text-gray-600 fw-semibold mb-2">Data Profile Completion Belum Tersedia</h4>
                                <p class="text-muted fs-6 mb-0">Santri belum mengisi data profile completion</p>
                            </div>
                        </div>
                    </div>
                `);
                }
            }

            /**
             * Get profile field value dari userData.profile_fields
             */
            function getProfileFieldValue(fieldName, userData) {
                // Check di profile_fields
                if (userData.profile_fields && userData.profile_fields.length > 0) {
                    const profileField = userData.profile_fields.find(function(f) {
                        return f.field_name === fieldName;
                    });
                    if (profileField && profileField.field_value !== null && profileField.field_value !== undefined &&
                        profileField.field_value !== '') {
                        return profileField.field_value;
                    }
                }
                return '';
            }

            /**
             * Get profile file URL (untuk profile completion files)
             */
            function getProfileFileUrl(filePath) {
                if (!filePath) return '#';
                // Remove 'storage/' prefix if exists
                const cleanPath = filePath.replace(/^storage\//, '');
                return '{{ asset('storage') }}/' + cleanPath;
            }
        // ---- SET BIAYA FORMULIR LOGIC ----
        $(document).on('click', '.btn-fee', function() {
            const userId = $(this).data('id');
            setFormCost(userId);
        });

        function setFormCost(userId) {
            // Load fresh user data
            $.ajax({
                url: `{{ route('admin.santri.get') }}`,
                method: 'POST',
                data: {
                    id: userId,
                    _token: '{{ csrf_token() }}'
                },
                success: function(user) {
                    if (user.error || typeof user.id === 'undefined') return;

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
                    // Check if there's any paid formulation item. Since getSantri doesn't return computed SQL columns easily,
                    // we'll scan their tagihans if eager-loaded, or fallback locally
                    // But wait, the datatable has step_payment class/badge... let's just make sure
                    let hasLunas = false;
                    if (user.tagihans && user.tagihans.length > 0) {
                        hasLunas = user.tagihans.some(t => t.item_type === 'formulir' && !t.is_free && (t.status === 'paid' || t.status === 'settlement'));
                    }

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
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message,
                            timer: 3000,
                            showConfirmButton: false
                        });
                        // Assuming your main table var is called table or tbl_list
                        if (typeof table !== 'undefined') {
                            table.ajax.reload(null, false);
                        } else if (typeof tbl_list !== 'undefined') {
                            tbl_list.ajax.reload(null, false);
                        } else {
                            $('#tbl_list').DataTable().ajax.reload(null, false);
                        }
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

        @endif
    </script>
@endpush
