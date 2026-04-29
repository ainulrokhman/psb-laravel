@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Message Templates Management</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                                data-bs-target="#templateModal">
                                <i class="fas fa-plus"></i> Add New Template
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <table id="tbl_list" class="table table-stripped table-bordered">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Jenjang</th>
                                    <th>Status</th>
                                    <th class="no-export">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            </tbody>
                        </table>
                    </div>
                    </div>
                </div>
            </div>

        <!-- Template Modal -->
        <div class="modal fade" id="templateModal" tabindex="-1" aria-labelledby="templateModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="templateModalLabel">Template Form</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="templateForm">
                        <div class="modal-body">
                            <input type="hidden" id="template_id" name="id">
                            <input type="hidden" name="_method" id="form_method" value="POST">

                            <div class="mb-3">
                                <label for="template_name" class="form-label">Template Name</label>
                                <input type="text" class="form-control" id="template_name" name="name" required>
                            </div>

                            <div class="mb-3">
                                <label for="template_type" class="form-label">Type</label>
                                <select class="form-control" id="template_type" name="type" required>
                                    <option value="">Select Type</option>
                                    @foreach ($template_types as $type => $name)
                                        <option value="{{ $type }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="template_jenjang_id" class="form-label">
                                    Jenjang 
                                    <small class="text-muted">(Kosongkan untuk template default/umum)</small>
                                </label>
                                <select class="form-control" id="template_jenjang_id" name="jenjang_id">
                                    <option value="">-- Default/Umum (Semua Jenjang) --</option>
                                    @foreach ($jenjang_options as $jenjang)
                                        <option value="{{ $jenjang->id }}">
                                            {{ $jenjang->jenjang }} 
                                            @if($jenjang->jenjangKategori)
                                                ({{ $jenjang->jenjangKategori->kategori }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">
                                    Pilih jenjang khusus untuk template ini, atau kosongkan untuk template default yang berlaku untuk semua jenjang.
                                </small>
                            </div>

                            <div class="mb-3">
                                <label for="template_subject" class="form-label">Subject</label>
                                <input type="text" class="form-control" id="template_subject" name="subject">
                            </div>

                            <div class="mb-3">
                                <label for="template_content" class="form-label">Message Content</label>
                                <textarea class="form-control" id="template_content" name="content" rows="10" required placeholder="Masukkan konten template..."></textarea>
                                <small class="form-text text-muted">
                                    Gunakan variabel seperti {user_name}, {user_phone}, dll. Lihat daftar variabel di bawah.
                                </small>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="template_is_active" name="is_active"
                                        value="1">
                                    <label class="form-check-label" for="template_is_active">
                                        Active
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary" id="saveTemplateBtn">Save Template</button>
                            </div>
                        </form>
                </div>
            </div>
        </div>

        <!-- Variables Information -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Available Variables</h3>
                    </div>
                    <div class="card-body">
                        @foreach ($template_variables as $type => $variables)
                            <div class="mb-4">
                                <h5>{{ $template_types[$type] ?? ucfirst($type) }} Template Variables:</h5>
                                <div class="mb-2">
                                    @foreach ($variables as $variable => $description)
                                        <span class="badge bg-info me-1 mb-1"
                                            title="{{ $description }}">{{ $variable }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <link href="assets/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
    <script src="assets/plugins/custom/datatables/datatables.bundle.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            // Initialize DataTable
            $('#tbl_list').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('admin.message-templates.index') }}',
                columns: [
                    {
                        data: 'name',
                        name: 'name'
                    },
                    {
                        data: 'type_label',
                        name: 'type'
                    },
                    {
                        data: 'jenjang_name',
                        name: 'jenjang_name',
                        orderable: false
                    },
                    {
                        data: 'status',
                        name: 'is_active',
                        orderable: false
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ],
                order: [
                    [0, 'desc']
                ]
            });

            // Template form submission
            $('#templateForm').submit(function(e) {
                e.preventDefault();

                const formData = new FormData(this);
                const templateId = $('#template_id').val();
                const isUpdate = templateId && templateId !== '';

                // Add CSRF token to FormData
                formData.append('_token', '{{ csrf_token() }}');

                // For PUT requests, add method override
                if (isUpdate) {
                    formData.append('_method', 'PUT');
                }

                const url = isUpdate ?
                    '{{ route('admin.message-templates.update', ':id') }}'.replace(':id', templateId) :
                    '{{ route('admin.message-templates.store') }}';

                const method = 'POST'; // Always use POST for Laravel

                $.ajax({
                    url: url,
                    type: method,
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            $('#templateModal').modal('hide');
                            $('#tbl_list').DataTable().ajax.reload();
                            alert(response.message);
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function(xhr) {
                        const response = xhr.responseJSON;
                        if (response && response.errors) {
                            let errorMessage = 'Validation failed:\n';
                            for (const field in response.errors) {
                                errorMessage += `• ${response.errors[field].join(', ')}\n`;
                            }
                            alert(errorMessage);
                        } else {
                            alert('An error occurred while saving the template');
                        }
                    }
                });
            });

            // Edit button click
            $(document).on('click', '.btn-edit', function() {
                console.log('Edit button clicked');
                const templateId = $(this).data('id');
                console.log('Template ID:', templateId);

                $.ajax({
                    url: '{{ route('admin.message-templates.show', ':id') }}'.replace(':id', templateId),
                    type: 'GET',
                    success: function(response) {
                        if (response.success) {
                            const template = response.data;
                            $('#template_id').val(template.id);
                            $('#template_name').val(template.name);
                            $('#template_type').val(template.type);
                            $('#template_jenjang_id').val(template.jenjang_id || '');
                            $('#template_subject').val(template.subject);
                            $('#template_content').val(template.content);
                            $('#template_is_active').prop('checked', template.is_active);
                            $('#form_method').val('PUT');
                            $('#templateModalLabel').text('Edit Template');
                            $('#saveTemplateBtn').text('Update Template');
                            $('#templateModal').modal('show');
                        }
                    },
                    error: function() {
                        alert('Failed to load template');
                    }
                });
            });

            // Delete button click
            $(document).on('click', '.btn-delete', function() {
                const templateId = $(this).data('id');
                if (confirm('Are you sure you want to delete this template?')) {
                    $.ajax({
                        url: '{{ route('admin.message-templates.destroy', ':id') }}'.replace(':id', templateId),
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.success) {
                                $('#tbl_list').DataTable().ajax.reload();
                                alert(response.message);
                            } else {
                                alert(response.message);
                            }
                        },
                        error: function() {
                            alert('Failed to delete template');
                        }
                    });
                }
            });

            // Toggle button click
            $(document).on('click', '.btn-toggle', function() {
                console.log('Toggle button clicked');
                const templateId = $(this).data('id');
                console.log('Template ID:', templateId);

                $.ajax({
                    url: '{{ route('admin.message-templates.toggle', ':id') }}'.replace(':id', templateId),
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#tbl_list').DataTable().ajax.reload();
                            alert(response.message);
                        } else {
                            alert(response.message);
                        }
                    },
                    error: function() {
                        alert('Failed to toggle template status');
                    }
                });
            });

            // Duplicate button click
            $(document).on('click', '.btn-duplicate', function() {
                const templateId = $(this).data('id');
                
                // Get template details first to show in confirmation
                $.ajax({
                    url: '{{ route('admin.message-templates.show', ':id') }}'.replace(':id', templateId),
                    type: 'GET',
                    success: function(response) {
                        if (response.success) {
                            const template = response.data;
                            const jenjangInfo = template.jenjang 
                                ? ` (${template.jenjang.jenjang})` 
                                : ' (Default/Umum)';
                            
                            // Show confirmation with SweetAlert
                            Swal.fire({
                                title: 'Duplikasi Template?',
                                html: `Anda akan menduplikasi template:<br><br>` +
                                      `<strong>${template.name}</strong>${jenjangInfo}<br><br>` +
                                      `Template hasil duplikasi akan dalam status <strong>inactive</strong> ` +
                                      `dan nama akan ditambahkan <strong>"(Copy)"</strong>.`,
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonColor: '#3085d6',
                                cancelButtonColor: '#d33',
                                confirmButtonText: 'Ya, Duplikasi!',
                                cancelButtonText: 'Batal'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    // Proceed with duplication
                                    $.ajax({
                                        url: '{{ route('admin.message-templates.duplicate', ':id') }}'.replace(':id', templateId),
                                        type: 'POST',
                                        data: {
                                            _token: '{{ csrf_token() }}'
                                        },
                                        success: function(response) {
                                            if (response.success) {
                                                $('#tbl_list').DataTable().ajax.reload();
                                                Swal.fire({
                                                    title: 'Berhasil!',
                                                    text: response.message,
                                                    icon: 'success',
                                                    timer: 2000,
                                                    showConfirmButton: false
                                                });
                                            } else {
                                                Swal.fire({
                                                    title: 'Gagal!',
                                                    text: response.message,
                                                    icon: 'error'
                                                });
                                            }
                                        },
                                        error: function(xhr) {
                                            Swal.fire({
                                                title: 'Error!',
                                                text: 'Gagal menduplikasi template. Silakan coba lagi.',
                                                icon: 'error'
                                            });
                                        }
                                    });
                                }
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            title: 'Error!',
                            text: 'Gagal mengambil data template.',
                            icon: 'error'
                        });
                    }
                });
            });

            // Preview button click
            $(document).on('click', '.btn-preview', function() {
                console.log('Preview button clicked');
                const templateId = $(this).data('id');
                console.log('Template ID:', templateId);

                $.ajax({
                    url: '{{ route('admin.message-templates.preview', ':id') }}'.replace(':id', templateId),
                    type: 'GET',
                    success: function(response) {
                        if (response.success) {
                            // Create preview modal
                            const previewModal = `
                                <div class="modal fade" id="previewModal" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Template Preview</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <pre style="white-space: pre-wrap; font-family: monospace;">${response.preview}</pre>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;

                            // Remove existing preview modal if any
                            $('#previewModal').remove();

                            // Add preview modal to body
                            $('body').append(previewModal);

                            // Show preview modal
                            $('#previewModal').modal('show');
                        }
                    },
                    error: function() {
                        alert('Failed to load template preview');
                    }
                });
            });

            // Reset form when modal is hidden
            $('#templateModal').on('hidden.bs.modal', function() {
                $('#templateForm')[0].reset();
                $('#template_id').val('');
                $('#template_jenjang_id').val('');
                $('#form_method').val('POST');
                $('#templateModalLabel').text('Add New Template');
                $('#saveTemplateBtn').text('Save Template');
            });
        });
    </script>
@endpush
