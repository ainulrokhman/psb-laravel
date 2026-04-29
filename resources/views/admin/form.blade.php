@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="card">
                    <div class="card-body">
                        <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#show-user">
                            <i class="ki-outline ki-plus text-light"></i> Buat Pertanyaan
                        </button>
                        <div class="table-responsive">
                            <table id="tbl_list" class="table table-stripped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Pertanyaan</th>
                                        <th>Type</th>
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
                    <input type="hidden" name="id" id="question-id">
                    <div class="modal-body">
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="pertanyaan" name="question" />
                            <label for="pertanyaan">Pertanyaan</label>
                        </div>
                        <div class="row mb-3">
                            <div class="col">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="category" name="slug">
                                        <option selected disabled>Pilih salah satu</option>
                                        <option>kesiapan</option>
                                        <option>survey</option>
                                        <option>mcu</option>
                                    </select>
                                    <label for="category">Category</label>
                                </div>
                            </div>
                            <div class="col">
                                <div class="form-floating">
                                    <select class="form-select" id="type" name="type">
                                        <option selected disabled>Pilih salah satu</option>
                                        <option>select</option>
                                        <option>checkbox</option>
                                        <option>radio</option>
                                        <option>text</option>
                                        <option>number</option>
                                    </select>
                                    <label for="type">Type</label>
                                </div>
                            </div>
                        </div>
                        <div class="option-content d-none">
                            <div class="row">
                                <div class="col-2 d-flex justify-content-center align-items-center">
                                    <div class="badge bg-success mb-3 add-option" role="button">
                                        <i class="ki-outline ki-plus text-light fs-1"></i>
                                    </div>
                                </div>
                                <div class="col-10">
                                    <div class="form-floating mb-3">
                                        <input type="text" class="form-control" name="options[]" />
                                        <label>Pilihan</label>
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
                ajax: '{{ route('admin.form.index') }}',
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
                        data: "type",
                    },
                    {
                        data: "slug",
                    },
                    {
                        data: 'action'
                    },

                ]
            });
        });
        $("#show-user").on("hidden.bs.modal", function() {
            $('#question-id').val("")
            $('#pertanyaan').val("")
            $('#type').val("Pilih salah satu").change()
            $('#category').val("Pilih salah satu")
            addOptions([])
        });
        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id')
            $.post("{{ route('admin.form.get-data') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    id: id
                },
                function(data) {
                    $('#question-id').val(data.id)
                    $('#pertanyaan').val(data.question)
                    $('#type').val(data.type).change()
                    $('#category').val(data.slug).change()
                    addOptions(data.form_option)
                }, 'json');
        })

        $(document).on('click', '.btn-delete', function() {
            const id = $(this).data('id')
            const question = $(this).closest('tr').find('td:eq(1)').text()

            if (confirm(
                    `Apakah Anda yakin ingin menghapus pertanyaan: "${question}"?\n\nTindakan ini tidak dapat dibatalkan.`
                    )) {
                // Show loading state
                const deleteBtn = $(this)
                const originalHtml = deleteBtn.html()
                deleteBtn.html('<i class="fas fa-spinner fa-spin"></i> Menghapus...')
                deleteBtn.prop('disabled', true)

                // Redirect to delete URL
                window.location.href = `/form/delete/${id}`
            }
        })
        $(document).on('change', '#type', function() {
            const types = ['select', 'checkbox', 'radio']
            const value = $(this).val()
            if (jQuery.inArray(value, types) !== -1) $('.option-content').removeClass('d-none')
            else $('.option-content').addClass('d-none')

        })
        $(document).on('click', '.delete-option', function() {
            $(this).parent().parent().remove()
        })
        $(document).on('click', '.add-option', function() {
            const options = `
                        <div class="row">
                            <div class="col-2 d-flex justify-content-center align-items-center">
                                <div class="badge bg-danger mb-3 delete-option" role="button">
                                    <i class="ki-outline ki-minus text-light fs-1"></i>
                                </div>
                            </div>
                            <div class="col-10">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" name="options[]"/>
                                    <label>Pilihan</label>
                                </div>
                            </div>
                        </div>            
            `
            $('.option-content').append(options)
        })

        function addOptions(optionsData) {
            const btnAdd = `<div class="badge bg-success mb-3 add-option" role="button">
                                <i class="ki-outline ki-plus text-light fs-1"></i>
                            </div>`
            const btnDell = `<div class="badge bg-danger mb-3 delete-option" role="button">
                                <i class="ki-outline ki-minus text-light fs-1"></i>
                            </div>`
            let options = ''
            if (!optionsData.length) {
                options += `<div class="row">
                                <div class="col-2 d-flex justify-content-center align-items-center">
                                    ${btnAdd}
                                </div>
                                <div class="col-10">
                                    <div class="form-floating mb-3">
                                        <input type="text" class="form-control" name="options[]"/>
                                        <label>Pilihan</label>
                                    </div>
                                </div>
                            </div>`
            } else {
                optionsData.forEach((option, index) => {
                    options += `<div class="row">
                                    <div class="col-2 d-flex justify-content-center align-items-center">
                                        ${index == 0 ? btnAdd : btnDell}
                                    </div>
                                    <div class="col-10">
                                        <div class="form-floating mb-3">
                                            <input type="text" class="form-control" name="options[]" value="${option.option}"/>
                                            <label>Pilihan</label>
                                        </div>
                                    </div>
                                </div>`
                });
                $('.option-content').removeClass('d-none')
            }
            $('.option-content').empty()
            $('.option-content').append(options)
        }
    </script>
@endpush
