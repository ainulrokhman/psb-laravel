@extends('layouts.main')

@section('content')
    <div class="container-xxl">
        <div class="row g-5 g-xl-10">
            <div class="col-12">
                <!--begin::Card-->
                <div class="card card-flush h-xl-100">
                    <!--begin::Card header-->
                    <div class="card-header pt-7">
                        <h3 class="card-title align-items-start flex-column">
                            <span class="card-label fw-bold text-gray-800">Laporan Pendapatan</span>
                            <span class="text-gray-500 mt-1 fw-semibold fs-6">Rekap pendapatan formulir dan daftar
                                ulang</span>
                        </h3>
                        <div class="card-toolbar">
                            <button type="button" class="btn btn-sm btn-light-primary me-2" id="resetFilter">
                                <i class="ki-duotone ki-arrows-circle fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Reset Filter
                            </button>
                            <button type="button" class="btn btn-sm btn-success" id="exportExcel">
                                <i class="ki-duotone ki-file-down fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Export Excel
                            </button>
                        </div>
                    </div>
                    <!--end::Card header-->

                    <!--begin::Card body-->
                    <div class="card-body pt-5">
                        <!-- Filter Section -->
                        <div class="mb-10">
                            <div class="d-flex flex-column">
                                <label class="form-label fw-bold fs-6 text-gray-700">Periode Tanggal</label>
                                <div class="position-relative">
                                    <input class="form-control form-control-solid ps-12" placeholder="Pilih periode tanggal"
                                        id="dateRange" readonly />
                                    <span class="position-absolute top-50 start-0 translate-middle-y ms-4">
                                        <i class="ki-duotone ki-calendar fs-2">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                    </span>
                                    <span
                                        class="btn btn-icon btn-sm btn-light position-absolute top-50 end-0 translate-middle-y me-1"
                                        id="clearDateRange" style="display: none;">
                                        <i class="ki-duotone ki-cross fs-2">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!--begin::Separator-->
                        <div class="separator separator-dashed mb-10"></div>
                        <!--end::Separator-->

                        <!-- Report Tables -->
                        <div class="row g-5 g-xl-10">
                            <!-- Pendapatan Formulir -->
                            <div class="col-xl-6">
                                <!--begin::Card-->
                                <div class="card card-flush h-xl-100">
                                    <!--begin::Header-->
                                    <div class="card-header pt-5">
                                        <h3 class="card-title align-items-start flex-column">
                                            <span class="card-label fw-bold text-gray-900">
                                                <i class="ki-duotone ki-document fs-2 text-primary me-2">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                Pendapatan Formulir
                                            </span>
                                        </h3>
                                    </div>
                                    <!--end::Header-->
                                    <!--begin::Body-->
                                    <div class="card-body pt-0">
                                        <div class="table-responsive">
                                            <table
                                                class="table table-row-bordered table-row-gray-300 align-middle gs-0 gy-3"
                                                id="tableFormulir">
                                                <thead>
                                                    <tr class="fw-bold text-muted bg-light">
                                                        <th class="min-w-30px text-center">#</th>
                                                        <th class="min-w-150px">Jenjang</th>
                                                        <th class="min-w-80px text-center">Jumlah Siswa</th>
                                                        <th class="min-w-120px text-end">Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="bodyFormulir">
                                                    @if (count($pendapatan_formulir['data']) > 0)
                                                        @foreach ($pendapatan_formulir['data'] as $index => $item)
                                                            <tr>
                                                                <td class="text-center">
                                                                    <span
                                                                        class="text-gray-900 fw-bold">{{ $index + 1 }}</span>
                                                                </td>
                                                                <td>
                                                                    <span
                                                                        class="text-gray-800 fw-bold d-block mb-1 fs-6">{{ $item->jenjang }}</span>
                                                                </td>
                                                                <td class="text-center">
                                                                    <span
                                                                        class="badge badge-light-primary fw-bold fs-7">{{ $item->jumlah_siswa }}</span>
                                                                </td>
                                                                <td class="text-end">
                                                                    <span class="text-gray-900 fw-bold fs-6">Rp
                                                                        {{ number_format($item->total_pendapatan, 0, ',', '.') }}</span>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    @else
                                                        <tr>
                                                            <td colspan="4" class="text-center text-muted py-10">
                                                                <i class="ki-duotone ki-file-deleted fs-3x mb-3">
                                                                    <span class="path1"></span>
                                                                    <span class="path2"></span>
                                                                </i>
                                                                <div class="fw-semibold">Tidak ada data</div>
                                                            </td>
                                                        </tr>
                                                    @endif
                                                </tbody>
                                                <tfoot>
                                                    <tr class="fw-bolder text-gray-900 bg-light-primary">
                                                        <th colspan="2" class="text-end fs-6">Subtotal</th>
                                                        <th class="text-center fs-6" id="subtotalSiswaFormulir">
                                                            {{ $pendapatan_formulir['subtotal']['jumlah_siswa'] }}</th>
                                                        <th class="text-end fs-6" id="subtotalFormulir">Rp
                                                            {{ number_format($pendapatan_formulir['subtotal']['total_pendapatan'], 0, ',', '.') }}
                                                        </th>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    </div>
                                    <!--end::Body-->
                                </div>
                                <!--end::Card-->
                            </div>

                            <!-- Pendapatan Daftar Ulang -->
                            <div class="col-xl-6">
                                <!--begin::Card-->
                                <div class="card card-flush h-xl-100">
                                    <!--begin::Header-->
                                    <div class="card-header pt-5">
                                        <h3 class="card-title align-items-start flex-column">
                                            <span class="card-label fw-bold text-gray-900">
                                                <i class="ki-duotone ki-bill fs-2 text-success me-2">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                    <span class="path3"></span>
                                                    <span class="path4"></span>
                                                    <span class="path5"></span>
                                                    <span class="path6"></span>
                                                </i>
                                                Pendapatan Daftar Ulang
                                            </span>
                                        </h3>
                                    </div>
                                    <!--end::Header-->
                                    <!--begin::Body-->
                                    <div class="card-body pt-0">
                                        <div class="table-responsive">
                                            <table
                                                class="table table-row-bordered table-row-gray-300 align-middle gs-0 gy-3"
                                                id="tableDaftarUlang">
                                                <thead>
                                                    <tr class="fw-bold text-muted bg-light">
                                                        <th class="min-w-30px text-center">#</th>
                                                        <th class="min-w-150px">Jenjang</th>
                                                        <th class="min-w-80px text-center">Jumlah Siswa</th>
                                                        <th class="min-w-120px text-end">Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="bodyDaftarUlang">
                                                    @if (count($pendapatan_daftar_ulang['data']) > 0)
                                                        @foreach ($pendapatan_daftar_ulang['data'] as $index => $item)
                                                            <tr>
                                                                <td class="text-center">
                                                                    <span
                                                                        class="text-gray-900 fw-bold">{{ $index + 1 }}</span>
                                                                </td>
                                                                <td>
                                                                    <span
                                                                        class="text-gray-800 fw-bold d-block mb-1 fs-6">{{ $item->jenjang }}</span>
                                                                </td>
                                                                <td class="text-center">
                                                                    <span
                                                                        class="badge badge-light-success fw-bold fs-7">{{ $item->jumlah_siswa }}</span>
                                                                </td>
                                                                <td class="text-end">
                                                                    <span class="text-gray-900 fw-bold fs-6">Rp
                                                                        {{ number_format($item->total_pendapatan, 0, ',', '.') }}</span>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    @else
                                                        <tr>
                                                            <td colspan="4" class="text-center text-muted py-10">
                                                                <i class="ki-duotone ki-file-deleted fs-3x mb-3">
                                                                    <span class="path1"></span>
                                                                    <span class="path2"></span>
                                                                </i>
                                                                <div class="fw-semibold">Tidak ada data</div>
                                                            </td>
                                                        </tr>
                                                    @endif
                                                </tbody>
                                                <tfoot>
                                                    <tr class="fw-bolder text-gray-900 bg-light-success">
                                                        <th colspan="2" class="text-end fs-6">Subtotal</th>
                                                        <th class="text-center fs-6" id="subtotalSiswaDaftarUlang">
                                                            {{ $pendapatan_daftar_ulang['subtotal']['jumlah_siswa'] }}</th>
                                                        <th class="text-end fs-6" id="subtotalDaftarUlang">Rp
                                                            {{ number_format($pendapatan_daftar_ulang['subtotal']['total_pendapatan'], 0, ',', '.') }}
                                                        </th>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    </div>
                                    <!--end::Body-->
                                </div>
                                <!--end::Card-->
                            </div>
                        </div>

                        <!--begin::Separator-->
                        <div class="separator separator-dashed my-10"></div>
                        <!--end::Separator-->

                        <!-- Grand Total -->
                        <div class="row g-5">
                            <!--begin::Col-->
                            <div class="col-xl-4">
                                <div class="card card-bordered">
                                    <div class="card-body p-8">
                                        <div class="d-flex flex-column">
                                            <div class="d-flex align-items-center mb-5">
                                                <i class="ki-duotone ki-notepad-edit fs-3x text-primary me-4">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                </i>
                                                <div class="flex-grow-1">
                                                    <span class="text-gray-500 fw-semibold d-block fs-7">Total Siswa</span>
                                                    <span class="text-gray-800 fw-semibold fs-8">(Formulir)</span>
                                                </div>
                                            </div>
                                            <div class="fw-bolder text-primary fs-2x" id="grandTotalSiswaFormulir">
                                                {{ $pendapatan_formulir['subtotal']['jumlah_siswa'] }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!--end::Col-->

                            <!--begin::Col-->
                            <div class="col-xl-4">
                                <div class="card card-bordered">
                                    <div class="card-body p-8">
                                        <div class="d-flex flex-column">
                                            <div class="d-flex align-items-center mb-5">
                                                <i class="ki-duotone ki-user-tick fs-3x text-success me-4">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                    <span class="path3"></span>
                                                </i>
                                                <div class="flex-grow-1">
                                                    <span class="text-gray-500 fw-semibold d-block fs-7">Total Siswa</span>
                                                    <span class="text-gray-800 fw-semibold fs-8">(Daftar Ulang)</span>
                                                </div>
                                            </div>
                                            <div class="fw-bolder text-success fs-2x" id="grandTotalSiswaDaftarUlang">
                                                {{ $pendapatan_daftar_ulang['subtotal']['jumlah_siswa'] }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!--end::Col-->

                            <!--begin::Col-->
                            <div class="col-xl-4">
                                <div class="card card-bordered"
                                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <div class="card-body p-8">
                                        <div class="d-flex flex-column">
                                            <div class="d-flex align-items-center mb-5">
                                                <i class="ki-duotone ki-wallet fs-3x text-white me-4">
                                                    <span class="path1"></span>
                                                    <span class="path2"></span>
                                                    <span class="path3"></span>
                                                    <span class="path4"></span>
                                                </i>
                                                <div class="flex-grow-1">
                                                    <span class="text-white fw-semibold d-block fs-7">Grand Total</span>
                                                    <span class="text-white opacity-75 fw-semibold fs-8">Pendapatan</span>
                                                </div>
                                            </div>
                                            <div class="fw-bolder text-white fs-2x" id="grandTotal">Rp
                                                {{ number_format($pendapatan_formulir['subtotal']['total_pendapatan'] + $pendapatan_daftar_ulang['subtotal']['total_pendapatan'], 0, ',', '.') }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!--end::Col-->
                        </div>
                    </div>
                    <!--end::Card body-->
                </div>
                <!--end::Card-->
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            let startDate = null;
            let endDate = null;

            // Add cursor pointer style
            $('#dateRange').css('cursor', 'pointer');

            // Initialize DateRangePicker
            $('#dateRange').daterangepicker({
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

            // Handle apply
            $('#dateRange').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('DD/MM/YYYY') + ' - ' + picker.endDate.format(
                    'DD/MM/YYYY'));
                startDate = picker.startDate.format('YYYY-MM-DD');
                endDate = picker.endDate.format('YYYY-MM-DD');
                $('#clearDateRange').show();
                loadData();
            });

            // Handle cancel
            $('#dateRange').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
                startDate = null;
                endDate = null;
                $('#clearDateRange').hide();
                loadData();
            });

            // Handle clear button
            $('#clearDateRange').on('click', function(e) {
                e.stopPropagation();
                $('#dateRange').val('');
                startDate = null;
                endDate = null;
                $(this).hide();
                loadData();
            });

            // Handle reset filter
            $('#resetFilter').on('click', function() {
                $('#dateRange').val('');
                startDate = null;
                endDate = null;
                $('#clearDateRange').hide();
                loadData();
            });

            // Handle export excel
            $('#exportExcel').on('click', function() {
                // Build export URL with filters
                let exportUrl = "{{ route('admin.laporan-pendapatan.export-excel') }}";
                const params = [];

                if (startDate) {
                    params.push('start_date=' + startDate);
                }
                if (endDate) {
                    params.push('end_date=' + endDate);
                }

                if (params.length > 0) {
                    exportUrl += '?' + params.join('&');
                }

                // Open in new window to download
                window.location.href = exportUrl;

                // Show success message
                setTimeout(() => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Export Berhasil!',
                        text: 'File Excel sedang diunduh',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }, 500);
            });

            // Load data via AJAX
            function loadData() {
                // Show loading
                Swal.fire({
                    title: 'Loading...',
                    text: 'Memuat data laporan',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: "{{ route('admin.laporan-pendapatan.data') }}",
                    type: 'GET',
                    data: {
                        start_date: startDate,
                        end_date: endDate
                    },
                    success: function(response) {
                        if (response.success) {
                            updateTableFormulir(response.pendapatan_formulir);
                            updateTableDaftarUlang(response.pendapatan_daftar_ulang);
                            updateGrandTotal(response.pendapatan_formulir, response
                                .pendapatan_daftar_ulang);
                            Swal.close();
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Gagal memuat data'
                        });
                    }
                });
            }

            // Update table formulir
            function updateTableFormulir(data) {
                const tbody = $('#bodyFormulir');
                tbody.empty();

                if (data.data.length > 0) {
                    data.data.forEach((item, index) => {
                        const row = `
                            <tr>
                                <td class="text-center">
                                    <span class="text-gray-900 fw-bold">${index + 1}</span>
                                </td>
                                <td>
                                    <span class="text-gray-800 fw-bold d-block mb-1 fs-6">${item.jenjang}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-light-primary fw-bold fs-7">${item.jumlah_siswa}</span>
                                </td>
                                <td class="text-end">
                                    <span class="text-gray-900 fw-bold fs-6">Rp ${formatNumber(item.total_pendapatan)}</span>
                                </td>
                            </tr>
                        `;
                        tbody.append(row);
                    });
                } else {
                    tbody.append(`
                        <tr>
                            <td colspan="4" class="text-center text-muted py-10">
                                <i class="ki-duotone ki-file-deleted fs-3x mb-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                <div class="fw-semibold">Tidak ada data</div>
                            </td>
                        </tr>
                    `);
                }

                $('#subtotalSiswaFormulir').text(data.subtotal.jumlah_siswa);
                $('#subtotalFormulir').text('Rp ' + formatNumber(data.subtotal.total_pendapatan));
            }

            // Update table daftar ulang
            function updateTableDaftarUlang(data) {
                const tbody = $('#bodyDaftarUlang');
                tbody.empty();

                if (data.data.length > 0) {
                    data.data.forEach((item, index) => {
                        const row = `
                            <tr>
                                <td class="text-center">
                                    <span class="text-gray-900 fw-bold">${index + 1}</span>
                                </td>
                                <td>
                                    <span class="text-gray-800 fw-bold d-block mb-1 fs-6">${item.jenjang}</span>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-light-success fw-bold fs-7">${item.jumlah_siswa}</span>
                                </td>
                                <td class="text-end">
                                    <span class="text-gray-900 fw-bold fs-6">Rp ${formatNumber(item.total_pendapatan)}</span>
                                </td>
                            </tr>
                        `;
                        tbody.append(row);
                    });
                } else {
                    tbody.append(`
                        <tr>
                            <td colspan="4" class="text-center text-muted py-10">
                                <i class="ki-duotone ki-file-deleted fs-3x mb-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                <div class="fw-semibold">Tidak ada data</div>
                            </td>
                        </tr>
                    `);
                }

                $('#subtotalSiswaDaftarUlang').text(data.subtotal.jumlah_siswa);
                $('#subtotalDaftarUlang').text('Rp ' + formatNumber(data.subtotal.total_pendapatan));
            }

            // Update grand total
            function updateGrandTotal(formulir, daftarUlang) {
                $('#grandTotalSiswaFormulir').text(formulir.subtotal.jumlah_siswa);
                $('#grandTotalSiswaDaftarUlang').text(daftarUlang.subtotal.jumlah_siswa);

                const grandTotal = parseFloat(formulir.subtotal.total_pendapatan) + parseFloat(daftarUlang
                    .subtotal.total_pendapatan);
                $('#grandTotal').text('Rp ' + formatNumber(grandTotal));
            }

            // Format number
            function formatNumber(num) {
                return parseFloat(num).toLocaleString('id-ID');
            }
        });
    </script>
@endpush
