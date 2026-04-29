@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#show-user">
                            <i class="ki-outline ki-plus text-light"></i> Buat Pernyataan
                        </button>
                        <div class="table-responsive">
                            <table id="tbl_list" class="table table-stripped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Pernyataan</th>
                                        <th>Kategori</th>
                                        <th>Jenjang</th>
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

                <form action="{{ route('admin.note.update') }}" method="post">
                    @csrf
                    <input type="hidden" name="id" id="data-id">
                    <div class="modal-body">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="pernyataan" name="pernyataan" />
                            <label for="pernyataan">Pernyataan</label>
                        </div>
                        <div class="form-floating mb-3">
                            <select class="form-select" id="category" name="category">
                                <option selected disabled>Pilih salah satu</option>
                                <option value="keuangan">keuangan</option>
                            </select>
                            <label for="category">Category</label>
                        </div>
                        <div class="form-floating mb-3">
                            <select class="form-select" id="jenjang_id" name="jenjang_id">
                                <option value="">Semua Jenjang</option>
                                @foreach ($jenjang as $item)
                                    <optgroup label="{{ $item->kategori }}">
                                        @foreach ($item->jenjang as $j)
                                            <option value="{{ $j->id }}">{{ $j->jenjang }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <label for="jenjang_id">Jenjang</label>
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
                ajax: '{{ route('admin.note.index') }}',
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'name',
                    },
                    {
                        data: "category",
                    },
                    {
                        data: "jenjang_name",
                        name: "jenjang_name",
                    },
                    {
                        data: 'action'
                    },

                ]
            });
        });
        $("#show-user").on("hidden.bs.modal", function() {
            $('#data-id').val("")
            $('#pernyataan').val("")
            $('#category').val("Pilih salah satu")
            $('#jenjang_id').val("")
        });
        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id')
            $.post("{{ route('admin.note.get') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    id: id
                },
                function(data) {
                    $('#data-id').val(data.id)
                    $('#pernyataan').val(data.name)
                    $('#category').val(data.category).change()
                    $('#jenjang_id').val(data.jenjang_id || "").change()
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
                    window.open(`{{ url('admin/note/delete') }}/${id}`, "_self")
                }
            })
        })
    </script>
@endpush
