@php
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
                    <div class="card-header border-0 pt-6">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label fw-bold fs-3 mb-1">Laporan Poin Seleksi</span>
                            <span class="text-muted mt-1 fw-semibold fs-7" id="jenjang_subtitle">Pilih jenjang untuk melihat rekap poin pendaftar</span>
                        </h3>
                    </div>

                    <div class="card-body py-4">
                        <!-- Filter Section -->
                        <div class="row mb-5 bg-light-primary rounded p-4">
                            @if (!$isAdminJenjang)
                                <div class="col-md-4">
                                    <label for="jenjangFilter" class="form-label fw-bold required">Filter Jenjang:</label>
                                    <select id="jenjangFilter" class="form-select form-select-solid">
                                        <option value="">-- Pilih Jenjang --</option>
                                        @foreach ($jenjangs as $jenjang)
                                            <option value="{{ $jenjang->id }}" data-name="{{ $jenjang->jenjang }}">{{ $jenjang->jenjang }}
                                                ({{ $jenjang->jenjangKategori ? $jenjang->jenjangKategori->kategori : 'N/A' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @else
                                <input type="hidden" id="jenjangFilter" value="{{ $adminJenjangId }}">
                            @endif

                            <div class="col-md-4">
                                <label for="kategoriFilter" class="form-label fw-bold">Filter Kategori (Opsional):</label>
                                <select id="kategoriFilter" class="form-select form-select-solid">
                                    <option value="">-- Semua Kategori --</option>
                                    @if(isset($kategoris))
                                        @foreach ($kategoris as $kat)
                                            <option value="{{ $kat->id }}">{{ $kat->kategori }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <div class="col-md-4 d-flex align-items-end gap-2">
                                <button class="btn btn-primary flex-grow-1" id="btn-load-data">
                                    <i class="ki-outline ki-magnifier"></i> Tampilkan
                                </button>
                                <button class="btn btn-success" id="btn-export-excel" disabled title="Tampilkan laporan dulu sebelum export">
                                    <i class="ki-outline ki-file-down"></i> Export Excel
                                </button>
                            </div>
                        </div>

                        <!-- Info/Empty State -->
                        <div id="empty-state" class="text-center py-10 {{ $isAdminJenjang ? 'd-none' : '' }}">
                            <img src="{{ asset('assets/media/svg/illustrations/easy/2.svg') }}" class="mw-100 mh-200px mb-5" alt=""/>
                            <h4>Silakan Pilih Jenjang Terlebih Dahulu</h4>
                            <p class="text-muted">Kolom poin akan menyesuaikan dengan parameter yang ditetapkan untuk tiap jenjang.</p>
                        </div>

                        <!-- Table Area -->
                        <div id="table-container" class="{{ !$isAdminJenjang ? 'd-none' : '' }}">
                            <div class="table-responsive">
                                <table id="tbl_laporan" class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                                    <thead>
                                        <tr class="fw-bold text-muted bg-light" id="table-header-row">
                                            <th>No</th>
                                            <th>No. Pendaftaran</th>
                                            <th>Nama Lengkap</th>
                                            <th>Kategori</th>
                                            <th>Total Poin</th>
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
    </div>

    <!-- Modal Input Poin Manual -->
    <div class="modal fade" id="modal-manual-point" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header py-3">
                    <h5 class="modal-title fs-6" id="modal-manual-point-title">Input Poin</h5>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal">
                        <span class="ki-outline ki-cross fs-1"></span>
                    </div>
                </div>
                <div class="modal-body pt-3 pb-4">
                    <input type="hidden" id="mp_student_id">
                    <input type="hidden" id="mp_category_id">
                    <input type="hidden" id="mp_category_type">
                    <input type="hidden" id="mp_jenjang_id">
                    <label class="form-label fw-bold fs-7 mb-2" id="mp_category_label">Nilai Poin:</label>
                    <input type="number" id="mp_point_select" class="form-control form-control-sm" placeholder="Masukkan nilai poin" min="0" value="0">
                    <div id="mp_current_info" class="mt-2 text-muted fs-8 d-none">
                        Poin saat ini: <strong id="mp_current_val">-</strong>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-light-warning d-none me-auto" id="btn-reset-override">
                        <i class="ki-outline ki-arrows-circle fs-7"></i> Kembalikan ke Otomatis
                    </button>
                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-sm btn-primary" id="btn-save-manual-point">
                        <span class="indicator-label">Simpan</span>
                        <span class="indicator-progress d-none">
                            <span class="spinner-border spinner-border-sm"></span>
                        </span>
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
        .cell-manual-editable {
            cursor: pointer;
            transition: background 0.15s;
        }
        .cell-manual-editable:hover {
            background: rgba(0, 122, 255, 0.06);
            border-radius: 6px;
        }
        .cell-manual-editable:hover .edit-icon {
            opacity: 1 !important;
        }

        /* Status badge toggle */
        .btn-seleksi-status {
            cursor: pointer;
            border: none;
            background: none;
            padding: 0;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            transition: transform 0.1s;
        }
        .btn-seleksi-status:active { transform: scale(0.93); }
        .btn-seleksi-status:disabled { opacity: 0.6; cursor: not-allowed; }
        .btn-seleksi-status .hint-text {
            font-size: 0.65rem;
            color: #a1a5b7;
            font-weight: 500;
        }

        /* Sticky columns */
        #tbl_laporan thead th.col-sticky,
        #tbl_laporan tbody td.col-sticky {
            position: sticky;
            background: #fff;
            z-index: 2;
        }
        #tbl_laporan thead th.col-sticky {
            background: #f5f8fa; /* match DataTables bg-light header */
            z-index: 3;
        }
        #tbl_laporan th.col-sticky-1, #tbl_laporan td.col-sticky-1 { left: 0;    min-width: 42px;  max-width: 42px; }
        #tbl_laporan th.col-sticky-2, #tbl_laporan td.col-sticky-2 { left: 42px;  min-width: 110px; max-width: 110px; }
        #tbl_laporan th.col-sticky-3, #tbl_laporan td.col-sticky-3 { left: 152px; min-width: 150px; max-width: 150px; }

        /* Shadow on the last sticky column for visual separation */
        #tbl_laporan th.col-sticky-3,
        #tbl_laporan td.col-sticky-3 {
            box-shadow: 3px 0 6px -2px rgba(0,0,0,0.12);
        }
    </style>

    <script type="text/javascript">
        $(document).ready(function() {
            let table = null;
            let allCategories = []; // Store full category+rules data
            let currentJenjangId = null; // Jenjang yang sedang ditampilkan

            @if($isAdminJenjang)
                loadData({{ $adminJenjangId }}, 'Jenjang Anda');
            @endif

            $('#btn-load-data').click(function() {
                let jenjangId = $('#jenjangFilter').val();
                let jenjangName = $('#jenjangFilter option:selected').data('name');
                let kategoriId = $('#kategoriFilter').val();
                if (!jenjangId) {
                    toastr.warning('Silakan pilih jenjang terlebih dahulu.');
                    return;
                }
                loadData(jenjangId, jenjangName, kategoriId);
            });

            function loadData(jenjangId, jenjangName, kategoriId = null) {
                currentJenjangId = jenjangId; // Simpan untuk dipakai handler lain
                $('#empty-state').addClass('d-none');
                $('#table-container').removeClass('d-none');

                if (jenjangName) {
                    $('#jenjang_subtitle').text('Menampilkan data laporan untuk jenjang: ' + jenjangName);
                }

                if (table) {
                    table.destroy();
                    $('#table-header-row').empty();
                }

                $.ajax({
                    url: '{{ route('admin.laporan-poin-seleksi.categories') }}',
                    type: 'GET',
                    data: { jenjang_id: jenjangId },
                    success: function(response) {
                        allCategories = response.categories;

                        // Build headers
                        let headerHtml = '<th class="col-sticky col-sticky-1">No</th><th class="col-sticky col-sticky-2">No. Pendaftaran</th><th class="col-sticky col-sticky-3">Nama Lengkap</th><th>Kategori</th>';

                        let columns = [
                            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false, className: 'col-sticky col-sticky-1' },
                            { data: 'nomor_pendaftaran', name: 'nomor_pendaftaran', searchable: true, className: 'col-sticky col-sticky-2' },
                            { data: 'full_name', name: 'full_name', searchable: true, className: 'col-sticky col-sticky-3' },
                            { data: 'kategori_siswa', name: 'kategori_siswa', orderable: false, searchable: false }
                        ];

                        allCategories.forEach(function(cat) {
                            const isManual = cat.calculation_type === 'manual_input';
                            const badge = isManual
                                ? ' <span class="badge badge-light-warning ms-1" style="font-size:0.65rem;">Manual</span>'
                                : '';
                            headerHtml += '<th>' + cat.name + badge + '</th>';

                            // Helper: render description — tampilkan link jika path file
                            function renderDescription(desc) {
                                if (!desc || desc === '-') return '<span class="text-muted">-</span>';

                                // Decode HTML entities (server mengembalikan &quot; dll.)
                                const txt = document.createElement('textarea');
                                txt.innerHTML = desc;
                                desc = txt.value;

                                // Ekstrak semua path biodata/* menggunakan regex
                                // Menangani: single string, JSON array, maupun gabungan ["p1"], ["p2"]
                                const matches = [];
                                const re = /biodata\/[^"'\]\s,]+/g;
                                let m;
                                while ((m = re.exec(desc)) !== null) {
                                    matches.push(m[0]);
                                }

                                if (matches.length > 0) {
                                    return matches.map(function(p, i) {
                                        const url = '/biodata/file?path=' + encodeURIComponent(p.trim());
                                        const label = matches.length > 1 ? 'File ' + (i + 1) : 'Lihat File';
                                        return '<a href="' + url + '" target="_blank" class="text-primary text-hover-underline me-2" onclick="event.stopPropagation()">' + label + ' <i class="ki-outline ki-eye fs-7"></i></a>';
                                    }).join('');
                                }

                                // Plain text
                                return '<span class="text-muted">' + desc + '</span>';
                            }

                            columns.push({
                                data: 'dynamic_points.cat_' + cat.id,
                                orderable: false,
                                searchable: false,
                                defaultContent: { point: 0, description: '-', is_manual_override: false },
                                render: function(data, type, row) {
                                    if (type !== 'display') {
                                        return data ? data.point : 0;
                                    }

                                    let pt   = data ? data.point : 0;
                                    let desc = data && data.description ? data.description : '-';
                                    let isOverride = data && data.is_manual_override ? true : false;

                                    // Badge "Diubah Manual" untuk kategori auto yang sudah diubah manual
                                    const overrideBadge = (!isManual && isOverride)
                                        ? ' <span class="badge badge-light-danger ms-1" style="font-size:0.6rem;"><i class="ki-outline ki-pencil fs-8"></i> Diubah Manual</span>'
                                        : '';

                                    if (isManual || true) { // Semua kategori bisa diedit
                                        const badgeClass = isManual ? 'badge-light-warning' : (isOverride ? 'badge-light-danger' : 'badge-light-info');
                                        return '<div class="cell-manual-editable d-flex align-items-start gap-1 px-2 py-1"' +
                                               '     data-student-id="' + row.id + '"' +
                                               '     data-category-id="' + cat.id + '"' +
                                               '     data-category-name="' + cat.name + '"' +
                                               '     data-category-type="' + cat.calculation_type + '"' +
                                               '     data-current-point="' + pt + '"' +
                                               '     data-is-override="' + (isOverride ? '1' : '0') + '">' +
                                               '  <div class="flex-grow-1 d-flex flex-column gap-1">' +
                                               '    <span class="badge ' + badgeClass + ' fw-bold">' + pt + ' Pts' + overrideBadge + '</span>' +
                                               '    <div class="fs-8 lh-1">' + renderDescription(desc) + '</div>' +
                                               '  </div>' +
                                               '  <i class="ki-outline ki-pencil fs-6 text-muted edit-icon flex-shrink-0 mt-1" style="opacity:0.3;pointer-events:none;"></i>' +
                                               '</div>';
                                    }
                                }
                            });
                        });

                        headerHtml += '<th>Total Poin</th><th>Status Seleksi</th>';
                        columns.push({
                            data: 'total_point',
                            name: 'total_point',
                            orderable: true,
                            render: function(data, type, row) {
                                let total = 0;
                                if (row.dynamic_points && typeof row.dynamic_points === 'object') {
                                    Object.values(row.dynamic_points).forEach(function(catData) {
                                        if (catData && typeof catData.point === 'number') {
                                            total += catData.point;
                                        }
                                    });
                                } else {
                                    total = data ?? 0;
                                }
                                return '<span class="badge badge-success fs-6 fw-bold">' + total + ' Pts</span>';
                            }
                        });

                        // ── Kolom Status Seleksi ──────────────────────────
                        columns.push({
                            data: 'seleksi_status',
                            orderable: false,
                            searchable: false,
                            render: function(data, type, row) {
                                if (type !== 'display') return data || '';

                                const status = data || null;
                                let badgeHtml, nextStatus, hint;

                                if (status === 'lolos') {
                                    badgeHtml = '<span class="badge badge-success fs-7 fw-bold px-4 py-2">'
                                        + '<i class="ki-outline ki-check-circle fs-5 me-1"></i>Lolos</span>';
                                    nextStatus = 'gagal';
                                    hint = 'Klik untuk ubah ke Gagal';
                                } else if (status === 'gagal') {
                                    badgeHtml = '<span class="badge badge-danger fs-7 fw-bold px-4 py-2">'
                                        + '<i class="ki-outline ki-cross-circle fs-5 me-1"></i>Gagal</span>';
                                    nextStatus = 'reset';
                                    hint = 'Klik untuk reset';
                                } else {
                                    badgeHtml = '<span class="badge badge-secondary fs-7 fw-bold px-4 py-2">'
                                        + '<i class="ki-outline ki-minus-circle fs-5 me-1"></i>&nbsp;—&nbsp;</span>';
                                    nextStatus = 'lolos';
                                    hint = 'Klik untuk tetapkan Lolos';
                                }

                                return '<button class="btn-seleksi-status" '
                                    + 'data-student-id="' + row.id + '" '
                                    + 'data-jenjang-id="' + jenjangId + '" '
                                    + 'data-next-status="' + nextStatus + '" '
                                    + 'title="' + hint + '">'
                                    + badgeHtml
                                    + '<span class="hint-text">' + hint + '</span>'
                                    + '</button>';
                            }
                        });

                        $('#table-header-row').html(headerHtml);

                        table = $('#tbl_laporan').DataTable({
                            processing: true,
                            serverSide: true,
                            ajax: {
                                url: '{{ route('admin.laporan-poin-seleksi.data') }}',
                                data: function(d) {
                                    d.jenjang_id = jenjangId;
                                    if (kategoriId) {
                                        d.kategori_id = kategoriId;
                                    }
                                }
                            },
                            columns: columns,
                            dom: 'frtip',
                            order: [[columns.length - 2, 'desc']]  // Default: sort by Total Poin DESC
                        });

                        enableExportButton(jenjangId, kategoriId);
                    },
                    error: function() {
                        toastr.error('Gagal mengambil parameter poin untuk jenjang tersebut.');
                    }
                });
            }

            // Aktifkan tombol export setelah data dimuat
            function enableExportButton(jId, kId) {
                $('#btn-export-excel')
                    .prop('disabled', false)
                    .attr('title', 'Export semua data ke Excel')
                    .off('click')
                    .on('click', function() {
                        let url = '{{ route('admin.laporan-poin-seleksi.export-excel') }}?jenjang_id=' + jId;
                        if (kId !== null && kId !== '') {
                            url += '&kategori_id=' + kId;
                        }
                        window.location.href = url;
                    });
            }

            // ─── Toggle Status Lolos/Gagal ────────────────────────────
            $('#tbl_laporan').on('click', '.btn-seleksi-status', function() {
                const btn        = $(this);
                const studentId  = btn.data('student-id');
                const jId        = btn.data('jenjang-id');
                const nextStatus = btn.data('next-status');

                btn.prop('disabled', true).find('.hint-text').text('Menyimpan...');

                $.ajax({
                    url: '{{ route('admin.laporan-poin-seleksi.status') }}',
                    type: 'POST',
                    data: {
                        _token:     '{{ csrf_token() }}',
                        student_id: studentId,
                        jenjang_id: jId,
                        status:     nextStatus
                    },
                    success: function(res) {
                        if (res.success) {
                            table.ajax.reload(null, false);
                        } else {
                            toastr.error('Gagal menyimpan status.');
                            btn.prop('disabled', false);
                        }
                    },
                    error: function() {
                        toastr.error('Terjadi kesalahan saat menyimpan status.');
                        btn.prop('disabled', false);
                    }
                });
            });

            // ─── Manual Point Inline Edit (semua kategori) ─────────────────────
            const modalMP = new bootstrap.Modal(document.getElementById('modal-manual-point'));

            // Delegated click on editable cells
            $('#tbl_laporan').on('click', '.cell-manual-editable', function() {
                const $cell      = $(this);
                const studentId  = $cell.data('student-id');
                const categoryId = $cell.data('category-id');
                const catName    = $cell.data('category-name');
                const catType    = $cell.data('category-type');
                const curPt      = $cell.data('current-point');
                const isOverride = $cell.data('is-override') == '1';
                const isManual   = catType === 'manual_input';

                const cat   = allCategories.find(c => c.id == categoryId);
                const rules = cat && cat.rules ? cat.rules : [];

                $('#mp_student_id').val(studentId);
                $('#mp_category_id').val(categoryId);
                $('#mp_category_type').val(catType);
                $('#mp_jenjang_id').val(currentJenjangId);
                $('#modal-manual-point-title').text('Ubah Poin: ' + catName);

                // Selalu gunakan number input untuk semua tipe kategori
                $('#mp_point_select').val(curPt);

                // Tampilkan info poin saat ini dan tombol Reset jika sudah di-override
                if (curPt >= 0) {
                    $('#mp_current_info').removeClass('d-none');
                    $('#mp_current_val').text(curPt + ' Pts');
                }

                if (!isManual && isOverride) {
                    $('#btn-reset-override').removeClass('d-none');
                } else {
                    $('#btn-reset-override').addClass('d-none');
                }

                modalMP.show();
            });

            // Save override point
            $('#btn-save-manual-point').click(function() {
                const studentId  = $('#mp_student_id').val();
                const categoryId = $('#mp_category_id').val();
                const catType    = $('#mp_category_type').val();
                const pointVal   = $('#mp_point_select').val();

                if (pointVal === '' || pointVal === null) {
                    toastr.warning('Pilih atau masukkan nilai poin terlebih dahulu.');
                    return;
                }

                const btn = $(this);
                btn.find('.indicator-label').addClass('d-none');
                btn.find('.indicator-progress').removeClass('d-none');
                btn.prop('disabled', true);

                $.ajax({
                    url: '{{ route('admin.laporan-poin-seleksi.override-point') }}',
                    type: 'POST',
                    data: {
                        _token:      '{{ csrf_token() }}',
                        student_id:  studentId,
                        category_id: categoryId,
                        point:       parseInt(pointVal)
                    },
                    success: function(res) {
                        if (res.success) {
                            toastr.success('Poin berhasil disimpan.');
                            modalMP.hide();
                            table.ajax.reload(null, false);
                        } else {
                            toastr.error('Gagal menyimpan poin.');
                        }
                    },
                    error: function() {
                        toastr.error('Terjadi kesalahan saat menyimpan poin.');
                    },
                    complete: function() {
                        btn.find('.indicator-label').removeClass('d-none');
                        btn.find('.indicator-progress').addClass('d-none');
                        btn.prop('disabled', false);
                    }
                });
            });

            // Kembalikan ke kalkulasi otomatis
            $('#btn-reset-override').on('click', function(e) {
                e.stopPropagation(); // Cegah bubbling ke save handler
                const studentId  = $('#mp_student_id').val();
                const categoryId = $('#mp_category_id').val();

                const btn = $(this);
                btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Memproses...');

                $.ajax({
                    url: '{{ route('admin.laporan-poin-seleksi.reset-override-point') }}',
                    type: 'POST',
                    data: {
                        _token:      '{{ csrf_token() }}',
                        student_id:  studentId,
                        category_id: categoryId,
                        jenjang_id:  $('#mp_jenjang_id').val(),
                    },
                    success: function(res) {
                        if (res.success) {
                            toastr.success('Poin dikembalikan ke kalkulasi otomatis. Nilai akan diperbarui saat evaluasi berikutnya.');
                            modalMP.hide();
                            table.ajax.reload(null, false);
                        } else {
                            toastr.error('Gagal mengembalikan poin ke otomatis.');
                        }
                    },
                    error: function() {
                        toastr.error('Terjadi kesalahan. Silakan coba lagi.');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html('<i class="ki-outline ki-arrows-circle fs-7"></i> Kembalikan ke Otomatis');
                    }
                });
            });

        });
    </script>
@endpush
