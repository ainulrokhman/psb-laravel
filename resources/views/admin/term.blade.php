@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Daftar Ulang</h3>
                    </div>

                    <div class="card-body">
                        <!-- Filter Section -->
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="mb-0">Filter Data Daftar Ulang</h5>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                            data-kt-term-table-filter="clear-all">
                                            <i class="fas fa-redo me-1"></i> Reset Filter
                                        </button>
                                        <button type="button" class="btn btn-sm btn-primary" id="btn-generate-tagihan">
                                            <i class="fas fa-plus me-1"></i>
                                            Generate Tagihan
                                        </button>
                                    </div>
                                </div>
                                @if (!isset($adminJenjangId) || !$adminJenjangId)
                                    <div class="card">
                                        <div class="card-body">
                                            <div class="row g-3">
                                                <div class="col-md-12">
                                                    <label class="form-label">Jenjang</label>
                                                    <select class="form-select form-select-sm"
                                                        data-kt-term-table-filter="jenjang">
                                                        <option value="">Semua Jenjang</option>
                                                        @foreach ($jenjangs as $jenjang)
                                                            <option value="{{ $jenjang->id }}">{{ $jenjang->jenjang }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Table Section -->
                        <div class="table-responsive">
                            <table id="termTable" class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th width="20%">Nama User</th>
                                        <th width="15%">Telepon</th>
                                        <th width="15%">Jenjang</th>
                                        <th width="15%">Total</th>
                                        <th width="10%">Jumlah Item</th>
                                        <th width="15%">Tanggal</th>
                                        <th width="10%" class="text-center">Aksi</th>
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

    <!-- Modal Preview Term -->
    <div class="modal fade" tabindex="-1" id="modal-preview">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Preview Daftar Ulang</h2>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                </div>
                <div class="modal-body">
                    {{-- Section 1: Info Siswa --}}
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="fw-bold text-gray-500 fs-7 mb-1">Nama Siswa</div>
                            <div class="fw-semibold fs-6" id="preview-user-name">-</div>
                        </div>
                        <div class="col-md-4">
                            <div class="fw-bold text-gray-500 fs-7 mb-1">Jenjang</div>
                            <div class="fw-semibold fs-6" id="preview-user-jenjang">-</div>
                        </div>
                        <div class="col-md-4">
                            <div class="fw-bold text-gray-500 fs-7 mb-1">Telepon</div>
                            <div class="fw-semibold fs-6" id="preview-user-phone">-</div>
                        </div>
                    </div>

                    {{-- Section 2: Ringkasan Keuangan --}}
                    <div class="row g-3 mb-5" id="preview-summary-section">
                        <div class="col-md-4">
                            <div class="rounded border border-gray-200 p-4 text-center">
                                <div class="fw-bold text-gray-500 fs-7 mb-1">Total Biaya</div>
                                <div class="fw-bold text-gray-900 fs-5" id="preview-total">-</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="rounded border border-success-subtle p-4 text-center">
                                <div class="fw-bold text-gray-500 fs-7 mb-1">Sudah Dibayar</div>
                                <div class="fw-bold text-success fs-5" id="preview-paid-amount">Rp 0</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="rounded border border-warning-subtle p-4 text-center" id="preview-outstanding-box">
                                <div class="fw-bold text-gray-500 fs-7 mb-1">Sisa Cicilan</div>
                                <div class="fw-bold text-warning fs-5" id="preview-outstanding-amount">Rp 0</div>
                            </div>
                        </div>
                    </div>

                    {{-- Section 3: Tabel Rincian --}}
                    <div class="mb-4">
                        <div class="fw-bold text-gray-600 mb-2">📝 Rincian Biaya</div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" width="40">No</th>
                                        <th class="text-start">Uraian</th>
                                        <th class="text-end" width="140">Nominal Asli</th>
                                        <th class="text-end" width="140">Ditagihkan</th>
                                        <th class="text-center" width="80">Ket</th>
                                        <th class="text-center" width="60">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="preview-rincian-body">
                                    <tr><td colspan="6" class="text-center py-5 text-muted">Loading...</td></tr>
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td colspan="3" class="text-end py-3">Total Tagihan</td>
                                        <td class="text-end py-3 text-primary" id="preview-rincian-total">-</td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="text-muted fs-8 mt-2">
                            🔄 = Cicilan (sisa ditagihkan nanti) &nbsp; 🎁 = Keringanan (sisa tidak perlu dibayar)
                        </div>
                    </div>

                    {{-- Section 3.5: Riwayat Tagihan & Pembayaran --}}
                    <div class="mb-4">
                        <div class="fw-bold text-gray-600 mb-2">🧾 Riwayat Tagihan & Pembayaran</div>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" width="40">No</th>
                                        <th class="text-start">Order ID</th>
                                        <th class="text-start">Tanggal</th>
                                        <th class="text-end">Nominal</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="preview-tagihan-history-body">
                                    <tr><td colspan="5" class="text-center py-5 text-muted">Loading...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Section 4: Aksi Kontekstual --}}
                    <div class="separator separator-dashed my-4"></div>
                    <div id="preview-action-section">
                        <div class="fw-bold text-gray-600 mb-3">⚡ Aksi</div>
                        <div class="d-flex flex-wrap gap-2" id="preview-action-buttons">
                            {{-- Diisi oleh JS --}}
                        </div>
                        <div id="preview-action-info" class="mt-2"></div>

                        {{-- Form Tambah Sisa Cicilan Manual (hanya untuk term yang sudah lunas) --}}
                        <div id="set-outstanding-form-section" class="d-none mt-4">
                            <div class="separator separator-dashed mb-3"></div>
                            <div class="fw-bold text-gray-600 mb-2">✏️ Tambah Sisa Cicilan (Tagihan Sudah Lunas)</div>
                            <div class="notice d-flex bg-light-warning rounded border-warning border border-dashed p-3 mb-3">
                                <i class="ki-outline ki-information-5 fs-3 text-warning me-2 mt-1"></i>
                                <div class="fs-8 text-gray-700">Gunakan ini jika ada kekurangan cicilan yang belum tercatat sebelumnya.</div>
                            </div>
                            <div class="d-flex gap-2 align-items-end">
                                <div class="flex-grow-1">
                                    <label class="form-label fw-semibold fs-8 text-gray-600">Jumlah Sisa Cicilan (Rp)</label>
                                    <input type="text" class="form-control form-control-sm form-control-solid"
                                        id="manual-outstanding-input" placeholder="cth: 500000" />
                                </div>
                                <button type="button" class="btn btn-sm btn-warning btn-set-outstanding" id="btn-set-outstanding">
                                    Simpan Sisa
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="text-muted fs-8 me-auto" id="preview-timestamps"></div>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Nominal -->
    <div class="modal fade" tabindex="-1" id="modal-edit-nominal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="fw-bold">Edit Nominal Item</h2>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                </div>
                <form id="editNominalForm">
                    <div class="modal-body">
                        <div class="mb-4">
                            <label class="form-label fw-bold text-gray-600">Uraian</label>
                            <div class="fw-semibold fs-5" id="edit-item-name">-</div>
                        </div>
                        <div id="lunas-warning-section" class="d-none notice d-flex bg-light-warning rounded border-warning border border-dashed p-3 mb-4">
                            <i class="ki-outline ki-information-5 fs-2tx text-warning me-3"></i>
                            <div class="fs-7 text-gray-700">Karena Tagihan sudah <strong>Lunas</strong>, Anda hanya bisa mengubah <strong>Nominal Asli</strong>. Selisih akan otomatis masuk ke Tagihan Sisa.</div>
                        </div>
                        <div class="mb-4">
                            <label for="edit-original-amount" class="form-label required">Nominal Asli (Rp)</label>
                            <input type="text" class="form-control form-control-solid" id="edit-original-amount" name="original_amount" required />
                        </div>
                        <div class="mb-4">
                            <label for="edit-nominal" class="form-label required">Nominal yang Ditagihkan (Rp)</label>
                            <input type="text" class="form-control form-control-solid form-control-lg" id="edit-nominal"
                                name="nominal" placeholder="Masukkan nominal ditagihkan" required />
                            <div class="invalid-feedback" id="edit-nominal-error"></div>
                        </div>

                        {{-- Selisih info + pilihan -- hanya muncul jika ada selisih --}}
                        <div id="edit-selisih-section" class="d-none">
                            <div class="notice d-flex bg-light-warning rounded border-warning border border-dashed p-4 mb-4">
                                <i class="ki-outline ki-warning-2 fs-2tx text-warning me-3"></i>
                                <div>
                                    <div class="fw-bold text-gray-700 mb-1">Selisih Kekurangan</div>
                                    <div class="fs-4 fw-bold text-warning" id="edit-selisih-display">Rp 0</div>
                                </div>
                            </div>
                            <div class="mb-2" id="edit-selisih-options">
                                <label class="form-label fw-bold text-gray-700">Selisih tersebut akan:</label>
                                <div class="d-flex flex-column gap-3 mt-2">
                                    <label class="d-flex align-items-center cursor-pointer">
                                        <input class="form-check-input me-3" type="radio" name="charge_remaining"
                                            id="cr-cicilan" value="1" />
                                        <span>
                                            <span class="fw-bold text-gray-800">🔄 Ditagihkan nanti (Cicilan)</span><br>
                                            <span class="text-muted fs-8">Sisa akan masuk ke tagihan cicilan berikutnya</span>
                                        </span>
                                    </label>
                                    <label class="d-flex align-items-center cursor-pointer">
                                        <input class="form-check-input me-3" type="radio" name="charge_remaining"
                                            id="cr-keringanan" value="0" />
                                        <span>
                                            <span class="fw-bold text-gray-800">🎁 Tidak perlu dibayar (Keringanan)</span><br>
                                            <span class="text-muted fs-8">Sisa dianggap lunas, tidak ditagihkan lagi</span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                            <div id="edit-selisih-lunas-info" class="d-none mt-2 fw-bold text-success">
                                Selisih ini akan otomatis ditagihkan ke tagihan cicilan berikutnya.
                            </div>
                        </div>

                        <input type="hidden" id="edit-term-id" name="term_id" />
                        <input type="hidden" id="edit-item-index" name="item_index" />
                        <input type="hidden" id="edit-original-amount" name="original_amount" />
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="indicator-label">Simpan Perubahan</span>
                            <span class="indicator-progress">Mohon tunggu...
                                <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Delete Tagihan -->
    <div class="modal fade" tabindex="-1" id="modal-delete-tagihan">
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
                        <p class="text-gray-600">Tindakan ini tidak dapat dibatalkan. Data keuangan, tagihan dan data
                            daftar ulang akan dihapus
                            secara permanen.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteTagihan">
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
            let termId = null;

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

            // Initialize DataTable
            const table = $('#termTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.term.data') }}",
                    type: 'GET'
                },
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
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
                        data: 'total_formatted',
                        name: 'total'
                    },
                    {
                        data: 'rincian_count',
                        name: 'rincian_count'
                    },
                    {
                        data: 'created_at_formatted',
                        name: 'created_at'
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
                    [6, 'desc']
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

            // Jenjang filter functionality
            @if (!isset($adminJenjangId) || !$adminJenjangId)
                $('[data-kt-term-table-filter="jenjang"]').on('change', function() {
                    applyFilters();
                });
            @endif

            // Function to apply all filters
            function applyFilters() {
                @if (!isset($adminJenjangId) || !$adminJenjangId)
                    const jenjangValue = $('[data-kt-term-table-filter="jenjang"]').val();
                @endif

                // Build URL with filters
                let url = "{{ route('admin.term.data') }}";
                const params = [];

                @if (!isset($adminJenjangId) || !$adminJenjangId)
                    if (jenjangValue) {
                        params.push('jenjang_filter=' + jenjangValue);
                    }
                @endif

                if (params.length > 0) {
                    url += '?' + params.join('&');
                }

                // Update table with filters
                table.ajax.url(url).load();
            }

            // Clear all filters functionality
            function clearAllFilters() {
                @if (!isset($adminJenjangId) || !$adminJenjangId)
                    $('[data-kt-term-table-filter="jenjang"]').val('');
                @endif

                // Clear default search
                table.search('').draw();

                // Reset to original URL
                table.ajax.url("{{ route('admin.term.data') }}").load();
            }

            // Handle clear all filters
            $(document).on('click', '[data-kt-term-table-filter="clear-all"]', function() {
                clearAllFilters();
            });

            // ===== PREVIEW TERM =====
            function loadPreview(id) {
                termId = id;
                $.ajax({
                    url: `{{ route('admin.term.show', '') }}/${termId}`,
                    type: 'GET',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'X-Requested-With': 'XMLHttpRequest' },
                    success: function(response) {
                        if (response.status !== 'success') {
                            Swal.fire({ icon: 'error', title: 'Error!', text: response.message || 'Gagal memuat data' }); return;
                        }
                        const data = response.data;
                        const isTagihanPaid    = data.is_tagihan_paid || false;
                        const tagihanStatus    = data.tagihan_status || null;
                        const outstandingAmt   = parseInt(data.outstanding_amount || 0);
                        const paidAmt          = parseInt(data.paid_amount || 0);

                        // Info siswa
                        $('#preview-user-name').text(data.user ? data.user.full_name : '-');
                        $('#preview-user-phone').text(data.user ? data.user.phone : '-');
                        $('#preview-user-jenjang').text(data.user && data.user.jenjang ? data.user.jenjang.jenjang : '-');
                        $('#preview-total').text('Rp ' + parseInt(data.grand_total || data.total || 0).toLocaleString('id-ID'));
                        $('#preview-paid-amount').text('Rp ' + paidAmt.toLocaleString('id-ID'));
                        $('#preview-outstanding-amount').text('Rp ' + outstandingAmt.toLocaleString('id-ID'));
                        $('#preview-timestamps').text('Dibuat: ' + (data.formatted_created_at || '-') + ' | Diupdate: ' + (data.formatted_updated_at || '-'));

                        // Rincian table
                        const rincian = data.rincian || [];
                        const rincianBody = $('#preview-rincian-body');
                        rincianBody.empty();

                        const fmt = n => 'Rp ' + parseInt(n || 0).toLocaleString('id-ID');

                        if (rincian.length > 0) {
                            rincian.forEach(function(item, index) {
                                const origAmt       = parseInt(item.original_amount ?? item.amount ?? 0);
                                const curAmt        = parseInt(item.amount ?? 0);
                                const hasReduction  = origAmt > curAmt;
                                const cr            = item.charge_remaining;
                                let ketBadge        = '';
                                if (hasReduction) {
                                    ketBadge = cr === true  ? '<span title="Cicilan: sisa ditagihkan nanti">🔄</span>' :
                                               cr === false ? '<span title="Keringanan: sisa tidak ditagihkan">🎁</span>' : '';
                                }
                                const editBtn = `
                                    <button class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm edit-rincian-item"
                                        data-term-id="${termId}" data-item-index="${index}"
                                        data-item-name="${item.name || '-'}" data-item-amount="${curAmt}"
                                        data-item-original="${origAmt}" data-is-paid="${isTagihanPaid}" title="Edit Nominal">
                                        <i class="ki-duotone ki-pencil fs-3"><span class="path1"></span><span class="path2"></span></i>
                                    </button>`;

                                const amtDisplay = hasReduction
                                    ? `<span class="text-muted text-decoration-line-through me-1">${fmt(origAmt)}</span><br><span class="fw-bold text-dark">${fmt(curAmt)}</span>`
                                    : `<span class="fw-bold text-dark">${fmt(curAmt)}</span>`;

                                rincianBody.append(`<tr>
                                    <td class="text-center fw-bold text-gray-700">${index + 1}</td>
                                    <td class="text-start">${item.name || '-'}</td>
                                    <td class="text-end">${fmt(origAmt)}</td>
                                    <td class="text-end">${amtDisplay}</td>
                                    <td class="text-center">${ketBadge}</td>
                                    <td class="text-center">${editBtn}</td>
                                </tr>`);
                            });
                            $('#preview-rincian-total').text(fmt(data.total || 0));
                        } else {
                            rincianBody.append('<tr><td colspan="6" class="text-center py-5 text-muted">Tidak ada rincian</td></tr>');
                            $('#preview-rincian-total').text('Rp 0');
                        }

                        // Riwayat tagihan table
                        const tagihans = data.tagihans || [];
                        const tagihanBody = $('#preview-tagihan-history-body');
                        tagihanBody.empty();

                        if (tagihans.length > 0) {
                            tagihans.forEach(function(t, i) {
                                // format date safely
                                let dateStr = '-';
                                if (t.created_at) {
                                    const dateObj = new Date(t.created_at);
                                    if (!isNaN(dateObj)) {
                                        dateStr = dateObj.toLocaleDateString('id-ID') + ' ' + dateObj.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                                    }
                                }

                                // status badge
                                let badgeClass = 'badge-light-secondary';
                                let statusText = (t.status || '').toUpperCase();
                                if (t.status === 'paid' || t.status === 'settlement') { badgeClass = 'badge-light-success'; statusText = 'LUNAS'; }
                                else if (t.status === 'pending') { badgeClass = 'badge-light-warning'; statusText = 'PENDING'; }
                                else if (t.status === 'expire') { badgeClass = 'badge-light-danger'; statusText = 'EXPIRED'; }
                                else if (t.status === 'cancel') { badgeClass = 'badge-light-danger'; statusText = 'DIBATALKAN'; }

                                tagihanBody.append(`<tr>
                                    <td class="text-center fw-bold text-gray-700">${i + 1}</td>
                                    <td class="text-start">${t.order_id || '-'}</td>
                                    <td class="text-start">${dateStr}</td>
                                    <td class="text-end fw-bold">${fmt(t.amount)}</td>
                                    <td class="text-center"><span class="badge ${badgeClass}">${statusText}</span></td>
                                </tr>`);
                            });
                        } else {
                            tagihanBody.append('<tr><td colspan="5" class="text-center py-5 text-muted">Belum ada riwayat tagihan</td></tr>');
                        }

                        // Cek apakah sudah punya item SPP/INFAQ
                        const hasSpp   = rincian.some(i => i.group === 'SPP');
                        const hasInfaq = rincian.some(i => i.group === 'INFAQ');
                        const missingItems = !hasSpp || !hasInfaq;

                        // Tombol aksi kontekstual
                        const actionBtns  = $('#preview-action-buttons');
                        const actionInfo  = $('#preview-action-info');
                        actionBtns.empty(); actionInfo.empty();

                        // Tombol Sync SPP/Infaq
                        if (missingItems) {
                            const sppFmt = 'Rp ' + parseInt(data.spp_amount || 0).toLocaleString('id-ID');
                            const infaqFmt = 'Rp ' + parseInt(data.infaq_amount || 0).toLocaleString('id-ID');
                            actionBtns.append(`
                                <div class="d-flex flex-column gap-1">
                                    <button class="btn btn-light-info btn-sync-spp" data-term-id="${termId}">
                                        <i class="ki-outline ki-arrows-circle fs-4 me-2"></i>Sync SPP/Infaq
                                    </button>
                                    <div class="fs-8 text-muted text-center fw-bold">SPP: ${sppFmt} | Infaq: ${infaqFmt}</div>
                                </div>`);
                        }

                        // Tombol Generate Tagihan (belum ada tagihan sama sekali)
                        if (!tagihanStatus) {
                            actionBtns.append(`
                                <button class="btn btn-primary btn-generate-term" data-term-id="${termId}">
                                    <i class="ki-outline ki-dollar fs-4 me-2"></i>Generate Tagihan
                                </button>`);
                        }

                        // Tombol Generate Tagihan Sisa
                        if (outstandingAmt > 0 && paidAmt > 0 && tagihanStatus !== 'pending') {
                            actionBtns.append(`
                                <button class="btn btn-warning btn-generate-outstanding" data-term-id="${termId}" data-outstanding="${outstandingAmt}">
                                    <i class="ki-outline ki-dollar fs-4 me-2"></i>Generate Tagihan Sisa (Rp ${outstandingAmt.toLocaleString('id-ID')})
                                </button>`);
                        }

                        // Info jika ada tagihan pending
                        if (tagihanStatus === 'pending') {
                            actionInfo.html('<div class="alert alert-warning py-2 mb-0"><i class="ki-outline ki-information-5 me-2"></i>Ada tagihan <strong>pending</strong> — selesaikan dulu sebelum generate tagihan baru.</div>');
                        }

                        if (actionBtns.children().length === 0 && actionInfo.children().length === 0) {
                            actionInfo.html('<div class="text-muted fs-7">Tidak ada aksi yang tersedia.</div>');
                        }

                        // Tampilkan Form Set Outstanding Manual HANYA JIKA tagihan sudah lunas
                        if (isTagihanPaid) {
                            $('#set-outstanding-form-section').removeClass('d-none');
                            $('#manual-outstanding-input').val(''); // reset
                            $('#btn-set-outstanding').data('term-id', termId);
                        } else {
                            $('#set-outstanding-form-section').addClass('d-none');
                        }

                        $('#modal-preview').modal('show');
                    },
                    error: function(xhr, status, error) {
                        Swal.fire({ icon: 'error', title: 'Error!', text: 'Gagal memuat data: ' + error });
                    }
                });
            }

            $(document).on('click', '.preview-term', function() { loadPreview($(this).data('id')); });

            // ===== EDIT NOMINAL =====
            $(document).on('click', '.edit-rincian-item', function() {
                const $btn         = $(this);
                const tId          = $btn.data('term-id');
                const idx          = $btn.data('item-index');
                const name         = $btn.data('item-name');
                const curAmt       = parseInt($btn.data('item-amount') || 0);
                const origAmt      = parseInt($btn.data('item-original') || curAmt);
                const isPaid       = $btn.data('is-paid');

                $('#edit-term-id').val(tId);
                $('#edit-item-index').val(idx);
                $('#edit-item-name').text(name);
                $('#edit-original-amount').val(origAmt.toLocaleString('id-ID'));
                $('#edit-nominal').val(curAmt.toLocaleString('id-ID'));
                $('#edit-selisih-section').addClass('d-none');
                $('input[name="charge_remaining"]').prop('checked', false);

                if (isPaid) {
                    $('#edit-nominal').prop('readonly', true);
                    $('#lunas-warning-section').removeClass('d-none');
                } else {
                    $('#edit-nominal').prop('readonly', false);
                    $('#lunas-warning-section').addClass('d-none');
                }

                $('#modal-edit-nominal').modal('show');
            });

            // Update selisih real-time
            $('#edit-nominal, #edit-original-amount').on('input', function() {
                let raw = $(this).val().replace(/[^\d]/g, '');
                if (raw) { $(this).val(parseInt(raw).toLocaleString('id-ID')); }
                const origAmt  = parseInt($('#edit-original-amount').val().replace(/[^\d]/g, '') || 0);
                const newAmt   = parseInt($('#edit-nominal').val().replace(/[^\d]/g, '') || 0);
                const selisih  = origAmt - newAmt;
                const isPaid   = $('#edit-nominal').prop('readonly');

                if (selisih > 0) {
                    $('#edit-selisih-display').text('Rp ' + selisih.toLocaleString('id-ID'));
                    $('#edit-selisih-section').removeClass('d-none');

                    if (isPaid) {
                        $('#edit-selisih-options').addClass('d-none');
                        $('#edit-selisih-lunas-info').removeClass('d-none');
                    } else {
                        $('#edit-selisih-options').removeClass('d-none');
                        $('#edit-selisih-lunas-info').addClass('d-none');
                    }
                } else {
                    $('#edit-selisih-section').addClass('d-none');
                    $('input[name="charge_remaining"]').prop('checked', false);
                }
            });

            // Submit edit nominal
            $('#editNominalForm').on('submit', function(e) {
                e.preventDefault();
                const submitBtn = $(this).find('button[type="submit"]');
                submitBtn.attr('data-kt-indicator', 'on');

                const tId         = $('#edit-term-id').val();
                const rawNominal  = $('#edit-nominal').val().replace(/[^\d]/g, '');
                const rawOriginal = $('#edit-original-amount').val().replace(/[^\d]/g, '');
                const origAmt     = parseInt(rawOriginal || 0);
                const newAmt      = parseInt(rawNominal || 0);
                const hasSelisih  = origAmt > newAmt;
                const cr          = $('input[name="charge_remaining"]:checked').val();
                const isPaid      = $('#edit-nominal').prop('readonly');

                if (hasSelisih && !isPaid && cr === undefined) {
                    Swal.fire({ icon: 'warning', title: 'Pilihan Diperlukan', text: 'Silakan pilih apakah selisih akan ditagihkan nanti atau tidak.' });
                    submitBtn.removeAttr('data-kt-indicator'); return;
                }
                
                if (newAmt > origAmt) {
                    Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Nominal Ditagihkan tidak boleh melebihi Nominal Asli.' });
                    submitBtn.removeAttr('data-kt-indicator'); return;
                }

                const postData = { 
                    nominal: rawNominal, 
                    original_amount: rawOriginal,
                    item_index: $('#edit-item-index').val(), 
                    _token: $('meta[name="csrf-token"]').attr('content') 
                };
                if (hasSelisih && !isPaid) postData.charge_remaining = cr;

                $.post(`{{ route('admin.term.updateRincian', ':id') }}`.replace(':id', tId), postData)
                    .done(function(response) {
                        submitBtn.removeAttr('data-kt-indicator');
                        if (response.status === 'success') {
                            $('#modal-edit-nominal').modal('hide');
                            Swal.fire({ icon: 'success', title: 'Berhasil!', text: response.message, timer: 1500, showConfirmButton: false })
                                .then(() => loadPreview(tId));
                        } else {
                            Swal.fire({ icon: 'error', title: 'Error!', text: response.message });
                        }
                    })
                    .fail(function(xhr) {
                        submitBtn.removeAttr('data-kt-indicator');
                        const msg = xhr.responseJSON?.message || 'Terjadi kesalahan!';
                        Swal.fire({ icon: 'error', title: 'Error!', text: msg });
                    });
            });

            $('#modal-edit-nominal').on('hidden.bs.modal', function() {
                $('#editNominalForm')[0].reset();
                $('#edit-item-name').text('-');
                $('#edit-selisih-section').addClass('d-none');
            });

            // ===== SYNC SPP/INFAQ =====
            $(document).on('click', '.btn-sync-spp', function() {
                const tId = $(this).data('term-id');
                Swal.fire({ title: 'Sync SPP/Infaq?', text: 'Menambahkan item SPP dan Infaq ke rincian jika belum ada.', icon: 'question',
                    showCancelButton: true, confirmButtonText: 'Ya, Sync', cancelButtonText: 'Batal' })
                .then(result => {
                    if (!result.isConfirmed) return;
                    $.post(`{{ route('admin.term.syncSppInfaq', ':id') }}`.replace(':id', tId), { _token: $('meta[name="csrf-token"]').attr('content') })
                        .done(function(response) {
                            if (response.status === 'success') {
                                Swal.fire({ icon: 'success', title: 'Berhasil!', text: response.message, timer: 1500, showConfirmButton: false })
                                    .then(() => { table.ajax.reload(); loadPreview(tId); });
                            } else {
                                Swal.fire({ icon: response.status === 'info' ? 'info' : 'error', title: response.status === 'info' ? 'Info' : 'Error!', text: response.message });
                            }
                        })
                        .fail(function(xhr) { Swal.fire({ icon: 'error', title: 'Error!', text: xhr.responseJSON?.message || 'Terjadi kesalahan!' }); });
                });
            });

            // ===== GENERATE TAGIHAN SISA (OUTSTANDING) =====
            $(document).on('click', '.btn-generate-outstanding', function() {
                const tId         = $(this).data('term-id');
                const outstanding = parseInt($(this).data('outstanding') || 0);
                Swal.fire({ title: 'Generate Tagihan Sisa?',
                    html: `Akan dibuat tagihan cicilan sebesar <strong>Rp ${outstanding.toLocaleString('id-ID')}</strong>.`, icon: 'question',
                    showCancelButton: true, confirmButtonText: 'Ya, Generate', cancelButtonText: 'Batal' })
                .then(result => {
                    if (!result.isConfirmed) return;
                    $.post(`{{ route('admin.term.generateOutstanding', ':id') }}`.replace(':id', tId), { _token: $('meta[name="csrf-token"]').attr('content') })
                        .done(function(response) {
                            if (response.status === 'success') {
                                Swal.fire({ icon: 'success', title: 'Berhasil!', text: response.message, timer: 2000, showConfirmButton: false })
                                    .then(() => { table.ajax.reload(); loadPreview(tId); });
                            } else {
                                Swal.fire({ icon: 'error', title: 'Error!', text: response.message });
                            }
                        })
                        .fail(function(xhr) { Swal.fire({ icon: 'error', title: 'Error!', text: xhr.responseJSON?.message || 'Terjadi kesalahan!' }); });
                });
            });

            // ===== SET OUTSTANDING MANUAL =====
            $(document).on('click', '#btn-set-outstanding', function() {
                const tId = $(this).data('term-id');
                const val = $('#manual-outstanding-input').val() ? $('#manual-outstanding-input').val().replace(/[^0-9]/g, '') : '';
                
                if (!val || parseInt(val) < 1) {
                    Swal.fire({ icon: 'warning', title: 'Perhatian', text: 'Masukkan jumlah sisa cicilan valid (angka > 0)!' });
                    return;
                }

                Swal.fire({
                    title: 'Simpan Sisa Cicilan?',
                    html: `Sisa cicilan <strong>Rp ${parseInt(val).toLocaleString('id-ID')}</strong> akan ditambahkan.`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Simpan',
                    cancelButtonText: 'Batal'
                }).then(result => {
                    if (!result.isConfirmed) return;

                    const btn = $(this);
                    const origText = btn.html();
                    btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm align-middle"></span>');

                    $.post(`{{ route('admin.term.setOutstanding', ':id') }}`.replace(':id', tId), {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        outstanding_amount: val
                    })
                    .done(function(response) {
                        if (response.status === 'success') {
                            Swal.fire({ icon: 'success', title: 'Berhasil!', text: response.message, timer: 1500, showConfirmButton: false })
                                .then(() => { table.ajax.reload(); loadPreview(tId); });
                        } else {
                            Swal.fire({ icon: 'error', title: 'Error!', text: response.message });
                            btn.prop('disabled', false).html(origText);
                        }
                    })
                    .fail(function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Error!', text: xhr.responseJSON?.message || 'Terjadi kesalahan!' });
                        btn.prop('disabled', false).html(origText);
                    });
                });
            });

            // Handle delete tagihan button click
            let deleteTagihanId = null;
            let deleteTermId = null;

            $(document).on('click', '.delete-term-tagihan', function() {
                deleteTagihanId = $(this).data('id');
                deleteTermId = $(this).data('term-id');
                $('#modal-delete-tagihan').modal('show');
            });

            // Handle confirm delete tagihan
            $('#confirmDeleteTagihan').on('click', function() {
                const deleteBtn = $(this);
                const indicator = deleteBtn.find('.indicator-label');
                const progress = deleteBtn.find('.indicator-progress');

                // Show loading state
                deleteBtn.attr('data-kt-indicator', 'on');
                indicator.addClass('d-none');
                progress.removeClass('d-none');

                $.ajax({
                    url: `{{ route('admin.term.deleteTagihan', ':id') }}`.replace(':id',
                        deleteTermId),
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    success: function(response) {
                        if (response.status === 'success') {
                            $('#modal-delete-tagihan').modal('hide');
                            table.ajax.reload();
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
                        deleteBtn.removeAttr('data-kt-indicator');
                        indicator.removeClass('d-none');
                        progress.addClass('d-none');
                    }
                });
            });

            // Handle generate tagihan button click
            $('#btn-generate-tagihan').on('click', function() {
                const btn = $(this);
                const originalHtml = btn.html();

                // Show confirmation dialog
                Swal.fire({
                    title: 'Generate Tagihan?',
                    text: 'Apakah Anda yakin ingin generate tagihan untuk semua siswa yang sudah submit form keuangan dan belum memiliki tagihan daftar ulang?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Generate',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#009ef7',
                    cancelButtonColor: '#a1a5b7'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Show loading state
                        btn.prop('disabled', true);
                        btn.html(
                            '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...'
                        );

                        $.ajax({
                            url: "{{ route('admin.term.generateTagihan') }}",
                            type: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr(
                                    'content'),
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            success: function(response) {
                                if (response.status === 'success') {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Berhasil!',
                                        html: response.message,
                                        timer: 3000,
                                        showConfirmButton: false
                                    }).then(() => {
                                        // Reload table
                                        table.ajax.reload();
                                    });
                                } else if (response.status === 'info') {
                                    Swal.fire({
                                        icon: 'info',
                                        title: 'Info',
                                        text: response.message,
                                        confirmButtonText: 'OK'
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error!',
                                        text: response.message ||
                                            'Terjadi kesalahan'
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
                                    const errors = Object.values(response.errors)
                                        .flat();
                                    errorMessage = errors.join('<br>');
                                }

                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    html: errorMessage
                                });
                            },
                            complete: function() {
                                // Reset button state
                                btn.prop('disabled', false);
                                btn.html(originalHtml);
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
