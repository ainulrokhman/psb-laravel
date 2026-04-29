@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modal-kategori">
                            <i class="ki-outline ki-plus text-light"></i> Add
                        </button>
                        <div class="table-responsive">
                            <table id="tbl_list" class="table table-stripped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Kategori</th>
                                        <th>Status</th>
                                        <th>Jumlah Pengguna</th>
                                        <th>Tanggal Dibuat</th>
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

    <div class="modal fade" tabindex="-1" id="modal-kategori">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Input Form</h3>

                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                </div>

                <form action="{{ route('admin.kategori.save') }}" method="post">
                    @csrf
                    <input type="hidden" name="id" id="kategori-id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="kategori" name="kategori"
                                        placeholder="" />
                                    <label for="kategori" class="text-capitalize">Kategori</label>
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
                ajax: '{{ route('admin.kategori.index') }}',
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
                        data: 'kategori'
                    },
                    {
                        data: 'status',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'user_count',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'created_at'
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false
                    }
                ]
            });
        });

        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id')
            $.post("{{ route('admin.kategori.detail') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    id: id
                },
                function(data) {
                    $('#kategori-id').val(data.id)
                    $('#kategori').val(data.kategori)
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
                    window.open(`/kategori/delete/${id}`, "_self")
                }
            })
        })

        $(document).on('click', '.btn-toggle-enabled', function() {
            const id = $(this).data('id')
            const currentStatus = $(this).data('enabled')
            const newStatus = currentStatus ? 0 : 1
            const statusText = newStatus ? 'mengaktifkan' : 'menonaktifkan'
            
            swal.fire({
                title: "Anda Yakin?",
                text: `Apakah Anda yakin ingin ${statusText} kategori ini?`,
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                confirmButtonText: "Ya, lanjutkan!",
                cancelButtonText: "Tidak, batalkan!",
            }).then((button) => {
                if (button.isConfirmed) {
                    $.post("{{ route('admin.kategori.toggle-enabled') }}", {
                        _method: 'POST',
                        _token: '{{ csrf_token() }}',
                        id: id,
                        enabled: newStatus
                    }, function(response) {
                        if (response.success) {
                            $('#tbl_list').DataTable().ajax.reload(null, false);
                            swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: response.message
                            });
                        } else {
                            swal.fire({
                                icon: 'error',
                                title: 'Gagal!',
                                text: response.message || 'Terjadi kesalahan'
                            });
                        }
                    }, 'json').fail(function() {
                        swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: 'Terjadi kesalahan saat memproses permintaan'
                        });
                    });
                }
            })
        })

        $("#modal-kategori").on("hidden.bs.modal", function() {
            $('#kategori-id').val("")
            $('#kategori').val("")
        });
    </script>
@endpush
