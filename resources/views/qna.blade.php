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
                ajax: '{{ route('santri.qna.index') }}',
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
        });
        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id')
            $.post("{{ route('santri.qna.index') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    id: id
                },
                function(data) {
                    $('#qna-id').val(data.id)
                    $('#question').val(data.question)
                    $('#answer').val(data.answer)
                    $('#category').val(data.category)
                }, 'json');
        })
    </script>
@endpush
