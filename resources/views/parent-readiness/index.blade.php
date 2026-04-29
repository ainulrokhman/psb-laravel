@extends('layouts.main')

@section('title', 'Form Kesiapan Orang Tua')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-file-signature"></i>
                            Form Kesiapan Orang Tua
                        </h3>
                    </div>
                    <div class="card-body">
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        <div class="row">
                            <div class="col-md-6">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-file-pdf"></i>
                                            Status Form
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        @if ($existingForm)
                                            <p><strong>Status:</strong>
                                                <span class="badge {{ $existingForm->getStatusBadgeClass() }}">
                                                    {{ ucfirst($existingForm->status) }}
                                                </span>
                                            </p>

                                            @if ($existingForm->submitted_at)
                                                <p><strong>Tanggal Submit:</strong>
                                                    {{ $existingForm->submitted_at->format('d F Y H:i') }}</p>
                                            @endif

                                            @if ($existingForm->reviewed_at)
                                                <p><strong>Tanggal Review:</strong>
                                                    {{ $existingForm->reviewed_at->format('d F Y H:i') }}</p>
                                            @endif

                                            @if ($existingForm->admin_notes)
                                                <p><strong>Catatan Admin:</strong> {{ $existingForm->admin_notes }}</p>
                                            @endif

                                            @if ($existingForm->status === 'submitted')
                                                <div class="alert alert-info mt-2">
                                                    <i class="fas fa-info-circle"></i>
                                                    <strong>Status:</strong> Form telah disubmit dan sedang menunggu review
                                                    admin.
                                                    Anda dapat melanjutkan ke tahap survey tanpa menunggu verifikasi.
                                                </div>
                                            @elseif ($existingForm->status === 'approved')
                                                <div class="alert alert-success mt-2">
                                                    <i class="fas fa-check-circle"></i>
                                                    <strong>Status:</strong> Form telah diverifikasi dan disetujui oleh
                                                    admin.
                                                </div>
                                            @elseif ($existingForm->status === 'rejected')
                                                <div class="alert alert-danger mt-2">
                                                    <i class="fas fa-exclamation-triangle"></i>
                                                    <strong>Status:</strong> Form ditolak. Silakan periksa catatan admin dan
                                                    upload ulang.
                                                </div>
                                            @endif
                                        @else
                                            <p><strong>Status:</strong>
                                                <span class="badge bg-secondary">Belum Ada Form</span>
                                            </p>
                                            <p class="text-muted">Silakan download form terlebih dahulu untuk memulai
                                                proses.</p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card border-info">
                                    <div class="card-header bg-info text-white">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-download"></i>
                                            File PDF
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        @if ($existingForm && $existingForm->original_pdf_path)
                                            <p>
                                                <a href="{{ route('santri.parent-readiness.view-original', $existingForm->id) }}"
                                                    target="_blank" class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-eye"></i> Lihat PDF Asli
                                                </a>
                                                <a href="{{ route('santri.parent-readiness.download-original', $existingForm->id) }}"
                                                    class="btn btn-primary btn-sm">
                                                    <i class="fas fa-download"></i> Download PDF Asli
                                                </a>
                                            </p>
                                        @else
                                            <p class="text-muted">PDF asli akan tersedia setelah download form.</p>
                                        @endif

                                        @if ($existingForm && $existingForm->signed_pdf_path)
                                            <p>
                                                <a href="{{ route('parent-readiness.view-signed', $existingForm->id) }}"
                                                    target="_blank" class="btn btn-outline-success btn-sm">
                                                    <i class="fas fa-eye"></i> Lihat PDF TTD
                                                </a>
                                                <a href="{{ route('santri.parent-readiness.download-signed', $existingForm->id) }}"
                                                    class="btn btn-success btn-sm">
                                                    <i class="fas fa-download"></i> Download PDF TTD
                                                </a>
                                            </p>
                                        @else
                                            <p class="text-muted">PDF TTD akan tersedia setelah upload form yang sudah
                                                ditandatangani.</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card border-warning">
                                    <div class="card-header bg-warning text-dark">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-info-circle"></i>
                                            Instruksi Pengisian Form
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-download text-primary"></i> Langkah 1: Download Form
                                                </h6>
                                                <p>Klik tombol "Download Form PDF" untuk mendapatkan form yang harus diisi
                                                    dan ditandatangani.</p>

                                                <h6><i class="fas fa-edit text-warning"></i> Langkah 2: Isi dan Tandatangani
                                                </h6>
                                                <p>Isi form dengan lengkap dan tandatangani di tempat yang disediakan.</p>
                                            </div>
                                            <div class="col-md-6">
                                                <h6><i class="fas fa-upload text-success"></i> Langkah 3: Upload Form</h6>
                                                <p>Upload form yang sudah ditandatangani menggunakan tombol "Upload Form
                                                    TTD".</p>

                                                <h6><i class="fas fa-check text-info"></i> Langkah 4: Tunggu Review
                                                    (Opsional)</h6>
                                                <p>Admin akan mereview form Anda dan memberikan status approval.
                                                    <strong>Verifikasi tidak wajib</strong> - Anda dapat melanjutkan ke
                                                    survey setelah submit.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12 text-center">
                                <!-- Download Button - Always visible -->
                                <a href="{{ route('santri.parent-readiness.download') }}" class="btn btn-primary btn-lg me-3">
                                    <i class="fas fa-download"></i> Download Form PDF
                                </a>

                                <!-- Upload Button - Always visible -->
                                <button type="button" class="btn btn-success btn-lg" data-bs-toggle="modal"
                                    data-bs-target="#uploadModal">
                                    <i class="fas fa-upload"></i> Upload Form TTD
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Upload Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="uploadModalLabel">
                        <i class="fas fa-upload"></i> Upload Form TTD
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="uploadForm" action="{{ route('santri.parent-readiness.upload') }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <!-- Alert container for messages -->
                        <div id="uploadAlert" class="alert" style="display: none;"></div>

                        <!-- Progress bar -->
                        <div id="uploadProgress" class="progress mb-3" style="display: none;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                                style="width: 0%"></div>
                        </div>

                        <div class="mb-3">
                            <label for="signed_pdf" class="form-label">Pilih File PDF yang Sudah Ditandatangani</label>
                            <input type="file" class="form-control" id="signed_pdf" name="signed_pdf" accept=".pdf"
                                required>
                            <div class="form-text">
                                <i class="fas fa-info-circle"></i>
                                File harus berformat PDF dan maksimal 10MB
                            </div>
                        </div>

                        <!-- File preview -->
                        <div id="filePreview" class="mt-3" style="display: none;">
                            <div class="card">
                                <div class="card-body">
                                    <h6><i class="fas fa-file-pdf text-danger"></i> File yang akan diupload:</h6>
                                    <p id="fileName" class="mb-1"></p>
                                    <small id="fileSize" class="text-muted"></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success" id="uploadBtn">
                            <i class="fas fa-upload"></i> Upload
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Auto-hide alerts after 5 seconds
            setTimeout(function() {
                $('.alert').fadeOut();
            }, 5000);

            // File input change handler
            $('#signed_pdf').on('change', function() {
                const file = this.files[0];
                const filePreview = $('#filePreview');
                const fileName = $('#fileName');
                const fileSize = $('#fileSize');

                if (file) {
                    // Validate file type
                    if (file.type !== 'application/pdf') {
                        showAlert('error', 'File harus berformat PDF!');
                        $(this).val('');
                        filePreview.hide();
                        return;
                    }

                    // Validate file size (10MB = 10 * 1024 * 1024 bytes)
                    const maxSize = 10 * 1024 * 1024;
                    if (file.size > maxSize) {
                        showAlert('error', 'Ukuran file maksimal 10MB!');
                        $(this).val('');
                        filePreview.hide();
                        return;
                    }

                    // Show file preview
                    fileName.text(file.name);
                    fileSize.text(formatFileSize(file.size));
                    filePreview.show();
                    hideAlert();
                } else {
                    filePreview.hide();
                }
            });

            // Form submission handler
            $('#uploadForm').on('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(this);
                const uploadBtn = $('#uploadBtn');
                const uploadProgress = $('#uploadProgress');
                const progressBar = $('.progress-bar');

                // Disable submit button and show progress
                uploadBtn.prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin"></i> Uploading...');
                uploadProgress.show();
                progressBar.css('width', '0%');
                hideAlert();

                // AJAX upload
                $.ajax({
                    url: $(this).attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    xhr: function() {
                        const xhr = new window.XMLHttpRequest();
                        xhr.upload.addEventListener('progress', function(e) {
                            if (e.lengthComputable) {
                                const percentComplete = (e.loaded / e.total) * 100;
                                progressBar.css('width', percentComplete + '%');
                            }
                        });
                        return xhr;
                    },
                    success: function(response) {
                        if (response.success) {
                            showAlert('success', response.message);

                            // Update the page content dynamically without refresh
                            updatePageAfterUpload(response.form);

                            // Close modal after successful upload
                            setTimeout(function() {
                                $('#uploadModal').modal('hide');
                            }, 2000);
                        } else {
                            showAlert('error', response.message);
                        }
                    },
                    error: function(xhr) {
                        let errorMessage = 'Terjadi kesalahan saat mengupload file.';

                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        } else if (xhr.status === 413) {
                            errorMessage = 'File terlalu besar. Maksimal 10MB.';
                        } else if (xhr.status === 422) {
                            errorMessage = 'File tidak valid. Pastikan file berformat PDF.';
                        }

                        showAlert('error', errorMessage);
                    },
                    complete: function() {
                        // Re-enable submit button
                        uploadBtn.prop('disabled', false).html(
                            '<i class="fas fa-upload"></i> Upload');
                        uploadProgress.hide();
                        progressBar.css('width', '0%');
                    }
                });
            });

            // Reset form when modal is hidden
            $('#uploadModal').on('hidden.bs.modal', function() {
                $('#uploadForm')[0].reset();
                $('#filePreview').hide();
                hideAlert();
                $('#uploadProgress').hide();
                $('.progress-bar').css('width', '0%');
            });
        });

        function showAlert(type, message) {
            const alert = $('#uploadAlert');
            alert.removeClass('alert-success alert-danger alert-warning alert-info')
                .addClass('alert-' + type)
                .html('<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-triangle') + '"></i> ' +
                    message)
                .show();
        }

        function hideAlert() {
            $('#uploadAlert').hide();
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function updatePageAfterUpload(formData) {
            // Update status badge
            const statusBadge = $('.card.border-primary .badge');
            statusBadge.removeClass('bg-warning bg-success bg-danger bg-secondary')
                .addClass('bg-success')
                .text('Submitted');

            // Update status text
            $('.card.border-primary strong:contains("Status:")').next().text('Submitted');

            // Add submitted date if not exists
            if (formData.submitted_at) {
                const statusCard = $('.card.border-primary .card-body');
                if (!statusCard.find('p:contains("Tanggal Submit:")').length) {
                    statusCard.append('<p><strong>Tanggal Submit:</strong> ' + formData.submitted_at + '</p>');
                }
            }

            // Update file section to show signed PDF
            const fileCard = $('.card.border-info .card-body');
            if (formData.signed_pdf_path) {
                // Remove the placeholder text if exists
                fileCard.find('p.text-muted:contains("PDF TTD akan tersedia")').remove();

                const signedPdfHtml = `
                    <p>
                        <a href="{{ route('santri.parent-readiness.view-signed', '') }}/${formData.id}" target="_blank" class="btn btn-outline-success btn-sm">
                            <i class="fas fa-eye"></i> Lihat PDF TTD
                        </a>
                        <a href="{{ route('santri.parent-readiness.download-signed', '') }}/${formData.id}" class="btn btn-success btn-sm">
                            <i class="fas fa-download"></i> Download PDF TTD
                        </a>
                    </p>
                `;
                fileCard.append(signedPdfHtml);
            }

            // Show success message
            $('.col-12.text-center').append(`
                <div class="alert alert-success mt-3">
                    <i class="fas fa-check-circle"></i> Form berhasil diupload! Status: <strong>Submitted</strong>
                </div>
            `);

            // Auto-hide success message after 5 seconds
            setTimeout(function() {
                $('.alert-success').fadeOut();
            }, 5000);
        }
    </script>
@endpush
