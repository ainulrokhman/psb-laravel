@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <!--begin::Card-->
        <div class="card shadow-sm mb-8">
            <div class="card-header border-0 pt-6">
                <div class="card-title">
                    <div class="d-flex align-items-center">
                        <i class="ki-outline ki-file-added fs-2x text-primary me-3"></i>
                        <div>
                            <h3 class="fw-bold text-gray-900 mb-1">Laporan Biodata</h3>
                            <p class="text-muted fs-7 mb-0">Laporan data isian dari biodata per step aktif</p>
                        </div>
                    </div>
                </div>
                @if ($selectedJenjangId && $steps->isNotEmpty())
                    <div class="card-toolbar">
                        <button type="button" class="btn btn-success btn-sm" id="exportAllDataBtn">
                            <i class="ki-outline ki-file-down fs-3 me-2"></i>
                            Export Semua Data
                        </button>
                    </div>
                @endif
            </div>
            <div class="card-body">
                <!--begin::Filter Section-->
                <div class="row mb-5">
                    <div class="col-md-3">
                        <label for="jenjangFilter" class="form-label fw-semibold">Pilih Jenjang:</label>
                        <select class="form-select form-select-solid" id="jenjangFilter" name="jenjang_id">
                            <option value="">-- Pilih Jenjang --</option>
                            @foreach ($jenjangs as $jenjang)
                                <option value="{{ $jenjang->id }}"
                                    {{ $selectedJenjangId == $jenjang->id ? 'selected' : '' }}>
                                    {{ $jenjang->jenjang }}
                                    @if ($jenjang->jenjangKategori)
                                        ({{ $jenjang->jenjangKategori->kategori }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="jenisKelaminFilter" class="form-label fw-semibold">Jenis Kelamin:</label>
                        <select class="form-select form-select-solid" id="jenisKelaminFilter" name="jenis_kelamin" 
                            {{ !$selectedJenjangId ? 'disabled' : '' }}>
                            <option value="">-- Semua --</option>
                            <option value="Laki-laki" {{ $selectedJenisKelamin == 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="Perempuan" {{ $selectedJenisKelamin == 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="kategoriFilter" class="form-label fw-semibold">Kategori:</label>
                        <select class="form-select form-select-solid" id="kategoriFilter" name="kategori_id"
                            {{ !$selectedJenjangId ? 'disabled' : '' }}>
                            <option value="">-- Semua Kategori --</option>
                            @foreach ($kategoris as $kategori)
                                <option value="{{ $kategori->id }}"
                                    {{ $selectedKategoriId == $kategori->id ? 'selected' : '' }}>
                                    {{ $kategori->kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="button" class="btn btn-primary w-100" id="loadReportBtn">
                            <i class="ki-outline ki-magnifier fs-2 me-2"></i>
                            Muat Laporan
                        </button>
                    </div>
                </div>
                <!--end::Filter Section-->

                @if ($selectedJenjangId && $steps->isNotEmpty())
                    <!--begin::Steps Tabs-->
                    <ul class="nav nav-tabs nav-line-tabs nav-line-tabs-2x mb-5 fs-6" id="stepsTabs" role="tablist">
                        @foreach ($steps as $index => $step)
                            <li class="nav-item" role="presentation">
                                <button class="nav-link {{ $index === 0 ? 'active' : '' }}"
                                    id="step-{{ $step->step_slug }}-tab" data-bs-toggle="tab"
                                    data-bs-target="#step-{{ $step->step_slug }}" type="button" role="tab"
                                    data-step-slug="{{ $step->step_slug }}" data-jenjang-id="{{ $selectedJenjangId }}">
                                    <span class="nav-icon me-2">
                                        <i class="ki-outline ki-file fs-2"></i>
                                    </span>
                                    <span class="nav-text">{{ $step->step_name }}</span>
                                </button>
                            </li>
                        @endforeach
                        @if ($hasFileFields)
                            <li class="nav-item" role="presentation">
                                <button class="nav-link"
                                    id="step-berkas-tab" data-bs-toggle="tab"
                                    data-bs-target="#step-berkas" type="button" role="tab"
                                    data-step-slug="berkas" data-jenjang-id="{{ $selectedJenjangId }}">
                                    <span class="nav-icon me-2">
                                        <i class="ki-outline ki-folder fs-2"></i>
                                    </span>
                                    <span class="nav-text">Berkas</span>
                                </button>
                            </li>
                        @endif
                    </ul>
                    <!--end::Steps Tabs-->

                    <!--begin::Tab Content-->
                    <div class="tab-content" id="stepsTabContent">
                        @foreach ($steps as $index => $step)
                            @php
                                $configServiceInstance = app(\App\Services\BiodataConfigService::class);
                                $allFields = $configServiceInstance
                                    ->getFieldsForStep($selectedJenjangId, $step->step_slug)
                                    ->where('is_visible', true)
                                    ->sortBy('field_order');
                                // Exclude file, divider, image fields, and fullname (already shown in Nama column)
                                $fields = $allFields->reject(function ($field) {
                                    // Exclude file, divider, image types
                                    if (in_array($field->field_type, ['file', 'divider', 'image'])) {
                                        return true;
                                    }
                                    // Exclude fullname/full_name field (already shown in Nama column)
                                    if (in_array($field->field_name, ['fullname', 'full_name', 'nama_lengkap'])) {
                                        return true;
                                    }
                                    return false;
                                });
                            @endphp
                            <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}"
                                id="step-{{ $step->step_slug }}" role="tabpanel">
                                <!--begin::Card-->
                                <div class="card">
                                    <div class="card-header border-0 pt-6">
                                        <div class="card-title">
                                            <h4 class="fw-bold text-gray-900 mb-1">{{ $step->step_name }}</h4>
                                            @if ($step->step_description)
                                                <p class="text-muted fs-7 mb-0">{{ $step->step_description }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="card-body pt-0">
                                        <!--begin::Table-->
                                        <table class="table table-sm table-striped table-row-bordered"
                                            id="table-{{ $step->step_slug }}"
                                            data-has-file-field="false">
                                            <thead>
                                                <tr class="fw-semibold fs-7 text-gray-800">
                                                    <th class="min-w-40px" style="padding: 8px;">No</th>
                                                    <th class="min-w-120px" style="padding: 8px;">Nama</th>
                                                    @if ($index === 0)
                                                        <th class="min-w-100px" data-field-name="nomor_registrasi" style="padding: 8px;">
                                                            <div class="text-truncate" style="max-width: 150px;">
                                                                Nomor Registrasi
                                                            </div>
                                                        </th>
                                                        @if ($selectedJenjang && $selectedJenjang->age_grouping_active)
                                                            <th class="min-w-100px" data-field-name="kelompok_usia" style="padding: 8px;">
                                                                <div class="text-truncate" style="max-width: 150px;">
                                                                    Kelompok Usia
                                                                </div>
                                                            </th>
                                                        @endif
                                                        <th class="min-w-100px" data-field-name="kategori_siswa" style="padding: 8px;">
                                                            <div class="text-truncate" style="max-width: 150px;">
                                                                Kategori Siswa
                                                            </div>
                                                        </th>
                                                    @endif
                                                    @foreach ($fields as $field)
                                                        <th class="min-w-120px" data-field-name="{{ $field->field_name }}"
                                                            data-validation-rules="{{ json_encode($field->validation_rules ?? []) }}"
                                                            title="{{ $field->field_label }}"
                                                            style="max-width: 150px; padding: 8px;">
                                                            <div class="text-truncate" style="max-width: 150px;">
                                                                {{ $field->field_label }}
                                                            </div>
                                                        </th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <!-- Data will be loaded via DataTable -->
                                            </tbody>
                                        </table>
                                        <!--end::Table-->
                                    </div>
                                </div>
                                <!--end::Card-->
                            </div>
                        @endforeach
                        
                        @if ($hasFileFields)
                            @php
                                $configServiceInstance = app(\App\Services\BiodataConfigService::class);
                                $steps = $configServiceInstance->getVisibleSteps($selectedJenjangId);
                                $fileFields = collect();
                                foreach ($steps as $step) {
                                    $stepFields = $configServiceInstance
                                        ->getFieldsForStep($selectedJenjangId, $step->step_slug)
                                        ->where('is_visible', true)
                                        ->where('field_type', 'file')
                                        ->sortBy('field_order');
                                    $fileFields = $fileFields->merge($stepFields);
                                }
                                $fileFields = $fileFields->unique('field_name')->values();
                            @endphp
                            <div class="tab-pane fade" id="step-berkas" role="tabpanel">
                                <!--begin::Card-->
                                <div class="card">
                                    <div class="card-header border-0 pt-6">
                                        <div class="card-title">
                                            <h4 class="fw-bold text-gray-900 mb-1">Berkas</h4>
                                            <p class="text-muted fs-7 mb-0">Laporan semua berkas/dokumen yang diupload</p>
                                        </div>
                                    </div>
                                    <div class="card-body pt-0">
                                        <!--begin::Table-->
                                        <table class="table table-sm table-striped table-row-bordered"
                                            id="table-berkas"
                                            data-has-file-field="true">
                                            <thead>
                                                <tr class="fw-semibold fs-7 text-gray-800">
                                                    <th class="min-w-40px" style="padding: 8px;">No</th>
                                                    <th class="min-w-120px" style="padding: 8px;">Nama</th>
                                                    <th class="min-w-100px" data-field-name="nomor_registrasi" style="padding: 8px;">
                                                        <div class="text-truncate" style="max-width: 150px;">
                                                            Nomor Registrasi
                                                        </div>
                                                    </th>
                                                    @foreach ($fileFields as $field)
                                                        <th class="min-w-120px" data-field-name="{{ $field->field_name }}"
                                                            data-validation-rules="{{ json_encode($field->validation_rules ?? []) }}"
                                                            title="{{ $field->field_label }}"
                                                            style="max-width: 150px; padding: 8px;">
                                                            <div class="text-truncate" style="max-width: 150px;">
                                                                {{ $field->field_label }}
                                                            </div>
                                                        </th>
                                                    @endforeach
                                                    <th class="min-w-80px" style="padding: 8px;">Download</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <!-- Data will be loaded via DataTable -->
                                            </tbody>
                                        </table>
                                        <!--end::Table-->
                                    </div>
                                </div>
                                <!--end::Card-->
                            </div>
                        @endif
                    </div>
                    <!--end::Tab Content-->
                @elseif ($selectedJenjangId && $steps->isEmpty())
                    <!--begin::Empty State-->
                    <div class="card">
                        <div class="card-body text-center py-10">
                            <i class="ki-outline ki-information-5 fs-3x text-muted mb-5"></i>
                            <h4 class="text-muted mb-3">Tidak Ada Step Aktif</h4>
                            <p class="text-muted">Jenjang yang dipilih tidak memiliki step aktif untuk biodata.
                            </p>
                        </div>
                    </div>
                    <!--end::Empty State-->
                @else
                    <!--begin::Empty State-->
                    <div class="card">
                        <div class="card-body text-center py-10">
                            <i class="ki-outline ki-magnifier fs-3x text-muted mb-5"></i>
                            <h4 class="text-muted mb-3">Pilih Jenjang untuk Melihat Laporan</h4>
                            <p class="text-muted">Silakan pilih jenjang terlebih dahulu untuk menampilkan laporan biodata.</p>
                        </div>
                    </div>
                    <!--end::Empty State-->
                @endif
            </div>
        </div>
        <!--end::Card-->
    </div>
@endsection

@push('styles')
    <style>
        /* DataTable scroll body dan header - hanya tabel yang scroll */
        .dataTables_scrollBody {
            overflow-x: auto !important;
            overflow-y: visible !important;
            max-height: none !important;
        }

        .dataTables_scrollHead {
            overflow-x: auto !important;
            overflow-y: visible !important;
        }

        /* Custom scrollbar untuk DataTable scroll body - Metronic style */
        .dataTables_scrollBody::-webkit-scrollbar,
        .dataTables_scrollHead::-webkit-scrollbar {
            height: 8px;
        }

        .dataTables_scrollBody::-webkit-scrollbar-track,
        .dataTables_scrollHead::-webkit-scrollbar-track {
            background: #f1f1f2;
            border-radius: 4px;
        }

        .dataTables_scrollBody::-webkit-scrollbar-thumb,
        .dataTables_scrollHead::-webkit-scrollbar-thumb {
            background: #a1a5b7;
            border-radius: 4px;
        }

        .dataTables_scrollBody::-webkit-scrollbar-thumb:hover,
        .dataTables_scrollHead::-webkit-scrollbar-thumb:hover {
            background: #7e8299;
        }

        /* Fixed columns styling */
        .DTFC_LeftWrapper {
            box-shadow: 2px 0 4px rgba(0, 0, 0, 0.1);
        }

        /* Sinkronkan scroll header dan body */
        .dataTables_scrollHeadInner {
            width: 100% !important;
        }

        /* Align buttons di kiri */
        .dataTables_wrapper .dt-buttons {
            display: flex;
            justify-content: flex-start;
            align-items: center;
        }

        /* Align search di kanan */
        .dataTables_wrapper .dataTables_filter {
            text-align: right;
        }

        /* Style untuk length menu dan info di bawah tabel */
        .dataTables_wrapper .dataTables_length {
            margin-top: 15px;
            text-align: left;
        }

        .dataTables_wrapper .dataTables_info {
            margin-top: 15px;
            text-align: right;
        }

        /* Pagination di bawah */
        .dataTables_wrapper .dataTables_paginate {
            margin-top: 10px;
            text-align: center;
        }

        /* Handle long header text */
        .table thead th {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            position: relative;
            font-size: 0.85rem;
            padding: 8px !important;
        }

        .table tbody td {
            font-size: 0.85rem;
            padding: 8px !important;
        }

        .table thead th .text-truncate {
            display: block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 150px;
        }

        /* Tooltip untuk header panjang */
        .table thead th[title] {
            cursor: help;
        }

        /* Compact table styling */
        .table-sm {
            font-size: 0.875rem;
        }

        .table-sm thead th {
            font-size: 0.8rem;
            font-weight: 600;
        }

        .table-sm tbody td {
            font-size: 0.85rem;
        }

        /* Reduce row height */
        .table tbody tr {
            height: auto;
        }
    </style>
@endpush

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

            let dataTables = {};

            // Toggle filter berdasarkan jenjang yang dipilih
            function toggleFilters(resetFilters = false) {
                const jenjangId = $('#jenjangFilter').val();
                const hasJenjang = jenjangId && jenjangId !== '';
                
                $('#jenisKelaminFilter, #kategoriFilter').prop('disabled', !hasJenjang);
                
                // Reset filter jika jenjang dihapus atau diubah
                if (!hasJenjang || resetFilters) {
                    $('#jenisKelaminFilter, #kategoriFilter').val('');
                }
            }

            // Initialize filter state on page load
            // Store initial jenjang value for comparison
            $('#jenjangFilter').data('previous-value', $('#jenjangFilter').val());
            toggleFilters();

            // Handle jenjang filter change - reset other filters when jenjang changes
            $('#jenjangFilter').on('change', function() {
                const currentJenjangId = $(this).val();
                const previousJenjangId = $(this).data('previous-value') || '';
                
                // Reset filters if jenjang changed (not just cleared)
                if (currentJenjangId !== previousJenjangId && previousJenjangId !== '') {
                    toggleFilters(true);
                } else {
                    toggleFilters();
                }
                
                // Store current value for next change
                $(this).data('previous-value', currentJenjangId);
            });

            // Load report button handler
            $('#loadReportBtn').on('click', function() {
                const jenjangId = $('#jenjangFilter').val();
                if (!jenjangId) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: 'Silakan pilih jenjang terlebih dahulu.',
                        customClass: {
                            popup: 'rounded-lg'
                        }
                    });
                    return;
                }

                // Reload page with all filter parameters
                const url = new URL(window.location.href);
                url.searchParams.set('jenjang_id', jenjangId);
                
                const jenisKelamin = $('#jenisKelaminFilter').val();
                if (jenisKelamin) {
                    url.searchParams.set('jenis_kelamin', jenisKelamin);
                } else {
                    url.searchParams.delete('jenis_kelamin');
                }
                
                const kategoriId = $('#kategoriFilter').val();
                if (kategoriId) {
                    url.searchParams.set('kategori_id', kategoriId);
                } else {
                    url.searchParams.delete('kategori_id');
                }
                
                window.location.href = url.toString();
            });

            // Initialize DataTable for active tab on page load
            @if ($selectedJenjangId && $steps->isNotEmpty())
                const firstStepSlug = '{{ $steps->first()->step_slug }}';
                initializeDataTable(firstStepSlug, {{ $selectedJenjangId }});
            @endif

            // Tab change handler - initialize DataTable if not already initialized
            $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
                const target = $(e.target);
                const stepSlug = target.data('step-slug');
                const jenjangId = target.data('jenjang-id');

                if (stepSlug && jenjangId && !dataTables[stepSlug]) {
                    initializeDataTable(stepSlug, jenjangId);
                }
            });

            // Helper function to get filter values
            function getFilterValues() {
                return {
                    jenis_kelamin: $('#jenisKelaminFilter').val() || '',
                    kategori_id: $('#kategoriFilter').val() || ''
                };
            }

            /**
             * Initialize DataTable for a specific step
             */
            function initializeDataTable(stepSlug, jenjangId) {
                if (dataTables[stepSlug]) {
                    return; // Already initialized
                }

                const tableId = '#table-' + stepSlug;
                const table = $(tableId);

                if (!table.length) {
                    return; // Table not found
                }

                // Get field names from table headers (for initial column definition)
                const fieldColumns = [];
                const hasFileField = $(tableId).data('has-file-field') === true || $(tableId).data(
                    'has-file-field') === 'true';

                $(tableId + ' thead th').each(function(index) {
                    if (index > 1) { // Skip No, Nama columns
                        const fieldLabel = $(this).text().trim();
                        const fieldName = $(this).data('field-name');

                        // Skip Download column (last column)
                        if (fieldLabel === 'Download') {
                            return;
                        }

                        if (fieldName) {
                            fieldColumns.push({
                                data: fieldName,
                                name: fieldName,
                                orderable: false,
                                searchable: false
                            });
                        }
                    }
                });

                // Add Download column hanya jika step memiliki field file
                if (hasFileField) {
                    fieldColumns.push({
                        data: 'download_zip',
                        name: 'download_zip',
                        orderable: false,
                        searchable: false
                    });
                }

                // Initialize DataTable dengan scrollX untuk horizontal scroll
                dataTables[stepSlug] = table.DataTable({
                    processing: true,
                    serverSide: true,
                    scrollX: true,
                    scrollCollapse: true,
                    fixedColumns: {
                        left: 2 // Fix hanya kolom No dan Nama
                    },
                    ajax: {
                        url: '{{ route('admin.biodata-report.get-data') }}',
                        data: function(d) {
                            d.jenjang_id = jenjangId;
                            d.step_slug = stepSlug;
                            // Add filter values
                            const filters = getFilterValues();
                            d.jenis_kelamin = filters.jenis_kelamin;
                            d.kategori_id = filters.kategori_id;
                        }
                    },
                    columns: [{
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex',
                            orderable: false,
                            searchable: false,
                            width: '40px',
                            className: 'text-center'
                        },
                        {
                            data: 'full_name',
                            name: 'full_name',
                            width: '120px'
                        }
                    ].concat(fieldColumns), // Add dynamic field columns
                    order: [
                        [1, 'asc']
                    ], // Sort by name
                    pageLength: 25,
                    dom: '<"row"<"col-sm-12 col-md-6"B><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"i>><"row"<"col-sm-12"p>>',
                    buttons: [{
                        extend: 'excelHtml5',
                        text: '<i class="ki-outline ki-file-down fs-2 me-2"></i>Export Excel',
                        className: 'btn btn-sm btn-light-primary',
                        title: function() {
                            // Get active step name from current tab
                            const activeTab = $('button[data-bs-toggle="tab"].active');
                            const stepName = activeTab.find('.nav-text').text().trim();
                            return 'Laporan Biodata - ' + stepName;
                        },
                        filename: function() {
                            let jenjangName = $('#jenjangFilter option:selected').text()
                                .replace(/[^a-z0-9]/gi, '_')
                                .replace(/_+/g, '_') // Replace multiple underscores with single
                                .replace(/^_|_$/g, '') // Remove leading/trailing underscores
                                .substring(0, 30); // Limit to 30 characters
                            const activeTab = $('button[data-bs-toggle="tab"].active');
                            let stepName = activeTab.find('.nav-text').text().trim()
                                .replace(/[^a-z0-9]/gi, '_')
                                .replace(/_+/g, '_') // Replace multiple underscores with single
                                .replace(/^_|_$/g, '') // Remove leading/trailing underscores
                                .substring(0, 30); // Limit to 30 characters
                            const date = new Date().toISOString().split('T')[0];
                            return 'Lap_Biodata_' + jenjangName + '_' + stepName + '_' + date;
                        },
                        exportOptions: {
                            columns: hasFileField ? ':not(:last-child)' : ':visible',
                            format: {
                                body: function(data, row, column, node) {
                                    if (!data && data !== 0) return '';

                                    // Check for data-export-value attribute first (highest priority)
                                    if (node) {
                                        const element = node.querySelector ? node.querySelector(
                                            '[data-export-value]') : null;
                                        if (element) {
                                            data = element.getAttribute('data-export-value');
                                        } else if (node.getAttribute && node.getAttribute(
                                                'data-export-value')) {
                                            data = node.getAttribute('data-export-value');
                                        }
                                    }

                                    // Handle checklist icon (file field) - check for icon class
                                    let finalData = data;
                                    if (typeof data === 'string') {
                                        if (data.includes('ki-check-circle') || data.includes(
                                                'ki-solid ki-check-circle')) {
                                            return '✓';
                                        }

                                        // Remove HTML tags and get text content
                                        const temp = document.createElement('div');
                                        temp.innerHTML = data;
                                        const text = temp.textContent || temp.innerText || '';
                                        const cleaned = text.trim();

                                        // If cleaned text is empty but original data has content, might be icon
                                        if (!cleaned && data.includes('<i')) {
                                            // Check if it's a check icon
                                            if (data.includes('check')) {
                                                return '✓';
                                            }
                                            return '';
                                        }

                                        finalData = cleaned || '';
                                    }

                                    // Check if this field should be exported as text (pattern numeric with min=max=16)
                                    if (finalData && finalData !== '' && finalData !== '✓' && finalData !== '-') {
                                        try {
                                            // Get column index (0-based)
                                            // Column 0 = No, Column 1 = Nama, Column 2+ = Field columns
                                            const columnIndex = column;
                                            
                                            // Skip No and Nama columns (index 0 and 1)
                                            if (columnIndex >= 2) {
                                                // Get the corresponding table header
                                                // Account for No (index 0) and Nama (index 1) columns
                                                const header = $(tableId + ' thead th').eq(columnIndex);
                                                if (header.length) {
                                                    const validationRulesAttr = header.attr('data-validation-rules');
                                                    if (validationRulesAttr) {
                                                        const validationRules = JSON.parse(validationRulesAttr);
                                                        // Check if pattern is numeric and min=max=16
                                                        if (validationRules.pattern === 'numeric' && 
                                                            validationRules.min === 16 && 
                                                            validationRules.max === 16) {
                                                            // Prefix with single quote to force Excel to treat as text
                                                            return "'" + String(finalData);
                                                        }
                                                    }
                                                }
                                            }
                                        } catch (e) {
                                            // If parsing fails, continue with normal processing
                                            console.warn('Error checking validation rules:', e);
                                        }
                                    }

                                    return finalData;
                                }
                            }
                        },
                        customize: function(xlsx) {
                            // Style the Excel file
                            const sheet = xlsx.xl.worksheets['sheet1.xml'];
                            const $sheet = $(sheet);

                            // Add styles for header
                            $sheet.find('row:first').find('c').each(function() {
                                $(this).attr('s', '2'); // Bold style
                            });
                        }
                    }],
                    language: {
                        processing: '<span class="spinner-border spinner-border-sm me-2"></span>Memuat data...',
                        emptyTable: 'Tidak ada data',
                        zeroRecords: 'Tidak ada data yang sesuai',
                        lengthMenu: 'Tampilkan _MENU_ data per halaman',
                        info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                        infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
                        infoFiltered: '(difilter dari _MAX_ total data)',
                        search: 'Cari:',
                        paginate: {
                            first: 'Pertama',
                            last: 'Terakhir',
                            next: 'Selanjutnya',
                            previous: 'Sebelumnya'
                        }
                    },
                    drawCallback: function(settings) {
                        // Sinkronkan scroll header dan body
                        const api = this.api();
                        const scrollBody = $(tableId + '_wrapper .dataTables_scrollBody');
                        const scrollHead = $(tableId + '_wrapper .dataTables_scrollHead');

                        // Sync scroll dari body ke header
                        scrollBody.on('scroll', function() {
                            scrollHead.scrollLeft($(this).scrollLeft());
                        });

                        // Sync scroll dari header ke body
                        scrollHead.on('scroll', function() {
                            scrollBody.scrollLeft($(this).scrollLeft());
                        });

                        // Initialize Bootstrap tooltips untuk header dengan title
                        $(tableId + ' thead th[title]').each(function() {
                            if (!$(this).data('bs.tooltip')) {
                                new bootstrap.Tooltip(this, {
                                    placement: 'top',
                                    trigger: 'hover'
                                });
                            }
                        });
                    }
                });
            }

            // Handle jenjang filter change - reload page
            $('#jenjangFilter').on('change', function() {
                // Optionally auto-reload on change
                // Uncomment below if you want auto-reload
                // $('#loadReportBtn').click();
            });

            // Handle Export Semua Data button
            $('#exportAllDataBtn').on('click', function() {
                const jenjangId = $('#jenjangFilter').val();
                const jenisKelamin = $('#jenisKelaminFilter').val();
                const kategoriId = $('#kategoriFilter').val();

                if (!jenjangId) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: 'Silakan pilih jenjang terlebih dahulu.',
                        customClass: {
                            popup: 'rounded-lg'
                        }
                    });
                    return;
                }

                // Build URL with filters
                const url = new URL('{{ route('admin.biodata-report.export-all') }}', window.location.origin);
                url.searchParams.set('jenjang_id', jenjangId);
                if (jenisKelamin) {
                    url.searchParams.set('jenis_kelamin', jenisKelamin);
                }
                if (kategoriId) {
                    url.searchParams.set('kategori_id', kategoriId);
                }

                // Open in new tab to trigger download
                window.open(url.toString(), '_blank');
            });
        });
    </script>
@endpush
