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
                        Wawancara Siswa
                    </h1>
                    <ul class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('admin.dashboard') }}" class="text-muted text-hover-primary">Home</a>
                        </li>
                        <li class="breadcrumb-item">
                            <span class="bullet bg-gray-500 w-5px h-2px"></span>
                        </li>
                        <li class="breadcrumb-item text-muted">Wawancara Siswa</li>
                    </ul>
                </div>
            </div>
        </div>

        <div id="kt_app_content" class="app-content flex-column-fluid">
            <div id="kt_app_content_container" class="app-container container-fluid">

                @if ($jenjangs->count() === 1)
                    {{-- Auto load students for single jenjang --}}
                    <input type="hidden" id="auto_load_jenjang" value="{{ $jenjangs->first()->id }}">
                @else
                    {{-- Jenjang Selection Card --}}
                    <div class="card mb-5" id="jenjangSelectionCard">
                        <div class="card-header border-0 pt-6">
                            <div class="card-title">
                                <div class="d-flex align-items-center">
                                    <i class="ki-outline ki-home-2 fs-2x text-primary me-3"></i>
                                    <div>
                                        <h3 class="fw-bold m-0">Pilih Jenjang</h3>
                                        <span class="text-muted fs-7">Pilih jenjang untuk melihat daftar siswa</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row g-5">
                                @foreach ($jenjangs as $jenjang)
                                    <div class="col-md-4">
                                        <div class="card card-bordered h-100 hover-elevate-up cursor-pointer jenjang-card"
                                            data-jenjang-id="{{ $jenjang->id }}"
                                            data-jenjang-name="{{ $jenjang->jenjang }}">
                                            <div class="card-body d-flex flex-column align-items-center text-center p-8">
                                                <i class="ki-outline ki-home-2 fs-5x text-primary mb-5"></i>
                                                <h3 class="fw-bold mb-2">{{ $jenjang->jenjang }}</h3>
                                                <p class="text-muted mb-0">Klik untuk melihat siswa</p>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Students List Card --}}
                <div class="card" id="studentsListCard" style="display: none;">
                    <div class="card-header border-0 pt-6">
                        <div class="card-title">
                            <div class="d-flex align-items-center">
                                <i class="ki-outline ki-people fs-2x text-primary me-3"></i>
                                <div>
                                    <h3 class="fw-bold m-0">Daftar Siswa</h3>
                                    <span class="text-muted fs-7" id="selectedJenjangName"></span>
                                </div>
                            </div>
                        </div>
                        <div class="card-toolbar">
                            @if ($jenjangs->count() > 1)
                                <button type="button" class="btn btn-sm btn-light-primary" id="backToJenjangBtn">
                                    <i class="ki-outline ki-arrow-left fs-3"></i>
                                    Kembali ke Pilih Jenjang
                                </button>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        {{-- Filter Section --}}
                        <div class="card mb-5">
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold">Filter Kategori:</label>
                                        <select class="form-select form-select-solid" id="filterKategori">
                                            <option value="">Semua Kategori</option>
                                            @foreach ($kategoris as $kategori)
                                                <option value="{{ $kategori->id }}">{{ $kategori->kategori }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold">Filter Jenis Kelamin:</label>
                                        <select class="form-select form-select-solid" id="filterJenisKelamin">
                                            <option value="">Semua Jenis Kelamin</option>
                                            <option value="Laki-laki">Laki-laki</option>
                                            <option value="Perempuan">Perempuan</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4" id="ageGroupFilterContainer" style="display: none;">
                                        <label class="form-label fw-bold">Filter Kelompok Usia:</label>
                                        <select class="form-select form-select-solid" id="filterAgeGroup">
                                            <option value="">Semua Kelompok Usia</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 d-flex align-items-end">
                                        <button type="button" class="btn btn-light-primary w-100" id="resetFilterBtn">
                                            <i class="ki-outline ki-arrows-circle fs-3"></i>
                                            Reset Filter
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Students Table --}}
                        <div class="table-responsive">
                            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4"
                                id="studentsTable">
                                <thead>
                                    <tr class="fw-bold text-muted">
                                        <th class="min-w-50px">No</th>
                                        <th class="min-w-250px">Nama Lengkap</th>
                                        <th class="min-w-150px">Telepon</th>
                                        <th class="min-w-200px">Progress</th>
                                        <th class="min-w-100px text-end">Aksi</th>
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
@endsection

@push('scripts')
    <script src="{{ asset('assets/plugins/custom/datatables/datatables.bundle.js') }}"></script>
    <script>
        let currentJenjangId = null;
        let studentsTable = null;

        $(document).ready(function() {
            // Check if auto load for single jenjang (admin jenjang akan masuk ke sini)
            const autoLoadJenjangId = $('#auto_load_jenjang').val();
            if (autoLoadJenjangId) {
                const jenjangName = '{{ $jenjangs->first()->jenjang ?? '' }}';
                // loadStudents akan memanggil loadAgeGroupsForJenjang sebelum DataTable diinisialisasi
                loadStudents(autoLoadJenjangId, jenjangName);
            }

            // Jenjang card click
            $('.jenjang-card').on('click', function() {
                const jenjangId = $(this).data('jenjang-id');
                const jenjangName = $(this).data('jenjang-name');
                loadStudents(jenjangId, jenjangName);
            });

            // Back to jenjang selection
            $('#backToJenjangBtn').on('click', function() {
                if (studentsTable) {
                    studentsTable.destroy();
                    studentsTable = null;
                }
                $('#studentsListCard').hide();
                $('#jenjangSelectionCard').show();
                currentJenjangId = null;
            });

            // Filter change event
            $(document).on('change', '#filterKategori, #filterJenisKelamin, #filterAgeGroup', function() {
                if (studentsTable) {
                    studentsTable.ajax.reload();
                }
            });

            // Reset filter button
            $('#resetFilterBtn').on('click', function() {
                $('#filterKategori').val('').trigger('change');
                $('#filterJenisKelamin').val('').trigger('change');
                $('#filterAgeGroup').val('').trigger('change');
                if (studentsTable) {
                    studentsTable.ajax.reload();
                }
            });
        });

        function loadStudents(jenjangId, jenjangName) {
            currentJenjangId = jenjangId;

            // Show students card, hide jenjang selection
            $('#jenjangSelectionCard').hide();
            $('#studentsListCard').show();
            $('#selectedJenjangName').text(jenjangName);

            // Reset filters
            $('#filterKategori').val('');
            $('#filterJenisKelamin').val('');
            $('#filterAgeGroup').val('');

            // Load age groups for this jenjang (before DataTable initialization)
            loadAgeGroupsForJenjang(jenjangId);

            // Destroy existing DataTable if exists
            if (studentsTable) {
                studentsTable.destroy();
            }

            // Initialize DataTable
            studentsTable = $('#studentsTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: `/admin/interview-answers/students/${jenjangId}`,
                    type: 'GET',
                    data: function(d) {
                        d.kategori_id = $('#filterKategori').val();
                        d.jenis_kelamin = $('#filterJenisKelamin').val();
                        d.age_group = $('#filterAgeGroup').val();
                    },
                    error: function(xhr, error, code) {
                        console.error('DataTables error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Gagal memuat data siswa'
                        });
                    }
                },
                columns: [{
                        data: null,
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row, meta) {
                            return meta.row + meta.settings._iDisplayStart + 1;
                        }
                    },
                    {
                        data: 'full_name',
                        render: function(data, type, row) {
                            return `
                                <div class="d-flex align-items-center">
                                    <div class="symbol symbol-45px me-3">
                                        <div class="symbol-label bg-light-primary">
                                            <i class="ki-outline ki-user fs-2x text-primary"></i>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-start flex-column">
                                        <span class="text-gray-800 fw-bold text-hover-primary mb-1 fs-6">${data}</span>
                                        <span class="badge badge-light-primary fs-7">${row.nomor_pendaftaran}</span>
                                    </div>
                                </div>
                            `;
                        }
                    },
                    {
                        data: 'phone',
                        render: function(data) {
                            return data || '-';
                        }
                    },
                    {
                        data: 'progress_percentage',
                        orderable: false,
                        render: function(data, type, row) {
                            const progressClass = row.progress_percentage === 100 ? 'success' :
                                row.progress_percentage >= 50 ? 'primary' : 'warning';

                            return `
                                <div class="d-flex flex-column w-100">
                                    <div class="d-flex justify-content-between w-200px mb-2">
                                        <span class="text-muted fw-semibold">${row.answered_questions}/${row.total_questions} soal</span>
                                        <span class="fw-bold">${row.progress_percentage}%</span>
                                    </div>
                                    <div class="progress h-6px w-200px">
                                        <div class="progress-bar bg-${progressClass}" role="progressbar" 
                                             style="width: ${row.progress_percentage}%"></div>
                                    </div>
                                </div>
                            `;
                        }
                    },
                    {
                        data: 'id',
                        orderable: false,
                        searchable: false,
                        render: function(data) {
                            return `
                                <div class="text-end">
                                    <a href="/admin/interview-answers/fill/${data}" class="btn btn-sm btn-primary">
                                        <i class="ki-outline ki-notepad-edit fs-4"></i>
                                        Isi Wawancara
                                    </a>
                                </div>
                            `;
                        }
                    }
                ],
                order: [
                    [1, 'asc'] // Sort by nama lengkap
                ],
                pageLength: 10,
                lengthMenu: [
                    [10, 25, 50, 100],
                    [10, 25, 50, 100]
                ],
                language: {
                    processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
                    lengthMenu: 'Tampilkan _MENU_ data per halaman',
                    zeroRecords: '<div class="text-center py-10"><i class="ki-outline ki-information-5 fs-5x text-muted mb-5"></i><p class="text-muted">Tidak ada data siswa</p></div>',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ siswa',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(difilter dari _MAX_ total siswa)',
                    search: 'Cari:',
                    paginate: {
                        first: 'Pertama',
                        last: 'Terakhir',
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                },
                dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
                    "<'row'<'col-sm-12'tr>>" +
                    "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
            });
        }

        /**
         * Load age groups for selected jenjang
         */
        function loadAgeGroupsForJenjang(jenjangId) {
            const $ageGroupContainer = $('#ageGroupFilterContainer');
            const $ageGroupSelect = $('#filterAgeGroup');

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
    </script>
@endpush
