@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                <div class="card">
                    <div class="card-body">
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modal-jenjang">
                            <i class="ki-outline ki-plus text-light"></i> Add
                        </button>
                        <div class="table-responsive">
                            <table id="tbl_list" class="table table-stripped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Kode</th>
                                        <th>Jenjang</th>
                                        <th>Kategori</th>
                                        <th>Titip Akte</th>
                                        <th>DU</th>
                                        <th>Lengkapi Profile</th>
                                        <th>Form Surat Pernyataan</th>
                                        <th>Pengelompokan Usia</th>
                                        <th>Biaya Formulir</th>
                                        <th>Status</th>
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

    <div class="modal fade" tabindex="-1" id="modal-jenjang">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title" id="modal-title-text">Tambah Jenjang Baru</h3>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                </div>

                <form action="{{ route('admin.jenjang.save') }}" method="post">
                    @csrf
                    <input type="hidden" name="id" id="jenjang-id">
                    <div class="modal-body">
                        <!-- Informasi Dasar -->
                        <div class="row mb-7">
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold">
                                    Kategori Jenjang <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="jenjang_kategori_id" name="jenjang_kategori_id" required>
                                    <option value="" selected disabled>Pilih Kategori</option>
                                    @foreach ($jenjang_kategori as $item)
                                        <option value="{{ $item->id }}">{{ $item->kategori }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold">
                                    Kode
                                </label>
                                <input type="text" class="form-control" id="kode" name="kode"
                                    placeholder="Contoh: 01, 02, 10" pattern="[0-9]{1,2}" maxlength="2" />
                                <div class="form-text">1-2 digit angka (0-99)</div>
                            </div>
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold">
                                    Nama Jenjang <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="jenjang" name="jenjang"
                                    placeholder="Contoh: KB, TK A, SMPIT PUTRA" required />
                            </div>
                        </div>

                        <div class="separator separator-dashed my-5"></div>

                        <!-- Status & Fitur -->
                        <div class="row g-4">
                            <div class="col-lg-6">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input type="hidden" name="is_active" value="0">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                        value="1" checked>
                                    <label class="form-check-label" for="is_active">Aktif</label>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input type="hidden" name="titip_akte" value="0">
                                    <input class="form-check-input" type="checkbox" id="titip_akte" name="titip_akte"
                                        value="1">
                                    <label class="form-check-label" for="titip_akte">Titip Akte</label>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input type="hidden" name="du_active" value="0">
                                    <input class="form-check-input" type="checkbox" id="du_active" name="du_active"
                                        value="1">
                                    <label class="form-check-label" for="du_active">DU Aktif</label>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input type="hidden" name="profile_active" value="0">
                                    <input class="form-check-input" type="checkbox" id="profile_active"
                                        name="profile_active" value="1">
                                    <label class="form-check-label" for="profile_active">Profile Aktif</label>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-check form-switch form-check-custom form-check-solid">
                                    <input type="hidden" name="parent_readiness_form_active" value="0">
                                    <input class="form-check-input" type="checkbox" id="parent_readiness_form_active"
                                        name="parent_readiness_form_active" value="1" checked>
                                    <label class="form-check-label" for="parent_readiness_form_active">Form Surat
                                        Pernyataan Aktif</label>
                                </div>
                            </div>
                        </div>

                        <div class="separator separator-dashed my-5"></div>

                        <!-- Pengelompokan Usia -->
                        <div class="mb-4">
                            <div class="form-check form-switch form-check-custom form-check-solid mb-3">
                                <input type="hidden" name="age_grouping_active" value="0">
                                <input class="form-check-input" type="checkbox" id="age_grouping_active"
                                    name="age_grouping_active" value="1">
                                <label class="form-check-label fw-semibold" for="age_grouping_active">
                                    Pengelompokan Usia Aktif
                                </label>
                            </div>
                            <div id="age-grouping-date-wrapper" style="display: none;" class="ms-8">
                                <label class="form-label fw-semibold">
                                    Tanggal Referensi <span class="text-danger">*</span>
                                </label>
                                <input type="date" class="form-control" id="age_grouping_reference_date"
                                    name="age_grouping_reference_date" value="2026-04-01" />
                                <div class="form-text">Tanggal yang digunakan untuk menghitung usia</div>
                            </div>
                            <div id="age-grouping-config-wrapper" style="display: none;" class="mt-3 ms-8">
                                <a href="#" class="btn btn-sm btn-light-primary btn-manage-config"
                                    data-jenjang-id="">
                                    <i class="ki-outline ki-settings me-2"></i>Kelola Konfigurasi Kelompok Usia
                                </a>
                            </div>
                        </div>

                        <div class="separator separator-dashed my-5"></div>

                        {{-- Biaya Pendaftaran per Jenjang --}}
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Biaya Formulir Khusus Jenjang</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="form_cost_jenjang" name="form_cost"
                                    min="0" placeholder="Kosong = ikut setting global" />
                            </div>
                            <div class="form-text text-muted">
                                <i class="ki-outline ki-information-2 fs-7 me-1"></i>
                                Biarkan kosong untuk menggunakan biaya global dari halaman Settings.
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <link href="assets/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
    <script src="assets/plugins/custom/datatables/datatables.bundle.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $('#tbl_list').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('admin.jenjang.index') }}',
                order: [
                    [1, 'ASC']
                ],
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'kode',
                        render: function(data, type, row) {
                            return data || row.id;
                        }
                    },
                    {
                        data: 'jenjang'
                    },
                    {
                        data: 'kategori'
                    },
                    {
                        data: 'titip_akte',
                        render: function(data, type, row) {
                            return data ? '<span class="badge bg-info">Ya</span>' :
                                '<span class="badge bg-secondary">Tidak</span>';
                        }
                    },
                    {
                        data: 'du_active',
                        render: function(data, type, row) {
                            return data ? '<span class="badge bg-success">Aktif</span>' :
                                '<span class="badge bg-secondary">Nonaktif</span>';
                        }
                    },
                    {
                        data: 'profile_active',
                        render: function(data, type, row) {
                            return data ? '<span class="badge bg-success">Aktif</span>' :
                                '<span class="badge bg-secondary">Nonaktif</span>';
                        }
                    },
                    {
                        data: 'parent_readiness_form_active',
                        render: function(data, type, row) {
                            return (data === undefined || data) ?
                                '<span class="badge bg-success">Aktif</span>' :
                                '<span class="badge bg-secondary">Nonaktif</span>';
                        }
                    },
                    {
                        data: 'age_grouping_active',
                        render: function(data, type, row) {
                            return data ? '<span class="badge bg-success">Aktif</span>' :
                                '<span class="badge bg-secondary">Nonaktif</span>';
                        }
                    },
                    {
                        data: 'biaya_formulir',
                        name: 'biaya_formulir',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'is_active',
                        render: function(data, type, row) {
                            return data ? '<span class="badge bg-success">Aktif</span>' :
                                '<span class="badge bg-danger">Tidak Aktif</span>';
                        }
                    },
                    {
                        data: 'action'
                    },

                ]
            });
        });
        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id')
            $.post("{{ route('admin.jenjang.detail') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    id: id
                },
                function(data) {
                    // Update modal title
                    $('#modal-title-text').text('Edit Jenjang: ' + data.jenjang);

                    $('#jenjang-id').val(data.id)
                    $('#jenjang_kategori_id').val(data.jenjang_kategori_id).change()
                    $('#kode').val(data.kode || '')
                    $('#jenjang').val(data.jenjang)
                    $('#is_active').prop('checked', data.is_active == 1)
                    $('input[name="is_active"][type="hidden"]').val('0')
                    $('#titip_akte').prop('checked', data.titip_akte == 1)
                    $('input[name="titip_akte"][type="hidden"]').val('0')
                    $('#du_active').prop('checked', data.du_active == 1)
                    $('input[name="du_active"][type="hidden"]').val('0')
                    $('#profile_active').prop('checked', data.profile_active == 1)
                    $('input[name="profile_active"][type="hidden"]').val('0')
                    $('#parent_readiness_form_active').prop('checked', data.parent_readiness_form_active ===
                        undefined || data.parent_readiness_form_active == 1)
                    $('input[name="parent_readiness_form_active"][type="hidden"]').val('0')
                    $('#age_grouping_active').prop('checked', data.age_grouping_active == 1)
                    $('input[name="age_grouping_active"][type="hidden"]').val('0')
                    $('#age_grouping_reference_date').val(data.age_grouping_reference_date || '2026-04-01')
                    // Biaya formulir per jenjang
                    $('#form_cost_jenjang').val(data.form_cost !== null && data.form_cost !== undefined ? data.form_cost : '')

                    // Toggle age grouping fields visibility
                    toggleAgeGroupingFields(data.age_grouping_active == 1);

                    // Update manage config button
                    if (data.id) {
                        const configUrl = '{{ route('admin.age-group-config.index') }}?jenjang_id=' + data.id;
                        $('.btn-manage-config').attr('href', configUrl).attr('data-jenjang-id', data.id);
                        if (data.age_grouping_active == 1) {
                            $('.btn-manage-config').show();
                        } else {
                            $('.btn-manage-config').hide();
                        }
                    }
                }, 'json');
        })
        $(document).on('click', '.btn-delete', function() {
            const id = $(this).data('id')
            swal.fire({
                title: "Anda Yakin?",
                text: "Data yang sudah terhapus tidak dapat dikembalikan!",
                showCancelButton: true,
                confirmButtonColor: "#DD6B55",
                confirmButtonText: "Ya, hapus sekarang!",
                cancelButtonText: "Tidak, batalkan hapus!",
            }).then((button) => {
                if (button.isConfirmed) {
                    window.location.href = `/admin/jenjang/delete/${id}`
                }
            })
        })
        $("#modal-jenjang").on("hidden.bs.modal", function() {
            // Reset modal title
            $('#modal-title-text').text('Tambah Jenjang Baru');

            $('#jenjang-id').val("")
            $('#jenjang_kategori_id').val("").change()
            $('#kode').val("")
            $('#jenjang').val("")
            $('#is_active').prop('checked', true)
            $('input[name="is_active"][type="hidden"]').val('0')
            $('#titip_akte').prop('checked', false)
            $('input[name="titip_akte"][type="hidden"]').val('0')
            $('#du_active').prop('checked', false)
            $('input[name="du_active"][type="hidden"]').val('0')
            $('#profile_active').prop('checked', false)
            $('input[name="profile_active"][type="hidden"]').val('0')
            $('#parent_readiness_form_active').prop('checked', true)
            $('input[name="parent_readiness_form_active"][type="hidden"]').val('1')
            $('#age_grouping_active').prop('checked', false)
            $('input[name="age_grouping_active"][type="hidden"]').val('0')
            $('#age_grouping_reference_date').val('2026-04-01')
            $('#form_cost_jenjang').val('')
            toggleAgeGroupingFields(false);
            $('form')[0].reset(); // Reset form validation
        });

        // Toggle age grouping fields visibility
        function toggleAgeGroupingFields(isActive) {
            if (isActive) {
                $('#age-grouping-date-wrapper').slideDown(300);
                $('#age-grouping-config-wrapper').slideDown(300);
            } else {
                $('#age-grouping-date-wrapper').slideUp(300);
                $('#age-grouping-config-wrapper').slideUp(300);
            }
        }

        // Toggle on checkbox change
        $(document).on('change', '#age_grouping_active', function() {
            const isChecked = $(this).is(':checked');
            toggleAgeGroupingFields(isChecked);

            // Show/hide manage config button
            if (isChecked && $('#jenjang-id').val()) {
                const jenjangId = $('#jenjang-id').val();
                const configUrl = '{{ route('admin.age-group-config.index') }}?jenjang_id=' + jenjangId;
                $('.btn-manage-config').attr('href', configUrl).attr('data-jenjang-id', jenjangId);
            }
        });

        // Format kode menjadi 2 digit dengan leading zero saat blur
        $(document).on('blur', '#kode', function() {
            const value = $(this).val().trim();
            if (value && value !== '') {
                const numValue = parseInt(value);
                if (!isNaN(numValue) && numValue >= 0 && numValue <= 99) {
                    $(this).val(String(numValue).padStart(2, '0'));
                } else {
                    $(this).val('');
                }
            }
        });

        // Hanya allow angka pada input kode
        $(document).on('keypress', '#kode', function(e) {
            const char = String.fromCharCode(e.which);
            if (!/[0-9]/.test(char)) {
                e.preventDefault();
            }
        });
    </script>
@endpush
