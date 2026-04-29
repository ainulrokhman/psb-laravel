@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="mb-6">
                    <h1 class="h3 mb-0">Profil Staff</h1>
                    <p class="text-muted">Informasi profil dan pengaturan akun</p>
                </div>

                <!-- Profile Information Card -->
                <div class="row mb-6">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-profile-user fs-4 me-2"></i>
                                    Informasi Profil
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-3 text-center mb-4 mb-md-0">
                                        <div class="symbol symbol-circle symbol-80px">
                                            <div class="symbol-label bg-light-primary">
                                                <i class="ki-outline ki-profile-user fs-2x text-primary"></i>
                                            </div>
                                        </div>
                                        <h5 class="fw-bold mt-3 mb-1">{{ $user->full_name }}</h5>
                                        <p class="text-muted fs-7 mb-2">{{ $user->role->name ?? 'Staff' }}</p>
                                        <span class="badge badge-light-primary">{{ $user->phone }}</span>
                                    </div>
                                    <div class="col-md-9">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="border border-gray-200 border-dashed rounded p-3 mb-0">
                                                    <label class="form-label text-muted fs-7">Email</label>
                                                    <p class="mb-0 fw-semibold">{{ $user->email }}</p>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="border border-gray-200 border-dashed rounded p-3 mb-0">
                                                    <label class="form-label text-muted fs-7">NIK</label>
                                                    <p class="mb-0 fw-semibold">{{ $user->nik }}</p>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="border border-gray-200 border-dashed rounded p-3 mb-0">
                                                    <label class="form-label text-muted fs-7">Jenis Kelamin</label>
                                                    <p class="mb-0 fw-semibold">{{ $user->jenis_kelamin }}</p>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="border border-gray-200 border-dashed rounded p-3 mb-0">
                                                    <label class="form-label text-muted fs-7">Tanggal Lahir</label>
                                                    <p class="mb-0 fw-semibold">
                                                        {{ \Carbon\Carbon::parse($user->tanggal_lahir)->format('d/m/Y') }}
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="border border-gray-200 border-dashed rounded p-3 mb-0">
                                                    <label class="form-label text-muted fs-7">Tempat Lahir</label>
                                                    <p class="mb-0 fw-semibold">{{ $user->tempat_lahir }}</p>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="border border-gray-200 border-dashed rounded p-3 mb-0">
                                                    <label class="form-label text-muted fs-7">Kewarganegaraan</label>
                                                    <p class="mb-0 fw-semibold">{{ $user->kewarganegaraan }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Address Information -->
                <div class="row mb-6">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-geolocation fs-4 me-2"></i>
                                    Informasi Alamat
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="border border-gray-200 border-dashed rounded p-3 mb-0">
                                            <label class="form-label text-muted fs-7">Tempat Tinggal</label>
                                            <p class="mb-0 fw-semibold">{{ $user->tempat_tinggal }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border border-gray-200 border-dashed rounded p-3 mb-0">
                                            <label class="form-label text-muted fs-7">Provinsi</label>
                                            <p class="mb-0 fw-semibold">{{ $user->provinsi }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border border-gray-200 border-dashed rounded p-3 mb-0">
                                            <label class="form-label text-muted fs-7">Kabupaten/Kota</label>
                                            <p class="mb-0 fw-semibold">{{ $user->kab_kota }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border border-gray-200 border-dashed rounded p-3 mb-0">
                                            <label class="form-label text-muted fs-7">Kecamatan</label>
                                            <p class="mb-0 fw-semibold">{{ $user->kecamatan }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="border border-gray-200 border-dashed rounded p-3 mb-0">
                                            <label class="form-label text-muted fs-7">Kelurahan</label>
                                            <p class="mb-0 fw-semibold">{{ $user->kelurahan }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Profile Form -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-notepad-edit fs-4 me-2"></i>
                                    Edit Profil
                                </h5>
                            </div>
                            <div class="card-body">
                                <form id="profileForm">
                                    @csrf
                                    <div class="row">
                                        <!-- Personal Information -->
                                        <div class="col-md-6">
                                            <h6 class="text-gray-800 fw-bold mb-3">
                                                <i class="ki-outline ki-profile-user fs-5 me-2"></i>Informasi Personal
                                            </h6>

                                            <div class="mb-3">
                                                <label for="full_name" class="form-label">Nama Lengkap</label>
                                                <input type="text" class="form-control" id="full_name" name="full_name"
                                                    value="{{ $user->full_name }}">
                                            </div>

                                            <div class="mb-3">
                                                <label for="phone" class="form-label">Nomor Telepon</label>
                                                <input type="text" class="form-control" id="phone" name="phone"
                                                    value="{{ $user->phone }}">
                                            </div>

                                            <div class="mb-3">
                                                <label for="email" class="form-label">Email</label>
                                                <input type="email" class="form-control" id="email" name="email"
                                                    value="{{ $user->email }}">
                                            </div>

                                            <div class="mb-3">
                                                <label for="nik" class="form-label">NIK</label>
                                                <input type="text" class="form-control" id="nik" name="nik"
                                                    value="{{ $user->nik }}">
                                            </div>

                                            <div class="mb-3">
                                                <label for="jenis_kelamin" class="form-label">Jenis Kelamin</label>
                                                <select class="form-control" id="jenis_kelamin" name="jenis_kelamin">
                                                    <option value="">Pilih Jenis Kelamin</option>
                                                    <option value="Laki-laki"
                                                        {{ $user->jenis_kelamin == 'Laki-laki' ? 'selected' : '' }}>
                                                        Laki-laki</option>
                                                    <option value="Perempuan"
                                                        {{ $user->jenis_kelamin == 'Perempuan' ? 'selected' : '' }}>
                                                        Perempuan</option>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Birth Information -->
                                        <div class="col-md-6">
                                            <h6 class="text-gray-800 fw-bold mb-3">
                                                <i class="ki-outline ki-calendar fs-5 me-2"></i>Informasi Kelahiran
                                            </h6>

                                            <div class="mb-3">
                                                <label for="tempat_lahir" class="form-label">Tempat Lahir</label>
                                                <input type="text" class="form-control" id="tempat_lahir"
                                                    name="tempat_lahir" value="{{ $user->tempat_lahir }}">
                                            </div>

                                            <div class="mb-3">
                                                <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                                                <input type="date" class="form-control" id="tanggal_lahir"
                                                    name="tanggal_lahir" value="{{ $user->tanggal_lahir }}">
                                            </div>

                                            <div class="mb-3">
                                                <label for="kewarganegaraan" class="form-label">Kewarganegaraan</label>
                                                <select class="form-control" id="kewarganegaraan" name="kewarganegaraan">
                                                    <option value="">Pilih Kewarganegaraan</option>
                                                    <option value="WNI"
                                                        {{ $user->kewarganegaraan == 'WNI' ? 'selected' : '' }}>WNI
                                                    </option>
                                                    <option value="WNA"
                                                        {{ $user->kewarganegaraan == 'WNA' ? 'selected' : '' }}>WNA
                                                    </option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Address Information -->
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <h6 class="text-primary mb-3">Informasi Alamat</h6>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="tempat_tinggal" class="form-label">Tempat Tinggal</label>
                                                <input type="text" class="form-control" id="tempat_tinggal"
                                                    name="tempat_tinggal" value="{{ $user->tempat_tinggal }}">
                                            </div>

                                            <div class="mb-3">
                                                <label for="provinsi" class="form-label">Provinsi</label>
                                                <input type="text" class="form-control" id="provinsi"
                                                    name="provinsi" value="{{ $user->provinsi }}">
                                            </div>

                                            <div class="mb-3">
                                                <label for="kab_kota" class="form-label">Kabupaten/Kota</label>
                                                <input type="text" class="form-control" id="kab_kota"
                                                    name="kab_kota" value="{{ $user->kab_kota }}">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="kecamatan" class="form-label">Kecamatan</label>
                                                <input type="text" class="form-control" id="kecamatan"
                                                    name="kecamatan" value="{{ $user->kecamatan }}">
                                            </div>

                                            <div class="mb-3">
                                                <label for="kelurahan" class="form-label">Kelurahan</label>
                                                <input type="text" class="form-control" id="kelurahan"
                                                    name="kelurahan" value="{{ $user->kelurahan }}">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Password Change -->
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <h6 class="text-gray-800 fw-bold mb-3">
                                                <i class="ki-outline ki-lock fs-5 me-2"></i>Ubah Password (Opsional)
                                            </h6>
                                            <p class="text-muted">Kosongkan jika tidak ingin mengubah password</p>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="current_password" class="form-label">Password Lama</label>
                                                <input type="password" class="form-control" id="current_password"
                                                    name="current_password">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="new_password" class="form-label">Password Baru</label>
                                                <input type="password" class="form-control" id="new_password"
                                                    name="new_password">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="new_password_confirmation" class="form-label">Konfirmasi
                                                    Password Baru</label>
                                                <input type="password" class="form-control"
                                                    id="new_password_confirmation" name="new_password_confirmation">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Submit Button -->
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="ki-outline ki-check fs-4 me-2"></i>
                                                Simpan Perubahan
                                            </button>
                                            <button type="button" class="btn btn-light-secondary ms-2"
                                                onclick="resetForm()">
                                                <i class="ki-outline ki-arrows-circle fs-4 me-2"></i>
                                                Reset
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Profile form submission
            $('#profileForm').on('submit', function(e) {
                e.preventDefault();

                // Show loading state
                const submitBtn = $(this).find('button[type="submit"]');
                const originalText = submitBtn.html();
                submitBtn.html('<i class="fas fa-spinner fa-spin mr-2"></i> Menyimpan...');
                submitBtn.prop('disabled', true);

                // Collect form data
                const formData = new FormData(this);

                $.ajax({
                    url: '{{ route('staff.profile.update') }}',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: response.message,
                                timer: 3000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message
                            });
                        }
                    },
                    error: function(xhr) {
                        const response = xhr.responseJSON;
                        let errorMessage = 'Terjadi kesalahan saat menyimpan profil';

                        if (response.errors) {
                            // Show validation errors
                            let errorList = '<ul class="mb-0">';
                            Object.keys(response.errors).forEach(function(key) {
                                errorList += '<li>' + response.errors[key][0] + '</li>';
                            });
                            errorList += '</ul>';

                            Swal.fire({
                                icon: 'error',
                                title: 'Validasi Gagal',
                                html: errorList
                            });
                        } else if (response.message) {
                            errorMessage = response.message;
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: errorMessage
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: errorMessage
                            });
                        }
                    },
                    complete: function() {
                        // Reset button state
                        submitBtn.html(originalText);
                        submitBtn.prop('disabled', false);
                    }
                });
            });
        });

        function resetForm() {
            Swal.fire({
                title: 'Konfirmasi',
                text: 'Apakah Anda yakin ingin mereset form? Semua perubahan yang belum disimpan akan hilang.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Reset!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    location.reload();
                }
            });
        }
    </script>
@endpush

@push('styles')
    <style>
        .form-label {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
    </style>
@endpush
