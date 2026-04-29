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
                    <div class="card-header">
                        <h3 class="card-title">{{ $page_title }}</h3>
                        <div class="card-toolbar">
                            <a href="{{ route('admin.jenjang.index') }}" class="btn btn-sm btn-light">
                                <i class="ki-outline ki-arrow-left"></i> Kembali ke Jenjang
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <strong>Jenjang:</strong> {{ $jenjang->jenjang }}<br>
                            <strong>Kategori:</strong> {{ $jenjang->jenjangKategori->kategori ?? 'N/A' }}
                        </div>
                        <div class="d-flex gap-2 mb-3">
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modal-config">
                                <i class="ki-outline ki-plus text-light"></i> Tambah Konfigurasi
                            </button>
                            @if($jenjang->age_grouping_active)
                                <button class="btn btn-sm btn-success btn-generate-age-group" data-jenjang-id="{{ $jenjang_id }}">
                                    <i class="ki-outline ki-refresh text-light"></i> Generate Pengelompokan Otomatis
                                </button>
                            @else
                                <button class="btn btn-sm btn-secondary" disabled title="Aktifkan pengelompokan usia di pengaturan jenjang terlebih dahulu">
                                    <i class="ki-outline ki-refresh"></i> Generate Pengelompokan Otomatis
                                </button>
                            @endif
                        </div>
                        <div class="table-responsive mt-3">
                            <table id="tbl_list" class="table table-stripped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Kelompok</th>
                                        <th>Rentang Usia</th>
                                        <th>Urutan</th>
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

    <div class="modal fade" tabindex="-1" id="modal-config">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Input Form</h3>
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                </div>
                <form action="{{ route('admin.age-group-config.store') }}" method="post">
                    @csrf
                    <input type="hidden" name="jenjang_id" value="{{ $jenjang_id }}">
                    <input type="hidden" name="id" id="config-id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="group_name" name="group_name" placeholder="" required />
                                    <label for="group_name">Nama Kelompok</label>
                                    <small class="text-muted">Contoh: KB, TK A, TK B</small>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-floating mb-3">
                                    <input type="number" class="form-control" id="order" name="order" placeholder="" value="0" min="0" />
                                    <label for="order">Urutan</label>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="form-floating mb-3">
                                    <input type="number" class="form-control" id="min_age_months" name="min_age_months" placeholder="" required min="0" />
                                    <label for="min_age_months">Usia Minimum (Bulan)</label>
                                    <small class="text-muted">Contoh: 24 untuk 2 tahun</small>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-floating mb-3">
                                    <input type="number" class="form-control" id="max_age_months" name="max_age_months" placeholder="" required min="0" />
                                    <label for="max_age_months">Usia Maksimum (Bulan)</label>
                                    <small class="text-muted">Contoh: 47 untuk 3 tahun 11 bulan</small>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="form-check form-switch">
                                    <input type="hidden" name="is_active" value="0">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                                    <label class="form-check-label" for="is_active">
                                        Aktif
                                    </label>
                                </div>
                            </div>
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
                    url: '{{ route('admin.age-group-config.index') }}',
                    data: function(d) {
                        d.jenjang_id = {{ $jenjang_id }};
                    }
                },
                order: [[3, 'ASC']],
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'group_name'
                    },
                    {
                        data: 'age_range',
                        orderable: false
                    },
                    {
                        data: 'order'
                    },
                    {
                        data: 'is_active',
                        render: function(data, type, row) {
                            return data ? '<span class="badge bg-success">Aktif</span>' :
                                '<span class="badge bg-secondary">Nonaktif</span>';
                        }
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false
                    },
                ]
            });
        });

        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id');
            $.post("{{ route('admin.age-group-config.get-data') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    id: id
                },
                function(data) {
                    $('#config-id').val(data.id);
                    $('#group_name').val(data.group_name);
                    $('#min_age_months').val(data.min_age_months);
                    $('#max_age_months').val(data.max_age_months);
                    $('#order').val(data.order);
                    $('#is_active').prop('checked', data.is_active == 1);
                    $('input[name="is_active"][type="hidden"]').val(data.is_active == 1 ? '0' : '0');
                    
                    // Change form action to update
                    $('form').attr('action', '{{ route("admin.age-group-config.update", ":id") }}'.replace(':id', data.id));
                    $('form').append('<input type="hidden" name="_method" value="PUT">');
                }, 'json');
        });

        $(document).on('click', '.btn-delete', function() {
            const id = $(this).data('id');
            Swal.fire({
                title: "Anda Yakin?",
                text: "Data yang sudah terhapus tidak dapat dikembalikan!",
                showCancelButton: true,
                confirmButtonColor: "#DD6B55",
                confirmButtonText: "Ya, hapus sekarang!",
                cancelButtonText: "Tidak, batalkan hapus!",
            }).then((button) => {
                if (button.isConfirmed) {
                    window.open(`{{ route('admin.age-group-config.destroy', ':id') }}`.replace(':id', id), "_self");
                }
            });
        });

        $("#modal-config").on("hidden.bs.modal", function() {
            $('#config-id').val("");
            $('#group_name').val("");
            $('#min_age_months').val("");
            $('#max_age_months').val("");
            $('#order').val("0");
            $('#is_active').prop('checked', true);
            $('input[name="is_active"][type="hidden"]').val('0');
            $('form').attr('action', '{{ route("admin.age-group-config.store") }}');
            $('input[name="_method"]').remove();
        });

        // Handle Generate Pengelompokan Otomatis
        $(document).on('click', '.btn-generate-age-group', function() {
            const jenjangId = $(this).data('jenjang-id');
            const $button = $(this);
            const originalHtml = $button.html();

            if (!jenjangId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Peringatan',
                    text: 'Jenjang ID tidak ditemukan',
                });
                return;
            }

            Swal.fire({
                title: 'Generate Pengelompokan Usia?',
                text: 'Sistem akan mengupdate kelompok usia untuk semua siswa di jenjang ini berdasarkan konfigurasi yang ada.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Generate',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading state
                    $button.prop('disabled', true).html('<i class="ki-outline ki-loading fs-4 me-2"></i>Memproses...');

                    Swal.fire({
                        title: 'Memproses...',
                        text: 'Mohon tunggu, sistem sedang memproses pengelompokan usia',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            Swal.showLoading();
                        },
                    });

                    $.ajax({
                        url: '{{ route("admin.age-grouping.generate.jenjang", ":jenjangId") }}'.replace(':jenjangId', jenjangId),
                        method: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                        },
                        success: function(response) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message || 'Pengelompokan usia berhasil di-generate',
                                timer: 3000,
                                timerProgressBar: true,
                            });
                        },
                        error: function(xhr) {
                            let errorMessage = 'Terjadi kesalahan saat memproses pengelompokan usia';
                            
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMessage = xhr.responseJSON.message;
                            } else if (xhr.responseText) {
                                try {
                                    const errorData = JSON.parse(xhr.responseText);
                                    if (errorData.message) {
                                        errorMessage = errorData.message;
                                    }
                                } catch (e) {
                                    // Keep default message
                                }
                            }

                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: errorMessage,
                            });
                        },
                        complete: function() {
                            // Reset button state
                            $button.prop('disabled', false).html(originalHtml);
                        }
                    });
                }
            });
        });
    </script>
@endpush

