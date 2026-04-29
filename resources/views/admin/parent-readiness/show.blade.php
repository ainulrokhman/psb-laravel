@extends('layouts.main')

@section('title', 'Detail Form Kesiapan Orang Tua')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-file-signature"></i>
                            Detail Form Kesiapan Orang Tua
                        </h3>
                        <div class="card-tools">
                            <a href="{{ route('admin.parent-readiness.index') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        <div class="row">
                            <!-- Form Information -->
                            <div class="col-md-6">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-user"></i>
                                            Informasi Siswa
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>Nama :</strong> {{ $form->user->full_name }}</p>
                                        <p><strong>No. HP :</strong> {{ $form->user->phone }}</p>
                                        <p><strong>Tanggal Daftar:</strong>
                                            {{ $form->user->created_at->format('d F Y H:i') }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Status -->
                            <div class="col-md-6">
                                <div class="card border-info">
                                    <div class="card-header bg-info text-white">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-info-circle"></i>
                                            Status Form
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>Status:</strong>
                                            <span class="badge {{ $form->getStatusBadgeClass() }}">
                                                {{ ucfirst($form->status) }}
                                            </span>
                                        </p>
                                        <p><strong>Tanggal Submit:</strong>
                                            {{ $form->submitted_at ? $form->submitted_at->format('d F Y H:i') : '-' }}
                                        </p>
                                        <p><strong>Tanggal Review:</strong>
                                            {{ $form->reviewed_at ? $form->reviewed_at->format('d F Y H:i') : '-' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PDF Files -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card border-success">
                                    <div class="card-header bg-success text-white">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-file-pdf"></i>
                                            File PDF
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6>PDF Asli (Downloaded)</h6>
                                                @if ($form->original_pdf_path)
                                                    <p>
                                                        <a href="{{ route('admin.parent-readiness.view-original', $form->id) }}"
                                                            target="_blank" class="btn btn-outline-primary">
                                                            <i class="fas fa-eye"></i> Lihat
                                                        </a>
                                                        <a href="{{ route('admin.parent-readiness.download-original', $form->id) }}"
                                                            class="btn btn-primary">
                                                            <i class="fas fa-download"></i> Download
                                                        </a>
                                                    </p>
                                                @else
                                                    <p class="text-muted">File PDF asli belum tersedia</p>
                                                @endif
                                            </div>
                                            <div class="col-md-6">
                                                <h6>PDF TTD (Uploaded)</h6>
                                                @if ($form->signed_pdf_path)
                                                    <p>
                                                        <a href="{{ route('admin.parent-readiness.view-signed', $form->id) }}"
                                                            target="_blank" class="btn btn-outline-success">
                                                            <i class="fas fa-eye"></i> Lihat
                                                        </a>
                                                        <a href="{{ route('admin.parent-readiness.download-signed', $form->id) }}"
                                                            class="btn btn-success">
                                                            <i class="fas fa-download"></i> Download
                                                        </a>
                                                    </p>
                                                @else
                                                    <p class="text-muted">File PDF TTD belum diupload</p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Admin Notes -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card border-warning">
                                    <div class="card-header bg-warning text-dark">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-edit"></i>
                                            Update Status & Catatan
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <form action="{{ route('admin.parent-readiness.update', $form->id) }}"
                                            method="POST">
                                            @csrf
                                            @method('PUT')
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="status" class="form-label">Status</label>
                                                        <select class="form-select" id="status" name="status" required>
                                                            <option value="pending"
                                                                {{ $form->status === 'pending' ? 'selected' : '' }}>Pending
                                                            </option>
                                                            <option value="submitted"
                                                                {{ $form->status === 'submitted' ? 'selected' : '' }}>
                                                                Submitted</option>
                                                            <option value="approved"
                                                                {{ $form->status === 'approved' ? 'selected' : '' }}>
                                                                Approved</option>
                                                            <option value="rejected"
                                                                {{ $form->status === 'rejected' ? 'selected' : '' }}>
                                                                Rejected</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="mb-3">
                                                        <label for="admin_notes" class="form-label">Catatan Admin</label>
                                                        <textarea class="form-control" id="admin_notes" name="admin_notes" rows="3"
                                                            placeholder="Masukkan catatan untuk orang tua...">{{ $form->admin_notes }}</textarea>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-save"></i> Update Status
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Current Admin Notes -->
                        @if ($form->admin_notes)
                            <div class="row mt-4">
                                <div class="col-12">
                                    <div class="card border-secondary">
                                        <div class="card-header bg-secondary text-white">
                                            <h5 class="card-title mb-0">
                                                <i class="fas fa-sticky-note"></i>
                                                Catatan Admin Saat Ini
                                            </h5>
                                        </div>
                                        <div class="card-body">
                                            <p>{{ $form->admin_notes }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
