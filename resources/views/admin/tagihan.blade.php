@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Manajemen Tagihan</h3>
                    </div>

                    <!-- Tagihan Summary Cards -->
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-xl-3 col-md-6 mb-4">
                                <div class="card stat-card border-left-primary shadow h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                    Total Tagihan
                                                </div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800" id="total-tagihan">
                                                    0
                                                </div>
                                                <div class="text-xs text-muted">Semua Tagihan</div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-file-invoice fa-2x text-gray-300"></i>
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
                                                    Lunas (Settlement)
                                                </div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800" id="total-lunas">
                                                    0
                                                </div>
                                                <div class="text-xs text-muted">Status Settlement</div>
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
                                                    Pending
                                                </div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800" id="total-pending">
                                                    0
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
                                                    Total Nilai
                                                </div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800" id="total-nilai">
                                                    Rp 0
                                                </div>
                                                <div class="text-xs text-muted">Settlement (Tanpa Admin Fee)</div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Total by Category Row -->
                        <div class="row mb-4">
                            <div class="col-xl-6 col-md-6 mb-4">
                                <div class="card stat-card border-left-primary shadow h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                    Total Formulir
                                                </div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800"
                                                    id="total-nilai-formulir">
                                                    Rp 0
                                                </div>
                                                <div class="text-xs text-muted">Settlement - Tanpa Admin Fee</div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-file-alt fa-2x text-gray-300"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-xl-6 col-md-6 mb-4">
                                <div class="card stat-card border-left-success shadow h-100 py-2">
                                    <div class="card-body">
                                        <div class="row no-gutters align-items-center">
                                            <div class="col mr-2">
                                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                    Total Daftar Ulang
                                                </div>
                                                <div class="h5 mb-0 font-weight-bold text-gray-800" id="total-nilai-term">
                                                    Rp 0
                                                </div>
                                                <div class="text-xs text-muted">Settlement - Tanpa Admin Fee</div>
                                            </div>
                                            <div class="col-auto">
                                                <i class="fas fa-file-invoice-dollar fa-2x text-gray-300"></i>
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
                                    <h5 class="mb-0">Filter Data Tagihan</h5>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                            data-kt-tagihan-table-filter="clear-all">
                                            <i class="fas fa-redo me-1"></i> Reset Filter
                                        </button>
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                                            data-bs-target="#modal-tagihan">
                                            <i class="fas fa-plus me-1"></i>
                                            Tambah Tagihan
                                        </button>
                                    </div>
                                </div>
                                <div class="card">
                                    <div class="card-body">
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <label class="form-label">Tipe Tagihan</label>
                                                <select class="form-select form-select-sm"
                                                    data-kt-tagihan-table-filter="item-type">
                                                    <option value="">Semua Tipe</option>
                                                    <option value="formulir">Formulir</option>
                                                    <option value="term">Daftar Ulang</option>
                                                    <option value="manual">Manual</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Status</label>
                                                <select class="form-select form-select-sm"
                                                    data-kt-tagihan-table-filter="status">
                                                    <option value="">Semua Status</option>
                                                    <option value="pending">Pending</option>
                                                    <option value="paid">Lunas (Paid)</option>
                                                    <option value="settlement">Lunas (Settlement)</option>
                                                    <option value="failed">Failed</option>
                                                    <option value="expired">Expired</option>
                                                </select>
                                            </div>
                                            @if (!isset($adminJenjangId) || !$adminJenjangId)
                                                <div class="col-md-3">
                                                    <label class="form-label">Jenjang</label>
                                                    <select class="form-select form-select-sm"
                                                        data-kt-tagihan-table-filter="jenjang">
                                                        <option value="">Semua Jenjang</option>
                                                        @foreach ($jenjangs as $jenjang)
                                                            <option value="{{ $jenjang->id }}">{{ $jenjang->jenjang }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Kategori Siswa</label>
                                                    <select class="form-select form-select-sm"
                                                        data-kt-tagihan-table-filter="kategori">
                                                        <option value="">Semua Kategori</option>
                                                        @foreach ($kategoris as $kategori)
                                                            <option value="{{ $kategori->id }}">{{ $kategori->kategori }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @else
                                                <div class="col-md-3">
                                                    <label class="form-label">Kategori Siswa</label>
                                                    <select class="form-select form-select-sm"
                                                        data-kt-tagihan-table-filter="kategori">
                                                        <option value="">Semua Kategori</option>
                                                        @foreach ($kategoris as $kategori)
                                                            <option value="{{ $kategori->id }}">{{ $kategori->kategori }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Periode Pembayaran</label>
                                                    <div class="position-relative">
                                                        <input class="form-control form-control-sm"
                                                            placeholder="Pilih periode" id="dateRangeFilter" readonly
                                                            data-kt-tagihan-table-filter="date-range" />
                                                        <span
                                                            class="btn btn-icon btn-sm btn-light position-absolute top-50 end-0 translate-middle-y"
                                                            id="clearDateRangeFilter" style="display: none;">
                                                            <i class="ki-duotone ki-cross fs-3">
                                                                <span class="path1"></span>
                                                                <span class="path2"></span>
                                                            </i>
                                                        </span>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                        @if (!isset($adminJenjangId) || !$adminJenjangId)
                                            <div class="row g-3 mt-0">
                                                <div class="col-md-3">
                                                    <label class="form-label">Periode Pembayaran</label>
                                                    <div class="position-relative">
                                                        <input class="form-control form-control-sm"
                                                            placeholder="Pilih periode" id="dateRangeFilter" readonly
                                                            data-kt-tagihan-table-filter="date-range" />
                                                        <span
                                                            class="btn btn-icon btn-sm btn-light position-absolute top-50 end-0 translate-middle-y"
                                                            id="clearDateRangeFilter" style="display: none;">
                                                            <i class="ki-duotone ki-cross fs-3">
                                                                <span class="path1"></span>
                                                                <span class="path2"></span>
                                                            </i>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Table Section -->
                        <div class="table-responsive">
                            <table id="tagihanTable" class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th>Order ID</th>
                                        <th>Nama User</th>
                                        <th>Telepon</th>
                                        <th>Jenjang</th>
                                        <th>Item</th>
                                        <th>Jumlah</th>
                                        <th>Status</th>
                                        <th>Tanggal Dibuat</th>
                                        <th>Tanggal Dibayar</th>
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

    <!-- Modal Tagihan -->
    <div class="modal fade" tabindex="-1" id="modal-tagihan">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold" id="tagihanModalTitle">Tambah Tagihan</h2>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                </div>
                <form id="tagihanForm">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-lg-6">
                                <label for="user_id" class="form-label required">Siswa</label>
                                <select id="user_id" name="user_id" class="form-select form-select-solid"
                                    data-placeholder="Cari siswa..." required>
                                    <option value="">Pilih Siswa</option>
                                </select>
                            </div>
                            <div class="col-lg-6">
                                <label for="status" class="form-label required">Status</label>
                                <select class="form-select form-select-solid" id="status" name="status" required>
                                    <option value="">Pilih Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="paid">Lunas (Paid)</option>
                                    <option value="settlement">Lunas (Settlement)</option>
                                    <option value="failed">Failed</option>
                                    <option value="expired">Expired</option>
                                </select>
                            </div>
                        </div>
                        <div class="separator separator-dashed my-5"></div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Item tagihan</label>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm" id="tagihan-items-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 50%">Item (Baya)</th>
                                            <th style="width: 35%">Nominal (Rp)</th>
                                            <th class="text-center" style="width: 15%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tagihan-items-tbody">
                                        <tr class="tagihan-item-row">
                                            <td>
                                                <select class="form-select form-select-solid tagihan-item-select"
                                                    data-placeholder="Cari item...">
                                                    <option value="">Pilih Item</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number"
                                                    class="form-control form-control-solid tagihan-item-amount"
                                                    placeholder="0" min="1" value="">
                                            </td>
                                            <td class="text-center">
                                                <button type="button"
                                                    class="btn btn-icon btn-sm btn-light-danger btn-remove-item"
                                                    title="Hapus baris">
                                                    <i class="ki-duotone ki-trash fs-3"><span class="path1"></span><span
                                                            class="path2"></span><span class="path3"></span><span
                                                            class="path4"></span><span class="path5"></span></i>
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <button type="button" class="btn btn-sm btn-light-primary" id="btn-add-item-row">
                                <i class="ki-duotone ki-plus fs-3"></i> Tambah baris item
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="indicator-label">Simpan</span>
                            <span class="indicator-progress">Mohon tunggu...
                                <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Preview Tagihan -->
    <div class="modal fade" tabindex="-1" id="modal-preview">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Preview Tagihan</h2>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">Order ID</label>
                                <div class="fw-semibold fs-6" id="preview-order-id">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">Status</label>
                                <div id="preview-status">-</div>
                            </div>
                        </div>
                    </div>
                    <div class="separator separator-dashed my-5"></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">Nama User</label>
                                <div class="fw-semibold fs-6" id="preview-user-name">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">Telepon</label>
                                <div class="fw-semibold fs-6" id="preview-user-phone">-</div>
                            </div>
                        </div>
                    </div>
                    <div class="separator separator-dashed my-5"></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">Tipe Item</label>
                                <div class="fw-semibold fs-6" id="preview-item-type">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">Nama Item</label>
                                <div class="fw-semibold fs-6" id="preview-item-name">-</div>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">Jumlah</label>
                                <div class="fw-semibold fs-6 text-success" id="preview-amount">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">ID Item</label>
                                <div class="fw-semibold fs-6" id="preview-item-id">-</div>
                            </div>
                        </div>
                    </div>
                    <div class="separator separator-dashed my-5" id="preview-rincian-separator" style="display: none;">
                    </div>
                    <div class="row g-3" id="preview-rincian-section" style="display: none;">
                        <div class="col-12">
                            <label class="form-label fw-bold text-gray-600">Rincian Daftar Ulang</label>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="5%">No</th>
                                            <th>Nama Item</th>
                                            <th class="text-end" width="25%">Nominal</th>
                                        </tr>
                                    </thead>
                                    <tbody id="preview-rincian-tbody">
                                    </tbody>
                                    <tfoot>
                                        <tr class="fw-bold">
                                            <td colspan="2" class="text-end">Total</td>
                                            <td class="text-end text-success" id="preview-rincian-total">Rp 0</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="separator separator-dashed my-5"></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">Tanggal Dibuat</label>
                                <div class="fw-semibold fs-6" id="preview-created-at">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">Tanggal Diupdate</label>
                                <div class="fw-semibold fs-6" id="preview-updated-at">-</div>
                            </div>
                        </div>
                    </div>
                    <div class="row g-3" id="preview-settlement-info" style="display: none;">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">Tanggal Settlement</label>
                                <div class="fw-semibold fs-6" id="preview-settlement-time">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-gray-600">Tanggal Webhook Terakhir</label>
                                <div class="fw-semibold fs-6" id="preview-last-webhook">-</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Delete -->
    <div class="modal fade" tabindex="-1" id="modal-delete">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Konfirmasi Hapus</h2>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <i class="ki-duotone ki-warning fs-3x text-warning mb-5">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        <h4 class="fw-bold">Apakah Anda yakin?</h4>
                        <p class="text-gray-600">Tindakan ini tidak dapat dibatalkan. Tagihan akan dihapus secara permanen.
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="confirmDelete">
                        <span class="indicator-label">Ya, Hapus</span>
                        <span class="indicator-progress">Mohon tunggu...
                            <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link href="assets/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
@endpush

@push('scripts')
    <script src="assets/plugins/custom/datatables/datatables.bundle.js"></script>
    <script>
        $(document).ready(function() {
            let tagihanId = null;
            let isEdit = false;
            let startDate = null;
            let endDate = null;

            // Global AJAX error handler for session expired
            $(document).ajaxError(function(event, xhr, settings) {
                if (xhr.status === 401) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Session Expired',
                        text: 'Your session has expired. Please login again.',
                        confirmButtonText: 'Login',
                        allowOutsideClick: false
                    }).then(() => {
                        window.location.href = '/login';
                    });
                }
            });

            // Function to update summary cards
            function updateSummary() {
                const params = {};

                if (startDate) {
                    params.start_date = startDate;
                }

                if (endDate) {
                    params.end_date = endDate;
                }

                $.get("{{ route('admin.tagihan.summary') }}", params)
                    .done(function(data) {
                        $('#total-tagihan').text(data.total_tagihan || 0);
                        $('#total-lunas').text(data.total_lunas || 0);
                        $('#total-pending').text(data.total_pending || 0);
                        $('#total-nilai').text(data.total_nilai_formatted || 'Rp 0');
                        $('#total-nilai-formulir').text(data.total_nilai_formulir_formatted || 'Rp 0');
                        $('#total-nilai-term').text(data.total_nilai_term_formatted || 'Rp 0');
                    })
                    .fail(function(xhr) {
                        console.error('Failed to load summary:', xhr);
                    });
            }

            // Update summary on page load
            updateSummary();

            // Add cursor pointer style
            $('#dateRangeFilter').css('cursor', 'pointer');

            // Initialize DateRangePicker
            $('#dateRangeFilter').daterangepicker({
                autoUpdateInput: false,
                locale: {
                    cancelLabel: 'Clear',
                    applyLabel: 'Terapkan',
                    cancelLabel: 'Batal',
                    format: 'DD/MM/YYYY',
                    separator: ' - ',
                    daysOfWeek: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                    monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus',
                        'September', 'Oktober', 'November', 'Desember'
                    ],
                    firstDay: 1
                },
                opens: 'left',
                drops: 'auto'
            });

            // Handle apply daterange
            $('#dateRangeFilter').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('DD/MM/YYYY') + ' - ' + picker.endDate.format(
                    'DD/MM/YYYY'));
                startDate = picker.startDate.format('YYYY-MM-DD');
                endDate = picker.endDate.format('YYYY-MM-DD');
                $('#clearDateRangeFilter').show();
                applyFilters();
                updateSummary();
            });

            // Handle cancel daterange
            $('#dateRangeFilter').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
                startDate = null;
                endDate = null;
                $('#clearDateRangeFilter').hide();
                applyFilters();
                updateSummary();
            });

            // Handle clear button
            $('#clearDateRangeFilter').on('click', function(e) {
                e.stopPropagation();
                $('#dateRangeFilter').val('');
                startDate = null;
                endDate = null;
                $(this).hide();
                applyFilters();
                updateSummary();
            });

            // Initialize DataTable
            const table = $('#tagihanTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.tagihan.data') }}",
                    type: 'GET'
                },
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'order_id',
                        name: 'order_id'
                    },
                    {
                        data: 'user_name',
                        name: 'user_name'
                    },
                    {
                        data: 'user_phone',
                        name: 'user_phone'
                    },
                    {
                        data: 'user_jenjang',
                        name: 'user_jenjang'
                    },
                    {
                        data: 'item_name',
                        name: 'item_name'
                    },
                    {
                        data: 'amount_formatted',
                        name: 'amount'
                    },
                    {
                        data: 'status_badge',
                        name: 'status'
                    },
                    {
                        data: 'created_at_formatted',
                        name: 'created_at'
                    },
                    {
                        data: 'settlement_time_formatted',
                        name: 'settlement_time'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    }
                ],
                order: [
                    [9, 'desc']
                ],
                language: {
                    processing: "Memuat data...",
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
                    infoFiltered: "(difilter dari _MAX_ total data)",
                    zeroRecords: "Tidak ada data yang ditemukan",
                    emptyTable: "Tidak ada data tersedia",
                    paginate: {
                        first: "Pertama",
                        last: "Terakhir",
                        next: "Selanjutnya",
                        previous: "Sebelumnya"
                    }
                }
            });


            // Item type filter functionality
            $('[data-kt-tagihan-table-filter="item-type"]').on('change', function() {
                applyFilters();
            });

            // Status filter functionality
            $('[data-kt-tagihan-table-filter="status"]').on('change', function() {
                applyFilters();
            });

            // Jenjang filter functionality
            @if (!isset($adminJenjangId) || !$adminJenjangId)
                $('[data-kt-tagihan-table-filter="jenjang"]').on('change', function() {
                    applyFilters();
                });
            @endif

            // Kategori filter functionality
            $('[data-kt-tagihan-table-filter="kategori"]').on('change', function() {
                applyFilters();
            });

            // Function to apply all filters
            function applyFilters() {
                const itemTypeValue = $('[data-kt-tagihan-table-filter="item-type"]').val();
                const statusValue = $('[data-kt-tagihan-table-filter="status"]').val();
                const jenjangValue = $('[data-kt-tagihan-table-filter="jenjang"]').val();
                const kategoriValue = $('[data-kt-tagihan-table-filter="kategori"]').val();

                // Build URL with filters
                let url = "{{ route('admin.tagihan.data') }}";
                const params = [];

                if (itemTypeValue) {
                    params.push('item_type_filter=' + itemTypeValue);
                }

                if (statusValue) {
                    params.push('status_filter=' + statusValue);
                }

                if (jenjangValue) {
                    params.push('jenjang_filter=' + jenjangValue);
                }

                if (kategoriValue) {
                    params.push('kategori_filter=' + kategoriValue);
                }

                if (startDate) {
                    params.push('start_date=' + startDate);
                }

                if (endDate) {
                    params.push('end_date=' + endDate);
                }

                if (params.length > 0) {
                    url += '?' + params.join('&');
                }

                // Update table with filters
                table.ajax.url(url).load();
            }

            // Clear all filters functionality
            function clearAllFilters() {
                $('[data-kt-tagihan-table-filter="item-type"]').val('');
                $('[data-kt-tagihan-table-filter="status"]').val('');
                @if (!isset($adminJenjangId) || !$adminJenjangId)
                    $('[data-kt-tagihan-table-filter="jenjang"]').val('');
                @endif
                $('[data-kt-tagihan-table-filter="kategori"]').val('');
                $('#dateRangeFilter').val('');
                startDate = null;
                endDate = null;
                $('#clearDateRangeFilter').hide();

                // Clear default search
                table.search('').draw();

                // Reset to original URL
                table.ajax.url("{{ route('admin.tagihan.data') }}").load();

                // Update summary
                updateSummary();
            }


            // Handle clear all filters
            $(document).on('click', '[data-kt-tagihan-table-filter="clear-all"]', function() {
                clearAllFilters();
            });

            // Select2 init for Siswa (server-side)
            function initUserSelect2() {
                if ($('#user_id').data('select2')) {
                    try {
                        $('#user_id').select2('destroy');
                    } catch (e) {
                        /* ignore */
                    }
                }
                $('#user_id').select2({
                    dropdownParent: $('#modal-tagihan .modal-content'),
                    minimumInputLength: 0,
                    allowClear: true,
                    placeholder: $('#user_id').data('placeholder') || 'Cari siswa...',
                    width: '100%',
                    ajax: {
                        url: "{{ route('admin.tagihan.users') }}",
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
                            if (response && response.success && response.results) {
                                return {
                                    results: response.results,
                                    pagination: response.pagination || {
                                        more: false
                                    }
                                };
                            }
                            return {
                                results: [],
                                pagination: {
                                    more: false
                                }
                            };
                        },
                        cache: true
                    },
                    language: {
                        inputTooShort: function() {
                            return 'Masukkan minimal 2 karakter untuk mencari';
                        },
                        searching: function() {
                            return 'Mencari...';
                        },
                        noResults: function() {
                            return 'Tidak ada siswa ditemukan';
                        },
                        loadingMore: function() {
                            return 'Memuat lebih banyak...';
                        }
                    }
                });
            }

            // Select2 init for Item Baya (server-side) per row
            function initItemSelect2($select) {
                if (!$select || !$select.length) return;
                if ($select.data('select2')) {
                    try {
                        $select.select2('destroy');
                    } catch (e) {
                        /* ignore */
                    }
                }
                $select.select2({
                    dropdownParent: $('#modal-tagihan .modal-content'),
                    minimumInputLength: 0,
                    allowClear: true,
                    placeholder: $select.data('placeholder') || 'Cari item...',
                    width: '100%',
                    ajax: {
                        url: "{{ route('admin.tagihan.bayaItems') }}",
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
                            if (response && response.success && response.results) {
                                return {
                                    results: response.results,
                                    pagination: response.pagination || {
                                        more: false
                                    }
                                };
                            }
                            return {
                                results: [],
                                pagination: {
                                    more: false
                                }
                            };
                        },
                        cache: true
                    },
                    language: {
                        searching: function() {
                            return 'Mencari...';
                        },
                        noResults: function() {
                            return 'Tidak ada item ditemukan';
                        },
                        loadingMore: function() {
                            return 'Memuat lebih banyak...';
                        }
                    }
                });
            }

            // Reset form and item rows to single empty row (no Select2 init here; init on modal shown)
            function resetForm() {
                if ($('#user_id').data('select2')) {
                    try {
                        $('#user_id').select2('destroy');
                    } catch (e) {
                        /* ignore */
                    }
                }
                $('#tagihan-items-tbody').find('.tagihan-item-select').each(function() {
                    if ($(this).data('select2')) {
                        try {
                            $(this).select2('destroy');
                        } catch (e) {
                            /* ignore */
                        }
                    }
                });
                $('#tagihanForm')[0].reset();
                $('#tagihanModalTitle').text('Tambah Tagihan');
                isEdit = false;
                tagihanId = null;
                const tbody = $('#tagihan-items-tbody');
                const firstRow = tbody.find('tr.tagihan-item-row').first();
                const newRow = firstRow.clone();
                newRow.find('.tagihan-item-select').empty().append('<option value="">Pilih Item</option>');
                newRow.find('.tagihan-item-amount').val('');
                tbody.empty().append(newRow);
            }

            // Tambah baris item tagihan
            $('#btn-add-item-row').on('click', function() {
                const tbody = $('#tagihan-items-tbody');
                const firstRow = tbody.find('tr.tagihan-item-row').first();
                const newRow = firstRow.clone();
                newRow.find('.tagihan-item-select').removeClass('select2-hidden-accessible').next(
                    '.select2').remove();
                newRow.find('.tagihan-item-select').empty();
                newRow.find('.tagihan-item-amount').val('');
                tbody.append(newRow);
                initItemSelect2(newRow.find('.tagihan-item-select'));
                initItemSelect2(firstRow.find('.tagihan-item-select'));
            });

            // Hapus baris item (min 1 baris)
            $(document).on('click', '.btn-remove-item', function() {
                const tbody = $('#tagihan-items-tbody');
                if (tbody.find('tr.tagihan-item-row').length <= 1) return;
                $(this).closest('tr').remove();
            });

            // Modal hidden: reset and destroy Select2
            $('#modal-tagihan').on('hidden.bs.modal', function() {
                resetForm();
            });

            // Modal shown: init Select2 for Siswa and every Item row; avoid aria-hidden on root (a11y)
            $('#modal-tagihan').on('shown.bs.modal', function() {
                var root = document.getElementById('kt_app_root');
                if (root && root.getAttribute('aria-hidden') === 'true') {
                    root.removeAttribute('aria-hidden');
                }
                initUserSelect2();
                $('#tagihan-items-tbody').find('.tagihan-item-select').each(function() {
                    initItemSelect2($(this));
                });
                if (isEdit && tagihanId) {
                    $('#status').trigger('change');
                }
            });

            // Handle form submit
            $('#tagihanForm').on('submit', function(e) {
                e.preventDefault();

                const submitBtn = $(this).find('button[type="submit"]');
                const indicator = submitBtn.find('.indicator-label');
                const progress = submitBtn.find('.indicator-progress');

                const items = [];
                $('#tagihan-items-tbody tr.tagihan-item-row').each(function() {
                    const $row = $(this);
                    const $sel = $row.find('.tagihan-item-select');
                    const itemId = $sel.val();
                    const amount = parseInt($row.find('.tagihan-item-amount').val(), 10) || 0;
                    if (itemId && amount > 0) {
                        const $selected = $sel.find('option:selected');
                        const itemName = ($selected.length && $selected.text().trim()) ? $selected.text().trim() : ('Item #' + itemId);
                        items.push({
                            item_id: itemId,
                            item_name: itemName,
                            amount: amount
                        });
                    }
                });

                if (items.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Data tidak lengkap',
                        text: 'Pilih minimal satu item dan isi nominal yang valid.'
                    });
                    return;
                }

                if (!$('#user_id').val()) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Data tidak lengkap',
                        text: 'Pilih siswa terlebih dahulu.'
                    });
                    return;
                }

                if (!$('#status').val()) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Data tidak lengkap',
                        text: 'Pilih status terlebih dahulu.'
                    });
                    return;
                }

                submitBtn.attr('data-kt-indicator', 'on');
                indicator.addClass('d-none');
                progress.removeClass('d-none');

                const url = isEdit ?
                    `{{ route('admin.tagihan.update', '') }}/${tagihanId}` :
                    "{{ route('admin.tagihan.store') }}";
                const method = 'POST';
                let ajaxData;
                let contentType = false;
                let processData = false;
                if (isEdit) {
                    ajaxData = new FormData();
                    ajaxData.append('_token', $('meta[name="csrf-token"]').attr('content'));
                    ajaxData.append('_method', 'PUT');
                    ajaxData.append('user_id', $('#user_id').val());
                    ajaxData.append('status', $('#status').val());
                    ajaxData.append('amount', items[0].amount);
                    ajaxData.append('item_type', 'manual');
                    ajaxData.append('item_name', items[0].item_name);
                    ajaxData.append('item_id', items[0].item_id);
                } else {
                    ajaxData = new FormData();
                    ajaxData.append('_token', $('meta[name="csrf-token"]').attr('content'));
                    ajaxData.append('user_id', $('#user_id').val());
                    ajaxData.append('status', $('#status').val());
                    items.forEach(function(it, i) {
                        ajaxData.append('items[' + i + '][item_id]', it.item_id);
                        ajaxData.append('items[' + i + '][item_name]', it.item_name);
                        ajaxData.append('items[' + i + '][amount]', it.amount);
                    });
                }

                $.ajax({
                    url: url,
                    type: method,
                    data: ajaxData,
                    processData: processData,
                    contentType: contentType,
                    dataType: 'json',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    success: function(response) {
                        if (response.status === 'success') {
                            $('#modal-tagihan').modal('hide');
                            table.ajax.reload();
                            updateSummary();
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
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
                        let errorMessage = 'Terjadi kesalahan!';

                        if (xhr.status === 419) {
                            errorMessage =
                                'Session expired. Please refresh the page and try again.';
                            setTimeout(() => {
                                location.reload();
                            }, 2000);
                        } else if (response && response.message) {
                            errorMessage = response.message;
                        } else if (response && response.errors) {
                            const errors = Object.values(response.errors).flat();
                            errorMessage = errors.join('<br>');
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            html: errorMessage
                        });
                    },
                    complete: function() {
                        // Hide loading state
                        submitBtn.removeAttr('data-kt-indicator');
                        indicator.removeClass('d-none');
                        progress.addClass('d-none');
                    }
                });
            });

            // Handle preview button click
            $(document).on('click', '.preview-tagihan', function() {
                tagihanId = $(this).data('id');

                $.get(`{{ route('admin.tagihan.show', '') }}/${tagihanId}`)
                    .done(function(response) {
                        if (response.status === 'success') {
                            const data = response.data;

                            // Populate preview modal with data
                            $('#preview-order-id').text(data.order_id || '-');

                            // Format status with badge
                            let statusText = data.status;
                            let statusBadge = '';
                            if (data.status === 'paid' || data.status === 'settlement') {
                                statusText = 'Lunas';
                                statusBadge = '<span class="badge badge-success">Lunas</span>';
                            } else if (data.status === 'pending') {
                                statusBadge = '<span class="badge badge-warning">Pending</span>';
                            } else if (data.status === 'failed') {
                                statusBadge = '<span class="badge badge-danger">Failed</span>';
                            } else if (data.status === 'expired') {
                                statusBadge = '<span class="badge badge-secondary">Expired</span>';
                            } else {
                                statusBadge = '<span class="badge badge-info">' + data.status +
                                    '</span>';
                            }
                            $('#preview-status').html(statusBadge);

                            $('#preview-user-name').text(data.user ? data.user.full_name : '-');
                            $('#preview-user-phone').text(data.user ? data.user.phone : '-');
                            $('#preview-item-type').text(data.item_type || '-');
                            $('#preview-item-name').text(data.item_name || '-');
                            $('#preview-amount').text('Rp ' + (data.amount ? data.amount.toLocaleString(
                                'id-ID') : '0'));
                            $('#preview-item-id').text(data.item_id || '-');
                            $('#preview-created-at').text(data.formatted_created_at || '-');
                            $('#preview-updated-at').text(data.formatted_updated_at || '-');

                            // Show settlement info if available
                            if (data.settlement_time || data.last_webhook_at) {
                                $('#preview-settlement-info').show();
                                $('#preview-settlement-time').text(data.formatted_settlement_time ||
                                    '-');
                                $('#preview-last-webhook').text(data.formatted_last_webhook_at || '-');
                            } else {
                                $('#preview-settlement-info').hide();
                            }

                            // Rincian Daftar Ulang: hanya untuk tagihan item_type = term dengan rincian
                            const rincian = data.rincian || [];
                            const isTermWithRincian = data.item_type === 'term' && Array.isArray(
                                rincian) && rincian.length > 0;
                            if (isTermWithRincian) {
                                $('#preview-rincian-separator').show();
                                $('#preview-rincian-section').show();
                                const tbody = $('#preview-rincian-tbody');
                                tbody.empty();
                                let sumTotal = 0;
                                rincian.forEach(function(item, index) {
                                    const amount = item.amount ?? 0;
                                    sumTotal += amount;
                                    const name = item.name || '-';
                                    const formatted = 'Rp ' + (amount).toLocaleString('id-ID');
                                    tbody.append('<tr><td>' + (index + 1) + '</td><td>' + name +
                                        '</td><td class="text-end">' + formatted +
                                        '</td></tr>');
                                });
                                const displayTotal = (data.term_total != null && data.term_total !==
                                    '') ? data.term_total : sumTotal;
                                $('#preview-rincian-total').text('Rp ' + (displayTotal).toLocaleString(
                                    'id-ID'));
                            } else {
                                $('#preview-rincian-separator').hide();
                                $('#preview-rincian-section').hide();
                                $('#preview-rincian-tbody').empty();
                            }

                            $('#modal-preview').modal('show');
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message || 'Gagal memuat data tagihan'
                            });
                        }
                    })
                    .fail(function(xhr, status, error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Gagal memuat data tagihan: ' + error
                        });
                    });
            });

            // Handle edit button click (single tagihan - isi satu baris item)
            $(document).on('click', '.edit-tagihan', function() {
                tagihanId = $(this).data('id');
                isEdit = true;

                $.get(`{{ route('admin.tagihan.show', '') }}/${tagihanId}`)
                    .done(function(response) {
                        if (response.status === 'success') {
                            const data = response.data;

                            const userText = data.user ? (data.user.full_name + (data.user.phone ?
                                ' - ' + data.user.phone : '')) : ('User #' + data.user_id);
                            $('#user_id').empty().append($('<option></option>').val(data.user_id).attr(
                                'selected', true).text(userText));
                            $('#status').val(data.status);

                            const tbody = $('#tagihan-items-tbody');
                            tbody.find('.tagihan-item-select').each(function() {
                                if ($(this).data('select2')) {
                                    try {
                                        $(this).select2('destroy');
                                    } catch (e) {
                                        /* ignore */
                                    }
                                }
                            });
                            const firstRow = tbody.find('tr.tagihan-item-row').first().clone();
                            const itemName = data.item_name || ('Item #' + (data.item_id || ''));
                            firstRow.find('.tagihan-item-select').empty().append($('<option></option>')
                                .val(data.item_id || '').attr('selected', true).text(itemName));
                            firstRow.find('.tagihan-item-amount').val(data.amount || '');
                            tbody.empty().append(firstRow);

                            $('#tagihanModalTitle').text('Edit Tagihan');
                            $('#modal-tagihan').modal('show');
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message || 'Gagal memuat data tagihan'
                            });
                        }
                    })
                    .fail(function(xhr, status, error) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Gagal memuat data tagihan: ' + error
                        });
                    });
            });

            // Handle delete button click
            $(document).on('click', '.delete-tagihan', function() {
                tagihanId = $(this).data('id');
                $('#modal-delete').modal('show');
            });

            // Handle confirm delete
            $('#confirmDelete').on('click', function() {
                const deleteBtn = $(this);
                const indicator = deleteBtn.find('.indicator-label');
                const progress = deleteBtn.find('.indicator-progress');

                // Show loading state
                deleteBtn.attr('data-kt-indicator', 'on');
                indicator.addClass('d-none');
                progress.removeClass('d-none');

                $.ajax({
                    url: `{{ route('admin.tagihan.destroy', '') }}/${tagihanId}`,
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    success: function(response) {
                        if (response.status === 'success') {
                            $('#modal-delete').modal('hide');
                            table.ajax.reload();
                            updateSummary(); // Update summary cards
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false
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
                        let errorMessage = 'Terjadi kesalahan!';

                        if (xhr.status === 419) {
                            errorMessage =
                                'Session expired. Please refresh the page and try again.';
                            setTimeout(() => {
                                location.reload();
                            }, 2000);
                        } else if (response && response.message) {
                            errorMessage = response.message;
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: errorMessage
                        });
                    },
                    complete: function() {
                        // Hide loading state
                        deleteBtn.removeAttr('data-kt-indicator');
                        indicator.removeClass('d-none');
                        progress.addClass('d-none');
                    }
                });
            });
        });
    </script>
@endpush
