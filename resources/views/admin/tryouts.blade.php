@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#show-user">
                            <i class="ki-outline ki-plus text-light"></i> Add
                        </button>
                        <div class="table-responsive">
                            <table id="tbl_list" class="table table-stripped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Judul</th>
                                        <th>Deskripsi</th>
                                        <th>Kategori</th>
                                        <th>Harga</th>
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
        <div class="modal-dialog modal-lg">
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

                <form action="" method="post">
                    @csrf
                    <input type="hidden" name="id" id="tryout-id">
                    <div class="modal-body">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="judul" name="judul" placeholder="" />
                            <label for="judul" class="text-capitalize">judul</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="deskripsi" name="deskripsi" placeholder="" />
                            <label for="deskripsi" class="text-capitalize">deskripsi</label>
                        </div>
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="form-floating">
                                    <select class="form-select" id="kategori" name="kategori">
                                        <option selected disabled>Pilih Kategori</option>
                                        <option>tryout</option>
                                        <option>maqra</option>
                                    </select>
                                    <label for="kategori">Kategori</label>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-floating">
                                    <input type="number" class="form-control" id="harga" name="harga"
                                        placeholder="" />
                                    <label for="harga" class="text-capitalize">harga</label>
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
    {{-- <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.js"></script>
    <script src="https://cdn.datatables.net/1.10.16/js/jquery.dataTables.min.js"></script>
    <link href="https://cdn.datatables.net/1.10.16/css/jquery.dataTables.min.css" rel="stylesheet"> --}}
    <script type="text/javascript">
        $(document).ready(function() {
            $('#tbl_list').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('admin.tryouts.index') }}',
                order: [
                    [3, 'ASC']
                ],
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'title'
                    },
                    {
                        data: 'description'
                    },
                    {
                        data: 'category'
                    },
                    {
                        data: 'price'
                    },
                    {
                        data: 'action'
                    },

                ]
            });
        });
        $("#show-user").on("hidden.bs.modal", function() {
            $('#tryout-id').val("")
            $('#judul').val("")
            $('#deskripsi').val("")
            $('#kategori').val("Pilih Kategori")
            $('#harga').val("")
        });
        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id')
            $.post("{{ route('admin.tryouts.get') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    id: id
                },
                function(data) {
                    $('#tryout-id').val(data.id)
                    $('#judul').val(data.title)
                    $('#deskripsi').val(data.description)
                    $('#kategori').val(data.category).change()
                    $('#harga').val(data.price)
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
                    window.open(`/tryouts/delete/${id}`, "_self")
                }
            })
        })
    </script>
@endpush
