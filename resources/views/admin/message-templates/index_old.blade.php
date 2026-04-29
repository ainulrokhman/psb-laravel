@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <!-- Message Templates DataTable -->
        <div class="row">
            <div class="col-12">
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
                                    <th>No</th>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Preview</th>
                                    <th>Created By</th>
                                    <th>Updated By</th>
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
                                <label for="template_subject" class="form-label">Subject</label>
                                <input type="text" class="form-control" id="template_subject" name="subject">
                            </div>

                            <div class="mb-3">
                                <label for="template_content" class="form-label">Message Content</label>
                                <textarea class="form-control" id="template_content" name="content" rows="10" required></textarea>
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
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'name',
                        name: 'name'
                    },
                    {
                        data: 'type_label',
                        name: 'type'
                    },
                    {
                        data: 'status',
                        name: 'is_active',
                        orderable: false
                    },
                    {
                        data: 'preview',
                        name: 'content',
                        orderable: false
                    },
                    {
                        data: 'created_by_name',
                        name: 'created_by'
                    },
                    {
                        data: 'updated_by_name',
                        name: 'updated_by'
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
                submitTemplate();
            });

            // Edit button click
            $(document).on('click', '.btn-edit', function() {
                const templateId = $(this).data('id');
                loadTemplate(templateId);
            });

            // Delete button click
            $(document).on('click', '.btn-delete', function() {
                const templateId = $(this).data('id');
                if (confirm('Are you sure you want to delete this template?')) {
                    deleteTemplate(templateId);
                }
            });

            // Toggle button click
            $(document).on('click', '.btn-toggle', function() {
                const templateId = $(this).data('id');
                toggleTemplate(templateId);
            });

            // Duplicate button click
            $(document).on('click', '.btn-duplicate', function() {
                const templateId = $(this).data('id');
                duplicateTemplate(templateId);
            });

            // Preview button click
            $(document).on('click', '.btn-preview', function() {
                const templateId = $(this).data('id');
                previewTemplate(templateId);
            });

            function submitTemplate() {
                const formData = new FormData($('#templateForm')[0]);
                const templateId = $('#template_id').val();
                const isUpdate = templateId && templateId !== '';

                const url = isUpdate ?
                    `{{ route('admin.message-templates.update', '') }}/${templateId}` :
                    '{{ route('admin.message-templates.store') }}';

                const method = isUpdate ? 'PUT' : 'POST';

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
                            showAlert('success', response.message);
                        } else {
                            showAlert('error', response.message);
                        }
                    },
                    error: function(xhr) {
                        const response = xhr.responseJSON;
                        if (response && response.errors) {
                            let errorMessage = 'Validation failed:\n';
                            for (const field in response.errors) {
                                errorMessage += `• ${response.errors[field].join(', ')}\n`;
                            }
                            showAlert('error', errorMessage);
                        } else {
                            showAlert('error', 'An error occurred while saving the template');
                        }
                    }
                });
            }

            function loadTemplate(templateId) {
                $.ajax({
                    url: `{{ route('admin.message-templates.show', '') }}/${templateId}`,
                    type: 'GET',
                    success: function(response) {
                        if (response.success) {
                            const template = response.data;
                            $('#template_id').val(template.id);
                            $('#template_name').val(template.name);
                            $('#template_type').val(template.type);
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
                        showAlert('error', 'Failed to load template');
                    }
                });
            }

            function deleteTemplate(templateId) {
                $.ajax({
                    url: `{{ route('admin.message-templates.destroy', '') }}/${templateId}`,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#tbl_list').DataTable().ajax.reload();
                            showAlert('success', response.message);
                        } else {
                            showAlert('error', response.message);
                        }
                    },
                    error: function() {
                        showAlert('error', 'Failed to delete template');
                    }
                });
            }

            function toggleTemplate(templateId) {
                $.ajax({
                    url: `{{ route('admin.message-templates.toggle', '') }}/${templateId}`,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#tbl_list').DataTable().ajax.reload();
                            showAlert('success', response.message);
                        } else {
                            showAlert('error', response.message);
                        }
                    },
                    error: function() {
                        showAlert('error', 'Failed to toggle template status');
                    }
                });
            }

            function duplicateTemplate(templateId) {
                $.ajax({
                    url: `{{ route('admin.message-templates.duplicate', '') }}/${templateId}`,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#tbl_list').DataTable().ajax.reload();
                            showAlert('success', response.message);
                        } else {
                            showAlert('error', response.message);
                        }
                    },
                    error: function() {
                        showAlert('error', 'Failed to duplicate template');
                    }
                });
            }

            function previewTemplate(templateId) {
                $.ajax({
                    url: `{{ route('admin.message-templates.preview', '') }}${templateId}`,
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
                        showAlert('error', 'Failed to load template preview');
                    }
                });
            }

            // Reset form when modal is hidden
            $('#templateModal').on('hidden.bs.modal', function() {
                $('#templateForm')[0].reset();
                $('#template_id').val('');
                $('#form_method').val('POST');
                $('#templateModalLabel').text('Add New Template');
                $('#saveTemplateBtn').text('Save Template');
            });

            function showAlert(type, message) {
                const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
                const alertHtml = `
                    <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                        ${message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `;

                // Remove existing alerts
                $('.alert').remove();

                // Add new alert
                $('.container-fluid').prepend(alertHtml);

                // Auto-hide after 5 seconds
                setTimeout(function() {
                    $('.alert').fadeOut();
                }, 5000);
            }
        });
    </script>
@endpush
