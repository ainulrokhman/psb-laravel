@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#show-user">
                                    <i class="ki-outline ki-plus text-light"></i> Buat Item Biaya
                                </button>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex justify-content-end gap-2">
                                    <div class="form-floating" style="width: 250px;">
                                        <select class="form-select" id="jenjang-filter">
                                            <option value="">Semua Jenjang</option>
                                            @foreach ($jenjang as $j)
                                                <option value="{{ $j->id }}">
                                                    {{ $j->jenjangKategori->kategori ?? '' }} - {{ $j->jenjang }}</option>
                                            @endforeach
                                        </select>
                                        <label for="jenjang-filter">Filter Jenjang</label>
                                    </div>
                                    <div class="form-floating" style="width: 250px;">
                                        <select class="form-select" id="age-group-filter">
                                            <option value="">Semua Kelompok Usia</option>
                                        </select>
                                        <label for="age-group-filter">Filter Kelompok Usia</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table id="tbl_list" class="table table-stripped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Item Biaya</th>
                                        <th>Kategori</th>
                                        <th>Kelompok</th>
                                        <th>Jenjang</th>
                                        <th>Kelompok Usia</th>
                                        <th>Nominal</th>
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

    <div class="modal fade" tabindex="-1" id="show-user">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Input Form</h3>

                    <!--begin::Close-->
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                    <!--end::Close-->
                </div>

                <form id="biaya-form" action="{{ route('admin.keuangan.biaya.update') }}" method="post">
                    @csrf
                    <input type="hidden" name="id" id="data-id">
                    <div class="modal-body">
                        <div class="form-floating mb-3">
                            <select class="form-select" id="item" name="item">
                                <option selected disabled>Pilih Item</option>
                                @foreach ($item as $i)
                                    <option value="{{ $i->id }}">{{ $i->name }}</option>
                                @endforeach
                            </select>
                            <label for="item">Item</label>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="kategori" name="kategori">
                                        <option selected disabled>Pilih Kategori</option>
                                        <option value="SPP">SPP</option>
                                        <option value="DU">DU</option>
                                    </select>
                                    <label class="text-capitalize" for="kategori">kategori</label>
                                </div>
                            </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="gender" name="gender">
                                        <option value="" selected>Semua Gender</option>
                                        <option value="Laki-laki">Laki-laki</option>
                                        <option value="Perempuan">Perempuan</option>
                                    </select>
                                    <label for="gender">Gender</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="student_kategori_id" name="student_kategori_id">
                                        <option value="" selected>Semua Kategori</option>
                                        @foreach ($kategori as $k)
                                            <option value="{{ $k->id }}">{{ $k->kategori }}</option>
                                        @endforeach
                                    </select>
                                    <label for="student_kategori_id">Kategori Siswa</label>
                                </div>
                            </div>
                        </div>
                        <div class="form-floating mb-3">
                            <select class="form-select" id="jenjang" name="jenjang" required>
                                <option selected disabled value="">Pilih Jenjang</option>
                                @foreach ($jenjang as $j)
                                    <option value="{{ $j->id }}">{{ $j->jenjangKategori->kategori ?? '' }} -
                                        {{ $j->jenjang }}</option>
                                @endforeach
                            </select>
                            <label for="jenjang">Jenjang <span class="text-danger">*</span></label>
                        </div>
                        <div class="form-floating mb-3" id="age-group-wrapper" style="display: none;">
                            <select class="form-select" id="age_group_config_id" name="age_group_config_id">
                                <option value="">Semua Kelompok Usia</option>
                            </select>
                            <label for="age_group_config_id">Kelompok Usia</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="nominal" name="nominal"
                                placeholder="Masukkan nominal" />
                            <label class="text-capitalize" for="nominal">nominal</label>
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
@endsection
@push('scripts')
    <link href="assets/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
    <script src="assets/plugins/custom/datatables/datatables.bundle.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $('#tbl_list').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('admin.keuangan.biaya') }}',
                    data: function(d) {
                        d.jenjang_filter = $('#jenjang-filter').val();
                        d.age_group_filter = $('#age-group-filter').val();
                    }
                },
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'biaya_item.name',
                    },
                    {
                        data: "category",
                    },
                    {
                        data: "group",
                    },
                    {
                        data: null,
                        render: function(data, type, row) {
                            if (!row.jenjang || !row.jenjang.id) {
                                return 'Semua Jenjang';
                            }
                            return (row.jenjang && row.jenjang.jenjang_kategori) ?
                                row.jenjang.jenjang_kategori.kategori + ' - ' + row.jenjang
                                .jenjang :
                                (row.jenjang ? row.jenjang.jenjang : 'Semua Jenjang');
                        }
                    },
                    {
                        data: "age_group",
                    },
                    {
                        data: "nominal",
                    },
                    {
                        data: 'action'
                    },

                ]
            });

            // Handle jenjang filter change
            $('#jenjang-filter').on('change', function() {
                loadAgeGroupsForFilter($(this).val());
                $('#tbl_list').DataTable().ajax.reload();
            });

            // Handle age group filter change
            $('#age-group-filter').on('change', function() {
                $('#tbl_list').DataTable().ajax.reload();
            });

            // Load age groups for filter on page load if jenjang filter is set
            if ($('#jenjang-filter').val()) {
                loadAgeGroupsForFilter($('#jenjang-filter').val());
            }
        });

        // Function to load age groups for filter dropdown
        function loadAgeGroupsForFilter(jenjangId) {
            if (!jenjangId) {
                $('#age-group-filter').html('<option value="">Semua Kelompok Usia</option>');
                return;
            }

            $.ajax({
                url: '{{ route('admin.keuangan.biaya') }}',
                method: 'GET',
                data: {
                    get_age_groups: true,
                    jenjang_id: jenjangId
                },
                success: function(response) {
                    if (response.success && response.age_groups.length > 0) {
                        let options = '<option value="">Semua Kelompok Usia</option>';
                        response.age_groups.forEach(function(group) {
                            options += '<option value="' + group.id + '">' + group.name + '</option>';
                        });
                        $('#age-group-filter').html(options);
                    } else {
                        $('#age-group-filter').html('<option value="">Semua Kelompok Usia</option>');
                    }
                },
                error: function() {
                    $('#age-group-filter').html('<option value="">Semua Kelompok Usia</option>');
                }
            });
        }
        $("#show-user").on("hidden.bs.modal", function() {
            // Reset form when modal is closed
            $('#biaya-form')[0].reset();
            $('#data-id').val('');
            $('#gender').val('').change();
            $('#student_kategori_id').val('').change();
            $('#age-group-wrapper').hide();
            $('#age_group_config_id').html('<option value="">Semua Kelompok Usia</option>');
        });

        // Load age groups when jenjang is selected in form
        $(document).on('change', '#jenjang', function() {
            const jenjangId = $(this).val();
            if (jenjangId) {
                loadAgeGroupsForForm(jenjangId);
            } else {
                $('#age-group-wrapper').hide();
                $('#age_group_config_id').html('<option value="">Semua Kelompok Usia</option>');
            }
        });

        // Function to load age groups for form dropdown
        function loadAgeGroupsForForm(jenjangId, callback) {
            $.ajax({
                url: '{{ route('admin.keuangan.biaya') }}',
                method: 'GET',
                data: {
                    get_age_groups: true,
                    jenjang_id: jenjangId
                },
                success: function(response) {
                    if (response.success && response.age_groups.length > 0) {
                        let options = '<option value="">Semua Kelompok Usia</option>';
                        response.age_groups.forEach(function(group) {
                            options += '<option value="' + group.id + '">' + group.name + '</option>';
                        });
                        $('#age_group_config_id').html(options);
                        $('#age-group-wrapper').show();
                        if (callback) callback();
                    } else {
                        $('#age-group-wrapper').hide();
                        $('#age_group_config_id').html('<option value="">Semua Kelompok Usia</option>');
                        if (callback) callback();
                    }
                },
                error: function() {
                    $('#age-group-wrapper').hide();
                    $('#age_group_config_id').html('<option value="">Semua Kelompok Usia</option>');
                    if (callback) callback();
                }
            });
        }

        // Format nominal input with thousands separator
        $(document).on('input', '#nominal', function() {
            let value = $(this).val().replace(/[^\d]/g, '');
            if (value) {
                let formatted = parseInt(value).toLocaleString('id-ID');
                $(this).val(formatted);
            }
        });

        // Form validation and formatting before submission
        $('#biaya-form').on('submit', function(e) {
            // Validate required fields
            let isValid = true;
            let errorMessages = [];

            // Check jenjang field
            if (!$('#jenjang').val()) {
                isValid = false;
                errorMessages.push('Jenjang wajib diisi');
                $('#jenjang').addClass('is-invalid');
            } else {
                $('#jenjang').removeClass('is-invalid');
            }

            // Check other required fields
            if (!$('#item').val()) {
                isValid = false;
                errorMessages.push('Item wajib diisi');
                $('#item').addClass('is-invalid');
            } else {
                $('#item').removeClass('is-invalid');
            }

            if (!$('#kategori').val()) {
                isValid = false;
                errorMessages.push('Kategori wajib diisi');
                $('#kategori').addClass('is-invalid');
            } else {
                $('#kategori').removeClass('is-invalid');
            }

            if (!$('#nominal').val()) {
                isValid = false;
                errorMessages.push('Nominal wajib diisi');
                $('#nominal').addClass('is-invalid');
            } else {
                $('#nominal').removeClass('is-invalid');
            }

            if (!isValid) {
                e.preventDefault();
                Swal.fire({
                    title: 'Form Tidak Lengkap!',
                    html: errorMessages.join('<br>'),
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
                return false;
            }

            // Remove formatting from nominal
            let nominalValue = $('#nominal').val().replace(/[^\d]/g, '');
            $('#nominal').val(nominalValue);
        });

        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id')
            $.post(`{{ route('admin.keuangan.biaya', '') }}/${id}`, {
                    _token: '{{ csrf_token() }}',
                },
                function(data) {
                    $('#item').val(data.biaya_item_id).change()
                    $('#kategori').val(data.category)
                    // Legacy mapping: if new columns are null, try to infer from 'group'
                    let gender = data.gender;
                    let katId = data.student_kategori_id;

                    if (!gender && !katId && data.group) {
                        // Check if group is a gender
                        if (['Laki-laki', 'Perempuan'].includes(data.group)) {
                            gender = data.group;
                        } else if (data.group !== 'Semua' && data.group !== 'Semua Gender') {
                            // Try to find category ID by name in the select options
                            $("#student_kategori_id option").each(function() {
                                if ($(this).text() === data.group) {
                                    katId = $(this).val();
                                }
                            });
                        }
                    }

                    $('#gender').val(gender)
                    $('#student_kategori_id').val(katId)
                    $('#jenjang').val(data.jenjang_id).change()

                    // Load age groups for selected jenjang, then set the value
                    if (data.jenjang_id) {
                        loadAgeGroupsForForm(data.jenjang_id, function() {
                            if (data.age_group_config && data.age_group_config.id) {
                                $('#age_group_config_id').val(data.age_group_config.id);
                            } else {
                                $('#age_group_config_id').val('');
                            }
                        });
                    }

                    // Format nominal when editing
                    let formattedNominal = parseInt(data.nominal).toLocaleString('id-ID');
                    $('#nominal').val(formattedNominal)
                    $('#data-id').val(data.id)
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
                    window.open(`{{ route('admin.keuangan.biaya.delete', '') }}/${id}`, "_self")
                }
            })
        })
    </script>
@endpush
