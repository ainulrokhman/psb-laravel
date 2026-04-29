@extends('layouts.main')

@section('content')
    <div class="row g-5 g-xl-10">
        <!--begin::Col - Profile Information-->
        <div class="col-xl-4">
            <!--begin::Card-->
            <div class="card card-flush h-xl-100">
                <!--begin::Card header-->
                <div class="card-header border-0 pt-7">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold text-gray-800">Informasi Profil</span>
                        <span class="text-gray-400 mt-1 fw-semibold fs-6">Detail akun Anda</span>
                    </h3>
                </div>
                <!--end::Card header-->

                <!--begin::Card body-->
                <div class="card-body pt-5">
                    <!--begin::User-->
                    <div class="d-flex align-items-center mb-7">
                        <div class="symbol symbol-circle symbol-50px me-3">
                            <div class="symbol-label fs-2 fw-bold text-primary bg-light-primary">
                                {{ strtoupper(substr($user->full_name ?? ($user->name ?? 'U'), 0, 1)) }}
                            </div>
                        </div>
                        <div class="flex-grow-1">
                            <div class="text-gray-800 text-hover-primary fs-6 fw-bold">
                                {{ $user->full_name ?? ($user->name ?? '-') }}
                            </div>
                            <span
                                class="badge badge-light-{{ $user->role->name === 'Administrator' ? 'danger' : ($user->role->name === 'Staff' ? 'warning' : 'primary') }} fw-bold">
                                {{ $user->role->name ?? '-' }}
                            </span>
                        </div>
                    </div>
                    <!--end::User-->

                    <!--begin::Info-->
                    <div class="separator separator-dashed my-5"></div>

                    <!--begin::Item-->
                    <div class="d-flex align-items-center mb-5">
                        <div class="flex-shrink-0 me-4">
                            <i class="ki-outline ki-phone fs-2 text-gray-500"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="text-gray-600 fs-7 fw-semibold">Nomor HP</div>
                            <div class="text-gray-800 fs-6 fw-bold">{{ $user->phone ?? '-' }}</div>
                        </div>
                    </div>
                    <!--end::Item-->

                    @if ($user->role->name === 'Santri' || $user->role->name === 'Wali')
                        <!--begin::Item-->
                        <div class="d-flex align-items-center mb-5">
                            <div class="flex-shrink-0 me-4">
                                <i class="ki-outline ki-tag fs-2 text-gray-500"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="text-gray-600 fs-7 fw-semibold">Jenjang</div>
                                <div class="text-gray-800 fs-6 fw-bold">
                                    {{ $user->jenjang->jenjang ?? '-' }}
                                    @if ($user->jenjang && $user->jenjang->jenjangKategori)
                                        <span
                                            class="badge badge-light-info">{{ $user->jenjang->jenjangKategori->kategori }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <!--end::Item-->

                        @if ($user->jenis_kelamin)
                            <!--begin::Item-->
                            <div class="d-flex align-items-center mb-5">
                                <div class="flex-shrink-0 me-4">
                                    <i
                                        class="ki-outline ki-{{ $user->jenis_kelamin === 'Laki-laki' ? 'user' : 'profile-user' }} fs-2 text-gray-500"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="text-gray-600 fs-7 fw-semibold">Jenis Kelamin</div>
                                    <div class="text-gray-800 fs-6 fw-bold">{{ $user->jenis_kelamin }}</div>
                                </div>
                            </div>
                            <!--end::Item-->
                        @endif

                        @if ($user->kategori)
                            <!--begin::Item-->
                            <div class="d-flex align-items-center mb-5">
                                <div class="flex-shrink-0 me-4">
                                    <i class="ki-outline ki-category fs-2 text-gray-500"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="text-gray-600 fs-7 fw-semibold">Kategori</div>
                                    <div class="text-gray-800 fs-6 fw-bold">{{ $user->kategori->kategori }}</div>
                                </div>
                            </div>
                            <!--end::Item-->
                        @endif
                    @endif

                    @if ($user->role->name === 'Administrator' && $user->assigned_jenjang_id)
                        <!--begin::Item-->
                        <div class="d-flex align-items-center mb-5">
                            <div class="flex-shrink-0 me-4">
                                <i class="ki-outline ki-tag fs-2 text-gray-500"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="text-gray-600 fs-7 fw-semibold">Jenjang yang Dikelola</div>
                                <div class="text-gray-800 fs-6 fw-bold">
                                    {{ $user->assignedJenjang->jenjang ?? '-' }}
                                    <span class="badge badge-light-primary">Admin Jenjang</span>
                                </div>
                            </div>
                        </div>
                        <!--end::Item-->
                    @elseif($user->role->name === 'Administrator')
                        <!--begin::Item-->
                        <div class="d-flex align-items-center mb-5">
                            <div class="flex-shrink-0 me-4">
                                <i class="ki-outline ki-shield-tick fs-2 text-gray-500"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="text-gray-600 fs-7 fw-semibold">Akses</div>
                                <div class="text-gray-800 fs-6 fw-bold">
                                    <span class="badge badge-light-success">Super Admin</span>
                                    <div class="fs-7 text-gray-600 mt-1">Akses ke semua jenjang</div>
                                </div>
                            </div>
                        </div>
                        <!--end::Item-->
                    @endif

                    <!--end::Info-->
                </div>
                <!--end::Card body-->
            </div>
            <!--end::Card-->
        </div>
        <!--end::Col-->

        <!--begin::Col - Update PIN-->
        <div class="col-xl-8">
            <!--begin::Card-->
            <div class="card card-flush h-xl-100">
                <!--begin::Card header-->
                <div class="card-header border-0 pt-7">
                    <h3 class="card-title align-items-start flex-column">
                        <span class="card-label fw-bold text-gray-800">Update PIN</span>
                        <span class="text-gray-400 mt-1 fw-semibold fs-6">Ubah PIN untuk keamanan akun Anda</span>
                    </h3>
                </div>
                <!--end::Card header-->

                <!--begin::Card body-->
                <div class="card-body pt-5">
                    <!--begin::Alert Info-->
                    <div class="alert alert-info d-flex align-items-center mb-8">
                        <i class="ki-outline ki-information-5 fs-2x text-info me-4"></i>
                        <div class="d-flex flex-column">
                            <h5 class="mb-1">Informasi Penting</h5>
                            <span>PIN minimal 6 karakter. Gunakan kombinasi angka yang mudah diingat namun aman.</span>
                        </div>
                    </div>
                    <!--end::Alert Info-->

                    <!--begin::Form-->
                    <form id="updatePinForm">
                        @csrf

                        <!--begin::Current PIN-->
                        <div class="mb-8">
                            <label class="form-label fw-bold text-gray-900 required">PIN Saat Ini</label>
                            <div class="input-group input-group-solid">
                                <input type="password" class="form-control" id="current_pin" name="current_pin"
                                    placeholder="Masukkan PIN saat ini" required minlength="6">
                                <button class="btn btn-secondary" type="button" id="toggleCurrentPin">
                                    <i class="ki-outline ki-eye fs-2"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback" id="current_pin_error"></div>
                        </div>
                        <!--end::Current PIN-->

                        <!--begin::New PIN-->
                        <div class="mb-8">
                            <label class="form-label fw-bold text-gray-900 required">PIN Baru</label>
                            <div class="input-group input-group-solid">
                                <input type="password" class="form-control" id="new_pin" name="new_pin"
                                    placeholder="Masukkan PIN baru (minimal 6 karakter)" required minlength="6">
                                <button class="btn btn-secondary" type="button" id="toggleNewPin">
                                    <i class="ki-outline ki-eye fs-2"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback" id="new_pin_error"></div>
                        </div>
                        <!--end::New PIN-->

                        <!--begin::Confirm New PIN-->
                        <div class="mb-8">
                            <label class="form-label fw-bold text-gray-900 required">Konfirmasi PIN Baru</label>
                            <div class="input-group input-group-solid">
                                <input type="password" class="form-control" id="new_pin_confirmation"
                                    name="new_pin_confirmation" placeholder="Masukkan ulang PIN baru" required
                                    minlength="6">
                                <button class="btn btn-secondary" type="button" id="toggleConfirmPin">
                                    <i class="ki-outline ki-eye fs-2"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback" id="new_pin_confirmation_error"></div>
                        </div>
                        <!--end::Confirm New PIN-->

                        <!--begin::Actions-->
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="ki-outline ki-check fs-2 me-2"></i>
                                Update PIN
                            </button>
                        </div>
                        <!--end::Actions-->
                    </form>
                    <!--end::Form-->
                </div>
                <!--end::Card body-->
            </div>
            <!--end::Card-->
        </div>
        <!--end::Col-->
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Toggle password visibility
            $('#toggleCurrentPin').on('click', function() {
                const input = $('#current_pin');
                const icon = $(this).find('i');
                if (input.attr('type') === 'password') {
                    input.attr('type', 'text');
                    icon.removeClass('ki-eye').addClass('ki-eye-slash');
                } else {
                    input.attr('type', 'password');
                    icon.removeClass('ki-eye-slash').addClass('ki-eye');
                }
            });

            $('#toggleNewPin').on('click', function() {
                const input = $('#new_pin');
                const icon = $(this).find('i');
                if (input.attr('type') === 'password') {
                    input.attr('type', 'text');
                    icon.removeClass('ki-eye').addClass('ki-eye-slash');
                } else {
                    input.attr('type', 'password');
                    icon.removeClass('ki-eye-slash').addClass('ki-eye');
                }
            });

            $('#toggleConfirmPin').on('click', function() {
                const input = $('#new_pin_confirmation');
                const icon = $(this).find('i');
                if (input.attr('type') === 'password') {
                    input.attr('type', 'text');
                    icon.removeClass('ki-eye').addClass('ki-eye-slash');
                } else {
                    input.attr('type', 'password');
                    icon.removeClass('ki-eye-slash').addClass('ki-eye');
                }
            });

            // Handle form submission
            $('#updatePinForm').on('submit', function(e) {
                e.preventDefault();

                // Clear previous errors
                $('.form-control').removeClass('is-invalid');
                $('.invalid-feedback').text('');

                // Get form data
                const formData = new FormData(this);

                // Show loading state
                $('#submitBtn').prop('disabled', true);
                $('#submitBtn').html(
                    '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...');

                // Submit form via AJAX
                $.ajax({
                    url: '{{ route('settings.update-pin.post') }}',
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        // Reset button state
                        $('#submitBtn').prop('disabled', false);
                        $('#submitBtn').html(
                            '<i class="ki-outline ki-check fs-2 me-2"></i>Update PIN');

                        // Show success message
                        Swal.fire({
                            title: 'Berhasil!',
                            text: response.message,
                            icon: 'success',
                            confirmButtonText: 'OK',
                            timer: 3000,
                            timerProgressBar: true
                        }).then(() => {
                            // Reset form
                            $('#updatePinForm')[0].reset();
                        });
                    },
                    error: function(xhr) {
                        // Reset button state
                        $('#submitBtn').prop('disabled', false);
                        $('#submitBtn').html(
                            '<i class="ki-outline ki-check fs-2 me-2"></i>Update PIN');

                        let errorMessage = 'Terjadi kesalahan saat memperbarui PIN.';

                        if (xhr.status === 422) {
                            // Validation errors
                            const errors = xhr.responseJSON.errors;
                            for (const field in errors) {
                                const fieldElement = $(`#${field}`);
                                fieldElement.addClass('is-invalid');
                                $(`#${field}_error`).text(errors[field][0]);
                            }
                            errorMessage = 'Mohon periksa kembali form Anda.';
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }

                        // Show error message
                        Swal.fire({
                            title: 'Gagal!',
                            text: errorMessage,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                });
            });

            // Show success message if exists
            @if (session('success'))
                Swal.fire({
                    title: 'Berhasil!',
                    text: '{{ session('success') }}',
                    icon: 'success',
                    confirmButtonText: 'OK',
                    timer: 3000,
                    timerProgressBar: true
                });
            @endif

            // Show error message if exists
            @if (session('error'))
                Swal.fire({
                    title: 'Gagal!',
                    text: '{{ session('error') }}',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            @endif
        });
    </script>
@endpush
