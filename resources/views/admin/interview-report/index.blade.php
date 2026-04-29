@extends('layouts.main')

@push('styles')
    <link href="{{ asset('assets/plugins/custom/datatables/datatables.bundle.css') }}" rel="stylesheet" type="text/css" />
@endpush

@section('content')
    <div class="d-flex flex-column flex-column-fluid">
        <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
            <div id="kt_app_toolbar_container" class="app-container container-fluid d-flex flex-stack">
                <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                    <h1 class="page-heading d-flex text-gray-900 fw-bold fs-3 flex-column justify-content-center my-0">
                        Laporan Wawancara
                    </h1>
                    <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('admin.dashboard') }}" class="text-muted text-hover-primary">Home</a>
                        </li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">Laporan</li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">Laporan Wawancara</li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="kt_app_content" class="app-content flex-column-fluid">
            <div id="kt_app_content_container" class="app-container container-fluid">
                <div class="card">
                    <div class="card-header border-0 pt-6">
                        <div class="card-title">
                            <div class="d-flex align-items-center">
                                <i class="ki-outline ki-file-added fs-2x text-primary me-3"></i>
                                <div>
                                    <h3 class="fw-bold text-gray-900 mb-1">Laporan Wawancara Siswa</h3>
                                    <p class="text-muted fs-7 mb-0">Laporan wawancara siswa per jenjang</p>
                                </div>
                            </div>
                        </div>
                        <div class="card-toolbar">
                            <button type="button" class="btn btn-primary" id="exportExcelBtn" disabled>
                                <i class="ki-outline ki-file-down fs-2 me-2"></i>
                                Export Excel
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        {{-- Filter Section --}}
                        <form id="filterForm" class="mb-7">
                            <div class="row g-4">
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold fs-6 text-gray-700">Pilih Jenjang:</label>
                                    <select class="form-select form-select-solid" id="jenjangFilter" name="jenjang_id"
                                        data-control="select2" data-placeholder="-- Pilih Jenjang --" required>
                                        <option value="">-- Pilih Jenjang --</option>
                                        @foreach ($jenjangs as $jenjang)
                                            <option value="{{ $jenjang->id }}"
                                                {{ $selectedJenjangId == $jenjang->id ? 'selected' : '' }}>
                                                {{ $jenjang->jenjang }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold fs-6 text-gray-700">Kategori:</label>
                                    <select class="form-select form-select-solid" id="kategoriFilter" name="kategori_id"
                                        data-control="select2" data-placeholder="Semua Kategori">
                                        <option value="">Semua Kategori</option>
                                        @foreach ($kategoris as $kategori)
                                            <option value="{{ $kategori->id }}"
                                                {{ $selectedKategoriId == $kategori->id ? 'selected' : '' }}>
                                                {{ $kategori->kategori }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold fs-6 text-gray-700">Jenis Kelamin:</label>
                                    <select class="form-select form-select-solid" id="jenisKelaminFilter"
                                        name="jenis_kelamin" data-control="select2" data-placeholder="Semua Jenis Kelamin">
                                        <option value="">Semua Jenis Kelamin</option>
                                        <option value="Laki-laki"
                                            {{ $selectedJenisKelamin == 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                                        <option value="Perempuan"
                                            {{ $selectedJenisKelamin == 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="button" class="btn btn-primary w-100" id="loadReportBtn">
                                        <i class="ki-outline ki-magnifier fs-2 me-2"></i>
                                        Muat Laporan
                                    </button>
                                </div>
                            </div>
                            <div class="row mt-4">
                                <div class="col-md-12">
                                    <button type="button" class="btn btn-light" id="resetFilterBtn">
                                        <i class="ki-outline ki-arrows-circle fs-2 me-2"></i>
                                        Reset Filter
                                    </button>
                                </div>
                            </div>
                        </form>

                        {{-- Questions List --}}
                        <div id="questionsListContainer" style="display: none;" class="mb-7">
                            <div class="card">
                                <div class="card-header border-0 pt-6">
                                    <div class="card-title">
                                        <h4 class="fw-bold text-gray-900 mb-1">Daftar Soal</h4>
                                        <p class="text-muted fs-7 mb-0">Daftar pertanyaan wawancara untuk jenjang yang
                                            dipilih</p>
                                    </div>
                                </div>
                                <div class="card-body pt-0">
                                    <div id="questionsList">
                                        <!-- Questions will be loaded here -->
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Report Table --}}
                        <div id="reportTableContainer" style="display: none;">
                            <div class="card">
                                <div class="card-body pt-0">
                                    <div class="table-responsive">
                                        <table class="table table-row-bordered table-row-dashed gy-4 align-middle"
                                            id="reportTable">
                                            <thead id="reportTableHead" class="fw-bold fs-7 text-gray-800 text-uppercase">
                                            </thead>
                                            <tbody id="reportTableBody" class="fw-semibold text-gray-600">
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Empty State --}}
                        <div id="emptyState" class="text-center py-20">
                            <i class="ki-outline ki-information-5 fs-5x text-muted mb-5 d-block"></i>
                            <h3 class="text-gray-800 fw-semibold mb-2">Pilih Jenjang untuk Melihat Laporan</h3>
                            <p class="text-gray-600 fs-6">Pilih jenjang dan klik "Muat Laporan" untuk menampilkan data</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
    <script>
        $(document).ready(function() {
            let reportTable = null;

            // Initialize Select2 for filter dropdowns
            $('#jenjangFilter, #kategoriFilter, #jenisKelaminFilter').select2({
                dropdownParent: $('#filterForm'),
                minimumResultsForSearch: Infinity
            });

            // Load report button
            $('#loadReportBtn').on('click', function() {
                const jenjangId = $('#jenjangFilter').val();
                if (!jenjangId) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Pilih jenjang terlebih dahulu'
                    });
                    return;
                }
                loadReport();
            });

            // Reset filter button
            $('#resetFilterBtn').on('click', function() {
                $('#jenjangFilter').val('{{ $selectedJenjangId ?? '' }}').trigger('change');
                $('#kategoriFilter').val('').trigger('change');
                $('#jenisKelaminFilter').val('').trigger('change');
            });

            // Export Excel button
            $('#exportExcelBtn').on('click', function() {
                const jenjangId = $('#jenjangFilter').val();
                if (!jenjangId) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian',
                        text: 'Pilih jenjang terlebih dahulu'
                    });
                    return;
                }

                // Build export URL with filters
                const params = new URLSearchParams({
                    jenjang_id: jenjangId,
                    kategori_id: $('#kategoriFilter').val() || '',
                    jenis_kelamin: $('#jenisKelaminFilter').val() || ''
                });

                window.location.href = '/admin/interview-report/export?' + params.toString();
            });

            // Auto load if jenjang is selected
            @if ($selectedJenjangId)
                loadReport();
            @endif

            function loadReport() {
                const jenjangId = $('#jenjangFilter').val();
                const kategoriId = $('#kategoriFilter').val();
                const jenisKelamin = $('#jenisKelaminFilter').val();

                if (!jenjangId) {
                    return;
                }

                // Show loading
                Swal.fire({
                    title: 'Memuat data...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: '/admin/interview-report/data',
                    type: 'GET',
                    data: {
                        jenjang_id: jenjangId,
                        kategori_id: kategoriId,
                        jenis_kelamin: jenisKelamin
                    },
                    success: function(response) {
                        Swal.close();
                        if (response.success) {
                            displayReport(response);
                            $('#exportExcelBtn').prop('disabled', false);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message || 'Gagal memuat data'
                            });
                        }
                    },
                    error: function(xhr) {
                        Swal.close();
                        const message = xhr.responseJSON?.message || 'Gagal memuat data';
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: message
                        });
                    }
                });
            }

            function displayReport(response) {
                $('#emptyState').hide();
                $('#questionsListContainer').show();
                $('#reportTableContainer').show();

                // Destroy existing table if exists
                if (reportTable) {
                    reportTable.destroy();
                }

                const questions = response.questions || [];
                const data = response.data || [];
                const questionsList = $('#questionsList');
                const thead = $('#reportTableHead');
                const tbody = $('#reportTableBody');

                questionsList.empty();
                thead.empty();
                tbody.empty();

                if (data.length === 0) {
                    tbody.append(`
                        <tr>
                            <td colspan="${questions.length + 1}" class="text-center py-10">
                                <i class="ki-outline ki-information-5 fs-5x text-muted mb-5"></i>
                                <p class="text-muted">Tidak ada data untuk filter yang dipilih</p>
                            </td>
                        </tr>
                    `);
                    return;
                }

                // Build questions list
                questions.forEach((question) => {
                    let optionsHtml = '';
                    if (question.options && question.options.length > 0) {
                        optionsHtml = '<div class="mt-2 ms-5">';
                        question.options.forEach((option) => {
                            optionsHtml += `
                                <div class="d-flex align-items-center mb-1">
                                    <span class="badge badge-light-primary me-2">${option.label}</span>
                                    <span class="text-gray-700 fs-7">${option.text}</span>
                                </div>
                            `;
                        });
                        optionsHtml += '</div>';
                    }

                    const questionItem = `
                        <div class="d-flex align-items-start mb-3 pb-3 border-bottom border-gray-200">
                            <span class="badge badge-circle badge-primary me-3 mt-1">${question.number}</span>
                            <div class="flex-grow-1">
                                <span class="text-gray-800 fw-semibold fs-6">${question.text}</span>
                                ${optionsHtml}
                            </div>
                        </div>
                    `;
                    questionsList.append(questionItem);
                });

                // Build header row: Only numbers (1, 2, 3, dst)
                let headerRow = '<tr>';
                headerRow += '<th class="min-w-200px text-start">Nama Lengkap</th>';
                questions.forEach((question) => {
                    headerRow +=
                        `<th class="text-center min-w-150px">${question.number}</th>`;
                });
                headerRow += '</tr>';

                thead.append(headerRow);

                // Build data rows
                data.forEach((item, index) => {
                    let row = '<tr>';

                    // Nama lengkap dengan nomor pendaftaran di bawah
                    row += `
                        <td class="fw-bold">
                            <div class="d-flex flex-column">
                                <span class="text-gray-800 fw-bold mb-1">${item.full_name}</span>
                                <span class="text-muted fs-7">${item.nomor_pendaftaran}</span>
                            </div>
                        </td>
                    `;

                    // Jawaban untuk setiap soal
                    questions.forEach((question) => {
                        const answerData = item.answers_by_question[question.id] || {
                            answer: 'Belum dijawab',
                            notes: null
                        };
                        let answerDisplay = answerData.answer;

                        // Format answer display
                        if (answerData.answer === 'Belum dijawab') {
                            answerDisplay =
                                '<span class="badge badge-light-warning">Belum dijawab</span>';
                        } else if (answerData.answer !== '-') {
                            // Wrap long text
                            if (answerData.answer.length > 100) {
                                answerDisplay =
                                    `<div class="text-wrap" style="max-width: 250px;">${answerData.answer}</div>`;
                            } else {
                                answerDisplay =
                                    `<span class="text-gray-700">${answerData.answer}</span>`;
                            }
                        } else {
                            answerDisplay = '<span class="text-muted">-</span>';
                        }

                        // Add notes if available
                        let notesHtml = '';
                        if (answerData.notes) {
                            notesHtml =
                                `<div class="mt-2"><span class="badge badge-light-info"><i class="ki-outline ki-note-2 fs-7 me-1"></i> Catatan</span><div class="text-muted fs-7 mt-1">${answerData.notes}</div></div>`;
                        }

                        row += `
                            <td class="align-top">
                                <div class="d-flex flex-column">${answerDisplay}${notesHtml}</div>
                            </td>
                        `;
                    });

                    row += '</tr>';
                    tbody.append(row);
                });

                // Initialize DataTable
                reportTable = $('#reportTable').DataTable({
                    order: [
                        [0, 'asc']
                    ],
                    pageLength: 25,
                    lengthMenu: [
                        [10, 25, 50, 100, -1],
                        [10, 25, 50, 100, 'Semua']
                    ],
                    scrollX: true,
                    scrollCollapse: true,
                    dom: "<'row'" +
                        "<'col-sm-6 d-flex align-items-center justify-content-start'f>" +
                        "<'col-sm-6 d-flex align-items-center justify-content-end'l>" +
                        ">" +
                        "<'table-responsive'tr>" +
                        "<'row'" +
                        "<'col-sm-12 col-md-5 d-flex align-items-center justify-content-center justify-content-md-start'i>" +
                        "<'col-sm-12 col-md-7 d-flex align-items-center justify-content-center justify-content-md-end'p>" +
                        ">",
                    language: {
                        processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
                        lengthMenu: 'Tampilkan _MENU_ data per halaman',
                        zeroRecords: 'Tidak ada data',
                        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                        infoEmpty: 'Tidak ada data',
                        infoFiltered: '(difilter dari _MAX_ total data)',
                        search: 'Cari:',
                        paginate: {
                            first: 'Pertama',
                            last: 'Terakhir',
                            next: 'Selanjutnya',
                            previous: 'Sebelumnya'
                        }
                    }
                });
            }
        });
    </script>
@endpush
