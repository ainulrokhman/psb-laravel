@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#show-user">
                            <i class="ki-outline ki-plus text-light"></i> Buat Soal
                        </button>
                        <div class="table-responsive">
                            <table id="tbl_list" class="table table-stripped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Soal</th>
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
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Input Soal</h3>

                    <!--begin::Close-->
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                    <!--end::Close-->
                </div>

                <form action="" method="post">
                    @csrf
                    <input type="hidden" name="id" id="question-id">
                    <div class="modal-body">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="pertanyaan" name="question"
                                placeholder="name@example.com" />
                            <label for="pertanyaan">Pertanyaan</label>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="category" name="category">
                                        <option selected disabled>Pilih salah satu</option>
                                        <option value="0-Ujian">Ujian</option>
                                        @foreach ($tryout as $item)
                                            <option value="{{ $item->id . '-' . $item->title }}">{{ $item->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <label for="category">Category</label>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="input-group mb-5">
                                    <span class="input-group-text">
                                        <input class="form-check-input" type="checkbox" name="correct" value="A">
                                    </span>
                                    <div class="form-floating">
                                        <input type="text" class="form-control" placeholder="name@example.com"
                                            name="A" id="A" />
                                        <label for="floatingInput">Pilihan A</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="input-group mb-5">
                                    <span class="input-group-text">
                                        <input class="form-check-input" type="checkbox" name="correct" value="B">
                                    </span>
                                    <div class="form-floating">
                                        <input type="text" class="form-control" placeholder="name@example.com"
                                            name="B" id="B" />
                                        <label for="floatingInput">Pilihan B</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="input-group mb-5">
                                    <span class="input-group-text">
                                        <input class="form-check-input" type="checkbox" name="correct" value="C">
                                    </span>
                                    <div class="form-floating">
                                        <input type="text" class="form-control" placeholder="name@example.com"
                                            name="C" id="C" />
                                        <label for="floatingInput">Pilihan C</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="input-group mb-5">
                                    <span class="input-group-text">
                                        <input class="form-check-input" type="checkbox" name="correct" value="D">
                                    </span>
                                    <div class="form-floating">
                                        <input type="text" class="form-control" placeholder="name@example.com"
                                            name="D" id="D" />
                                        <label for="floatingInput">Pilihan D</label>
                                    </div>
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
                ajax: '{{ route('admin.exam.index') }}',
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'question',
                    },
                    {
                        data: "category",
                    },
                    {
                        data: 'action'
                    },

                ]
            });
        });

        let selected = null;
        $("#show-user").on("hidden.bs.modal", function() {
            $('#question-id').val("")
            $('#pertanyaan').val("")
            $('#A').val("")
            $('#B').val("")
            $('#C').val("")
            $('#D').val("")
            $('#category').val("Pilih salah satu")
            selected.prop('checked', false)
        });
        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id')
            $.post("{{ route('admin.exam.detail') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    id: id
                },
                function(data) {
                    $('#question-id').val(data.id)
                    $('#pertanyaan').val(data.question)
                    $('#A').val(data.exam_option[0].option)
                    $('#B').val(data.exam_option[1].option)
                    $('#C').val(data.exam_option[2].option)
                    $('#D').val(data.exam_option[3].option)
                    $('#category').val(`${data.tryout_id}-${data.category}`).change()

                    const checked = ['A', 'B', 'C', 'D'];
                    data.exam_option.forEach((element, i) => {
                        if (element.is_answer) {
                            selected = $(`.form-check-input[value="${checked[i]}"]`)
                            selected.prop('checked', true)
                        }
                    });
                }, 'json');
        })
        // Get all checkboxes
        const checkboxes = document.querySelectorAll('input[type="checkbox"]');

        // Add event listener to each checkbox
        checkboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                // Uncheck all checkboxes except the one that was clicked
                checkboxes.forEach(otherCheckbox => {
                    if (otherCheckbox !== checkbox) {
                        otherCheckbox.checked = false;
                    }
                });
            });
        });
    </script>
@endpush
