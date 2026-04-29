@extends('layouts.main')

@section('title', 'Import Staff')

@php
    use App\Models\Role;
@endphp

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-upload mr-2"></i>Import Data Staff
                    </h3>
                </div>
                <div class="card-body">
                    <!-- SweetAlert notifications will be shown here -->

                    <div class="row">
                        <div class="col-md-8">
                            <!-- Configuration Section -->
                            <div class="card bg-light mb-4">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-cog mr-2"></i>Konfigurasi Default
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <strong>Role Default:</strong> Staff<br>
                                                <strong>Jenis Kelamin:</strong> Laki-laki (Default)<br>
                                                <strong>Kewarganegaraan:</strong> WNI
                                            </small>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <strong>Tanggal Lahir:</strong> 1990-01-01 (Default)<br>
                                                <strong>Jenjang:</strong> Default<br>
                                                <strong>Kategori:</strong> Default
                                            </small>
                                        </div>
                                    </div>
                                    <div class="row mt-2">
                                        <div class="col-12">
                                            <div class="alert alert-info">
                                                <i class="fas fa-gift mr-2"></i>
                                                <strong>Referral Code:</strong> Setiap staff yang diimport akan otomatis mendapatkan referral code unik dengan format <code>STAFF00001</code>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <form action="{{ route('admin.import-staff.upload') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="form-group">
                                    <label for="excel_file">
                                        <i class="fas fa-file-excel mr-1"></i>Pilih File Excel
                                    </label>
                                    <div class="input-group">
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input @error('excel_file') is-invalid @enderror" 
                                                   id="excel_file" name="excel_file" accept=".xlsx,.xls" required>
                                            <label class="custom-file-label" for="excel_file">Pilih file Excel...</label>
                                        </div>
                                        <div class="input-group-append">
                                            <button class="btn btn-outline-secondary" type="button" id="clearFile">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                    @error('excel_file')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        Format file: .xlsx atau .xls (maksimal 2MB)
                                    </small>
                                </div>

                                <div class="form-group">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-upload mr-2"></i>Import Data
                                    </button>
                                    <a href="{{ route('admin.import-staff.template') }}" class="btn btn-success ml-2" id="downloadTemplate">
                                        <i class="fas fa-download mr-2"></i>Download Template
                                    </a>
                                </div>
                            </form>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-info-circle mr-2"></i>Panduan Import
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <h6><i class="fas fa-list-ol mr-1"></i>Format Data:</h6>
                                    <ul class="list-unstyled">
                                        <li><strong>Kolom A:</strong> NAMA STAFF</li>
                                        <li><strong>Kolom B:</strong> No. HP</li>
                                    </ul>
                                    
                                    <h6 class="mt-3"><i class="fas fa-exclamation-triangle mr-1"></i>Catatan:</h6>
                                    <ul class="list-unstyled">
                                        <li>• No. HP harus unik</li>
                                        <li>• Nama staff wajib diisi</li>
                                        <li>• Data lainnya akan menggunakan default</li>
                                        <li>• <strong>Referral code akan otomatis dibuat</strong></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-table mr-2"></i>Contoh Format Excel
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm">
                                            <thead class="bg-primary text-white">
                                                <tr>
                                                    <th>A</th>
                                                    <th>B</th>
                                                    <th>C (Otomatis)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td><strong>NAMA STAFF</strong></td>
                                                    <td><strong>No. HP</strong></td>
                                                    <td><strong>REFERRAL CODE</strong></td>
                                                </tr>
                                                <tr>
                                                    <td>Ahmad Rizki</td>
                                                    <td>081234567890</td>
                                                    <td><span class="badge badge-success">STAFF00001</span></td>
                                                </tr>
                                                <tr>
                                                    <td>Siti Aminah</td>
                                                    <td>081234567891</td>
                                                    <td><span class="badge badge-success">STAFF00002</span></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-3">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle mr-1"></i>
                                            <strong>Kolom C:</strong> Referral code akan otomatis dibuat dengan format <code>STAFF</code> + 5 digit angka
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // File input change
    document.getElementById('excel_file').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const fileName = file.name;
            const fileSize = (file.size / 1024 / 1024).toFixed(2); // Convert to MB
            const fileType = file.type;
            
            document.querySelector('.custom-file-label').textContent = fileName;
            
            // Validate file type
            if (!fileType.includes('sheet') && !fileType.includes('excel') && !fileName.endsWith('.xlsx') && !fileName.endsWith('.xls')) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Format File Tidak Sesuai!',
                    text: 'File harus berupa Excel (.xlsx atau .xls)',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#ffc107'
                });
                this.value = '';
                document.querySelector('.custom-file-label').textContent = 'Pilih file Excel...';
                return;
            }
            
            // Validate file size (max 2MB)
            if (file.size > 2 * 1024 * 1024) {
                Swal.fire({
                    icon: 'error',
                    title: 'File Terlalu Besar!',
                    text: 'Ukuran file maksimal 2MB. File Anda: ' + fileSize + 'MB',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#dc3545'
                });
                this.value = '';
                document.querySelector('.custom-file-label').textContent = 'Pilih file Excel...';
                return;
            }
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'File Dipilih!',
                text: `File "${fileName}" (${fileSize}MB) siap untuk diimport`,
                confirmButtonText: 'OK',
                confirmButtonColor: '#28a745',
                timer: 3000,
                timerProgressBar: true
            });
        } else {
            document.querySelector('.custom-file-label').textContent = 'Pilih file Excel...';
        }
    });

    // Clear file button
    document.getElementById('clearFile').addEventListener('click', function() {
        document.getElementById('excel_file').value = '';
        document.querySelector('.custom-file-label').textContent = 'Pilih file Excel...';
    });

    // Download template with SweetAlert
    document.getElementById('downloadTemplate').addEventListener('click', function(e) {
        e.preventDefault();
        
        Swal.fire({
            title: 'Download Template',
            text: 'Template Excel akan didownload dengan format yang sudah disesuaikan.',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Download',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = this.href;
            }
        });
    });

    // Form validation with SweetAlert
    document.querySelector('form').addEventListener('submit', function(e) {
        const fileInput = document.getElementById('excel_file');
        if (!fileInput.files.length) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'File Belum Dipilih!',
                text: 'Silakan pilih file Excel terlebih dahulu!',
                confirmButtonText: 'OK',
                confirmButtonColor: '#3085d6'
            });
            return false;
        }
    });

    // Show success message
    @if(session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: '{{ session('success') }}',
            confirmButtonText: 'OK',
            confirmButtonColor: '#28a745',
            timer: 5000,
            timerProgressBar: true
        });
    @endif

    // Show error message
    @if(session('error'))
        Swal.fire({
            icon: 'error',
            title: 'Import Gagal!',
            text: '{{ session('error') }}',
            confirmButtonText: 'OK',
            confirmButtonColor: '#dc3545'
        });
    @endif

    // Show validation errors
    @if($errors->any())
        Swal.fire({
            icon: 'error',
            title: 'Validasi Gagal!',
            html: `
                <ul style="text-align: left; margin: 0; padding-left: 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            `,
            confirmButtonText: 'OK',
            confirmButtonColor: '#dc3545'
        });
    @endif

    // Show confirmation before import
    document.querySelector('form').addEventListener('submit', function(e) {
        const fileInput = document.getElementById('excel_file');
        if (fileInput.files.length) {
            e.preventDefault();
            
            Swal.fire({
                title: 'Konfirmasi Import',
                text: 'Apakah Anda yakin ingin mengimport data staff? Pastikan file Excel sudah sesuai format.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Import Sekarang!',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#dc3545',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    Swal.fire({
                        title: 'Memproses Import...',
                        text: 'Mohon tunggu, data sedang diproses',
                        icon: 'info',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Submit form
                    this.submit();
                }
            });
        }
    });
});
</script>
@endpush
@endsection
