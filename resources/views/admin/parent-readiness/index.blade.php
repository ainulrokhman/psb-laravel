@extends('layouts.main')

@section('title', 'Kelola Form Kesiapan Orang Tua')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-file-signature"></i>
                            Kelola Form Kesiapan Orang Tua
                        </h3>
                        @if (!isset($adminJenjangId) || !$adminJenjangId)
                            <div class="card-tools">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#templateModal">
                                    <i class="fas fa-upload"></i> Upload Template PDF
                                </button>
                            </div>
                        @endif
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

                        <!-- Template Management Section -->
                        @if (!isset($adminJenjangId) || !$adminJenjangId)
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-file-pdf"></i> Template PDF per Jenjang
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Jenjang</th>
                                                    <th>Kategori</th>
                                                    <th>Status Template</th>
                                                    <th>Nama File</th>
                                                    <th>Deskripsi</th>
                                                    <th>Tanggal Upload</th>
                                                    <th>Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($jenjangs as $jenjang)
                                                    @php
                                                        $template = $jenjang->parentReadinessTemplate;
                                                    @endphp
                                                    <tr>
                                                        <td>{{ $jenjang->jenjang }}</td>
                                                        <td>{{ $jenjang->jenjangKategori->kategori ?? '-' }}</td>
                                                        <td>
                                                            @if ($template && $template->is_active)
                                                                <span class="badge bg-success">Aktif</span>
                                                            @else
                                                                <span class="badge bg-danger">Tidak Ada</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if ($template)
                                                                {{ $template->original_filename ?? 'N/A' }}
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if ($template && $template->description)
                                                                {{ Str::limit($template->description, 50) }}
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if ($template)
                                                                {{ $template->created_at->format('d/m/Y H:i') }}
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if ($template)
                                                                <a href="{{ route('admin.parent-readiness.view-template', $jenjang->id) }}"
                                                                    target="_blank" class="btn btn-sm btn-info"
                                                                    title="Lihat">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                                <a href="{{ route('admin.parent-readiness.download-template', $jenjang->id) }}"
                                                                    class="btn btn-sm btn-success" title="Download">
                                                                    <i class="fas fa-download"></i>
                                                                </a>
                                                                <form
                                                                    action="{{ route('admin.parent-readiness.delete-template', $jenjang->id) }}"
                                                                    method="POST" class="d-inline"
                                                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus template ini?');">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="btn btn-sm btn-danger"
                                                                        title="Hapus">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                </form>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- Filter Section -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <select class="form-select" id="statusFilter">
                                    <option value="">Semua Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="submitted">Submitted</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <input type="text" class="form-control" id="searchInput"
                                    placeholder="Cari berdasarkan nama atau nomor HP...">
                            </div>
                            <div class="col-md-3">
                                <button class="btn btn-primary" onclick="refreshTable()">
                                    <i class="fas fa-refresh"></i> Refresh
                                </button>
                            </div>
                        </div>

                        <!-- Table -->
                        <div class="table-responsive">
                            <table class="table table-striped" id="formsTable">
                                <thead>
                                    <tr>
                                        <th>
                                            <input type="checkbox" id="selectAll">
                                        </th>
                                        <th>Calon Santri</th>
                                        <th>Wali</th>
                                        <th>No. HP</th>
                                        <th>Status</th>
                                        <th>Tanggal Submit</th>
                                        <th>Tanggal Review</th>
                                        <th>Reviewer</th>
                                        <th>File</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($forms as $form)
                                        <tr>
                                            <td>
                                                <input type="checkbox" class="form-check-input"
                                                    value="{{ $form->id }}">
                                            </td>
                                            <td>{{ $form->user->full_name }}</td>
                                            <td>
                                                @php
                                                    $ayah = $form->user->wali->where('type', 'ayah')->first();
                                                @endphp
                                                {{ $ayah ? $ayah->nama : '-' }}
                                            </td>
                                            <td>{{ $form->user->phone }}</td>
                                            <td>
                                                <span class="badge {{ $form->getStatusBadgeClass() }}">
                                                    {{ ucfirst($form->status) }}
                                                </span>
                                            </td>
                                            <td>{{ $form->submitted_at ? $form->submitted_at->format('d/m/Y H:i') : '-' }}
                                            </td>
                                            <td>{{ $form->reviewed_at ? $form->reviewed_at->format('d/m/Y H:i') : '-' }}
                                            </td>
                                            <td>{{ $form->reviewer ? $form->reviewer->full_name : '-' }}</td>
                                            <td>
                                                @if ($form->original_pdf_path)
                                                    <a href="{{ route('admin.parent-readiness.download-original', $form->id) }}"
                                                        class="btn btn-sm btn-outline-primary" title="Download PDF Asli">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                @endif
                                                @if ($form->signed_pdf_path)
                                                    <a href="{{ route('admin.parent-readiness.download-signed', $form->id) }}"
                                                        class="btn btn-sm btn-outline-success" title="Download PDF TTD">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                @endif
                                            </td>
                                            <td>
                                                <a href="{{ route('admin.parent-readiness.show', $form->id) }}"
                                                    class="btn btn-sm btn-info" title="Lihat Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-between">
                            <div>
                                <button class="btn btn-warning" onclick="bulkUpdateStatus('approved')">
                                    <i class="fas fa-check"></i> Approve Selected
                                </button>
                                <button class="btn btn-danger" onclick="bulkUpdateStatus('rejected')">
                                    <i class="fas fa-times"></i> Reject Selected
                                </button>
                            </div>
                            <div>
                                {{ $forms->links() }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bulk Update Modal -->
    <div class="modal fade" id="bulkUpdateModal" tabindex="-1" aria-labelledby="bulkUpdateModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bulkUpdateModalLabel">Bulk Update Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="bulkUpdateForm">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" id="bulkStatus" name="status">
                        <div class="mb-3">
                            <label for="bulkAdminNotes" class="form-label">Catatan Admin (Opsional)</label>
                            <textarea class="form-control" id="bulkAdminNotes" name="admin_notes" rows="3"></textarea>
                        </div>
                        <div id="selectedForms"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Template Upload Modal -->
    @if (!isset($adminJenjangId) || !$adminJenjangId)
        <div class="modal fade" id="templateModal" tabindex="-1" aria-labelledby="templateModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="templateModalLabel">
                            <i class="fas fa-upload"></i> Upload Template PDF
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('admin.parent-readiness.upload-template') }}" method="POST"
                        enctype="multipart/form-data">
                        @csrf
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="jenjang_id" class="form-label">Pilih Jenjang <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" id="jenjang_id" name="jenjang_id" required>
                                    <option value="">-- Pilih Jenjang --</option>
                                    @foreach ($jenjangs as $jenjang)
                                        <option value="{{ $jenjang->id }}">
                                            {{ $jenjang->jenjang }}
                                            @if ($jenjang->jenjangKategori)
                                                ({{ $jenjang->jenjangKategori->kategori }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">
                                    <i class="fas fa-info-circle"></i>
                                    Pilih jenjang yang akan menggunakan template ini.
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="template_pdf" class="form-label">Pilih File PDF Template <span
                                        class="text-danger">*</span></label>
                                <input type="file" class="form-control" id="template_pdf" name="template_pdf"
                                    accept=".pdf" required>
                                <div class="form-text">
                                    <i class="fas fa-info-circle"></i>
                                    File harus berformat PDF dan maksimal 10MB.
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="description" class="form-label">Deskripsi (Opsional)</label>
                                <textarea class="form-control" id="description" name="description" rows="3"
                                    placeholder="Masukkan deskripsi template..."></textarea>
                            </div>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>Catatan:</strong> Template PDF ini akan menggantikan template yang ada untuk jenjang
                                yang dipilih.
                                Setiap jenjang hanya bisa memiliki satu template aktif.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-upload"></i> Upload Template
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Select all checkbox
            $('#selectAll').change(function() {
                $('.form-check-input').prop('checked', $(this).prop('checked'));
            });

            // Individual checkbox change
            $('.form-check-input').change(function() {
                if (!$(this).prop('checked')) {
                    $('#selectAll').prop('checked', false);
                }
            });
        });

        function refreshTable() {
            location.reload();
        }

        function bulkUpdateStatus(status) {
            const selectedIds = [];
            $('.form-check-input:checked').each(function() {
                if ($(this).val()) {
                    selectedIds.push($(this).val());
                }
            });

            if (selectedIds.length === 0) {
                alert('Pilih minimal satu form untuk diupdate!');
                return;
            }

            $('#bulkStatus').val(status);
            $('#selectedForms').html('');
            selectedIds.forEach(id => {
                $('#selectedForms').append(`<input type="hidden" name="form_ids[]" value="${id}">`);
            });

            $('#bulkUpdateModal').modal('show');
        }

        $('#bulkUpdateForm').submit(function(e) {
            e.preventDefault();

            $.ajax({
                url: '{{ route('admin.parent-readiness.bulk-update') }}',
                method: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    alert(response.message);
                    location.reload();
                },
                error: function(xhr) {
                    alert('Terjadi kesalahan: ' + xhr.responseJSON.message);
                }
            });
        });
    </script>
@endpush
