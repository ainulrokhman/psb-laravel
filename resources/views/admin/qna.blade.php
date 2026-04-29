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
                                        <th>Pertanyaan dan Jawaban</th>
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

                <form action="" method="post">
                    @csrf
                    <input type="hidden" name="id" id="qna-id">
                    <div class="modal-body">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="question" name="question" />
                            <label for="pertanyaan">Pertanyaan</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="answer" name="answer" />
                            <label for="answer">Jawaban</label>
                        </div>
                        <div class="form-floating mb-3">
                            <select class="form-select" id="category" name="category">
                                <option selected disabled>Pilih Kategori</option>
                                <option>keuangan</option>
                                <option>mcu</option>
                            </select>
                            <label for="category">Kategori</label>
                        </div>
                        <div class="form-floating mb-3">
                            @if (isset($adminJenjangId) && $adminJenjangId)
                                <input type="hidden" name="jenjang_id" value="{{ $adminJenjangId }}">
                                <input type="text" class="form-control"
                                    value="{{ $jenjang_options->first()->jenjang ?? '' }}@if ($jenjang_options->first() && $jenjang_options->first()->jenjangKategori) ({{ $jenjang_options->first()->jenjangKategori->kategori }}) @endif"
                                    disabled>
                                <label for="jenjang_id">Jenjang</label>
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle"></i> Jenjang otomatis ter-set ke jenjang yang di-assign.
                                </div>
                            @else
                                <select class="form-select" id="jenjang_id" name="jenjang_id">
                                    <option value="">Pilih Jenjang (Kosongkan untuk semua jenjang)</option>
                                    @foreach ($jenjang_options as $jenjang)
                                        <option value="{{ $jenjang->id }}">
                                            {{ $jenjang->jenjang }}
                                            @if ($jenjang->jenjangKategori)
                                                ({{ $jenjang->jenjangKategori->kategori }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                <label for="jenjang_id">Jenjang</label>
                            @endif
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
                ajax: '{{ route('admin.qna.index') }}',
                order: [
                    [2, 'asc']
                ],
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'qna'
                    },
                    {
                        data: 'category'
                    },
                    {
                        data: 'jenjang'
                    },
                    {
                        data: 'action'
                    },

                ]
            });
        });
        $("#show-user").on("hidden.bs.modal", function() {
            $('#qna-id').val("")
            $('#question').val("")
            $('#answer').val("")
            $('#category').val("")
            @if (!isset($adminJenjangId) || !$adminJenjangId)
                $('#jenjang_id').val("")
            @endif
        });
        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id')
            $.post("{{ route('admin.qna.get') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    id: id
                },
                function(data) {
                    $('#qna-id').val(data.id)
                    $('#question').val(data.question)
                    $('#answer').val(data.answer)
                    $('#category').val(data.category)
                    $('#jenjang_id').val(data.jenjang_id || "")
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
                    window.open(`{{ route('admin.qna.delete', ':id') }}`.replace(':id', id), "_self")
                }
            })
        })
    </script>
@endpush
