@extends('layouts.main')

@push('styles')
    <style>
        /* Custom styling for toggle buttons to ensure text visibility */
        .btn-check:checked+.btn-outline-primary .opacity-75,
        .btn-check:checked+.btn-outline-success .opacity-75 {
            opacity: 0.9 !important;
            color: rgba(255, 255, 255, 0.9) !important;
        }

        .btn-outline-primary .opacity-75,
        .btn-outline-success .opacity-75 {
            color: rgba(0, 0, 0, 0.75) !important;
        }

        .btn-check:checked+.btn-outline-primary,
        .btn-check:checked+.btn-outline-success {
            color: white !important;
        }

        .btn-check:checked+.btn-outline-primary .fw-bold,
        .btn-check:checked+.btn-outline-success .fw-bold {
            color: white !important;
        }
    </style>
@endpush

@section('content')
    <ul class="nav nav-tabs nav-line-tabs nav-line-tabs-2x mb-5 fs-6">
        <li class="nav-item">
            <a class="nav-link active" data-bs-toggle="tab" href="#tab_santri" id="tab_santri_link">Calon Santri</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-bs-toggle="tab" href="#tab_wali" id="tab_wali_link">Orang Tua / Wali</a>
        </li>
    </ul>
    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab_santri" role="tabpanel">
            <!-- Required Fields Information for Student Biodata -->
            @if(!empty($missingSantriFields))
                <div class="card bg-light-warning mb-5">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="symbol symbol-50px me-4">
                                <div class="symbol-label bg-warning">
                                    <i class="ki-outline ki-information-2 fs-2x text-white"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="text-warning mb-1">Field Wajib yang Belum Diisi - Biodata Calon Santri</h5>
                                <div class="text-muted fs-6">Silakan lengkapi field berikut untuk melanjutkan:
                                </div>
                            </div>
                        </div>
                        <div class="row mt-4">
                            @php
                                $groupedFields = collect($missingSantriFields)->groupBy('step_name');
                            @endphp
                            @foreach($groupedFields as $stepName => $fields)
                                <div class="col-md-6 mb-4">
                                    <h6 class="fw-bold text-gray-800 mb-3">
                                        <i class="ki-outline ki-file-down text-warning fs-6 me-2"></i>
                                        {{ $stepName }}
                                    </h6>
                                    <ul class="list-unstyled">
                                        @foreach($fields as $field)
                                            <li class="mb-2">
                                                <i class="ki-outline ki-cross-circle text-danger fs-6 me-2"></i>
                                                <strong>{{ $field['field_label'] }}</strong>
                                                <a href="#{{ $field['step_slug'] }}" class="text-primary ms-2" onclick="document.querySelector('[href=\'#{{ $field['step_slug'] }}\']').click(); return false;">
                                                    <i class="ki-outline ki-arrow-right fs-7"></i> Isi Sekarang
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                        <div class="alert alert-warning mt-3">
                            <i class="ki-outline ki-information-2 fs-6 me-2"></i>
                            <small><strong>Catatan:</strong> Field di atas wajib diisi untuk dapat melanjutkan ke tahap berikutnya.</small>
                        </div>
                    </div>
                </div>
            @else
                <div class="card bg-light-success mb-5">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="symbol symbol-50px me-4">
                                <div class="symbol-label bg-success">
                                    <i class="ki-outline ki-check-circle fs-2x text-white"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="text-success mb-1">Semua Field Wajib Sudah Diisi</h5>
                                <div class="text-muted fs-6">Biodata Calon Santri sudah lengkap. Anda dapat melanjutkan ke tahap berikutnya.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
            <div class="row">
                <div class="col-md-auto">
                    <ul class="nav nav-tabs nav-pills border-0 flex-row flex-md-column me-5 mb-3 mb-md-0 fs-6">
                        @foreach($santriSteps as $index => $step)
                            <li class="nav-item me-0">
                                <a class="nav-link {{ $index === 0 ? 'active rounded-bottom-0' : ($index === count($santriSteps) - 1 ? 'rounded-top-0' : 'rounded-top-0 rounded-bottom-0') }}" 
                                   data-bs-toggle="tab" href="#{{ $step->step_slug }}">
                                    <span class="d-flex flex-column align-items-start">
                                        <span class="fs-7 fw-bold">{{ $step->step_name }}</span>
                                        <span class="fs-7">Langkah {{ $loop->iteration }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="col-md">
                    <div class="tab-content">
                        @foreach($santriSteps as $index => $step)
                            @php
                                $fields = $configService->getFieldsForStep($jenjangId, $step->step_slug);
                                $visibleFields = $fields->where('is_visible', true)->sortBy('field_order');
                            @endphp
                            <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="{{ $step->step_slug }}" role="tabpanel">
                                @php
                                    $hasFileField = $visibleFields->contains(function($field) {
                                        return $field->field_type === 'file';
                                    });
                                @endphp
                                <form id="form-{{ $step->step_slug }}" class="form fv-plugins-bootstrap5 fv-plugins-framework row"
                                    action="{{ route('santri.biodata.store', $step->step_slug) }}" method="post"
                                    @if($hasFileField) enctype="multipart/form-data" @endif>
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $user->id }}">
                                    
                                    {{-- Render fields dinamis menggunakan component --}}
                                    @foreach($visibleFields as $field)
                                        <x-biodata-field :field="$field" :user="$user" />
                                    @endforeach
                                    
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            
            {{-- Keep old form structure for backward compatibility (optional, bisa dihapus setelah migration) --}}
            <div class="row" style="display: none;">
                <div class="col-md-auto">
                    <ul class="nav nav-tabs nav-pills border-0 flex-row flex-md-column me-5 mb-3 mb-md-0 fs-6">
                        <li class="nav-item me-0">
                            <a class="nav-link active rounded-bottom-0" data-bs-toggle="tab" href="#santri1_old">
                                <span class="d-flex flex-column align-items-start">
                                    <span class="fs-7 fw-bold">Kenalkan Dirimu</span>
                                    <span class="fs-7">Langkah Pertama</span>
                                </span>
                            </a>
                        </li>
                        <li class="nav-item me-0">
                            <a class="nav-link rounded-top-0 rounded-bottom-0" data-bs-toggle="tab" href="#santri2_old">
                                <span class="d-flex flex-column align-items-start">
                                    <span class="fs-7 fw-bold">Jelaskan Keadaan Jasmanimu</span>
                                    <span class="fs-7">Langkah Kedua</span>
                                </span>
                            </a>
                        </li>
                        <li class="nav-item me-0">
                            <a class="nav-link rounded-top-0 rounded-bottom-0" data-bs-toggle="tab" href="#santri3_old">
                                <span class="d-flex flex-column align-items-start">
                                    <span class="fs-7 fw-bold">Jelaskan Sekolah Asal Kamu</span>
                                    <span class="fs-7">Langkah Ketiga</span>
                                </span>
                            </a>
                        </li>
                        <li class="nav-item me-0">
                            <a class="nav-link rounded-top-0" data-bs-toggle="tab" href="#santri5_old">
                                <span class="d-flex flex-column align-items-start">
                                    <span class="fs-7 fw-bold">Informasi Saudara Kandung</span>
                                    <span class="fs-7">Langkah Keempat</span>
                                </span>
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="col-md">
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="santri1_old" role="tabpanel">
                            <form id="form-santri-1" class="form fv-plugins-bootstrap5 fv-plugins-framework row"
                                action="{{ route('santri.biodata.santri1') }}" method="post">
                                @csrf
                                <input type="hidden" name="id" value="{{ $user->id }}">
                                <!--begin::Input group-->
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">NIK</span>
                                        <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="Sesuaikan Dengan Kartu Keluarga">
                                            <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                                        </span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="text" class="form-control form-control-solid" placeholder=""
                                        name="nik" value="{{ old('nik') ?? $user->nik }}">
                                    @error('nik')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}</div>
                                    @enderror
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">Tempat Tinggal</span>
                                        <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="Pilih Sesuai Tempat Tinggal Saat Ini">
                                            <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                                        </span>
                                    </label>
                                    <!--end::Label-->
                                    <select class="form-select form-select-solid" name="address">
                                        <option disabled selected>Pilih Tempat Tinggal</option>
                                        @foreach ($tempat_tinggal as $value)
                                            <option
                                                {{ $value == (old('address') ?? $user->tempat_tinggal) ? 'selected' : '' }}>
                                                {{ $value }}</option>
                                        @endforeach
                                    </select>
                                    @error('address')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}</div>
                                    @enderror
                                </div>
                                <!--begin::Input group-->
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">Nama Lengkap</span>
                                        <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="Sesuaikan Dengan Akte Kelahiran">
                                            <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                                        </span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="text" class="form-control form-control-solid" placeholder=""
                                        name="fullname" value="{{ $user->full_name }}">
                                    @error('fullname')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}</div>
                                    @enderror
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span>Kewarganegaraan</span>
                                    </label>
                                    <!--end::Label-->
                                    <select class="form-select form-select-solid" name="kewarganegaraan">
                                        <!-- <option value="" disabled selected>Pilih Tempat Tinggal</option> -->
                                        <option
                                            {{ (old('kewarganegaraan') ?? $user->kewarganegaraan) == 'WNI' ? 'selected' : '' }}>
                                            WNI</option>
                                        <option
                                            {{ (old('kewarganegaraan') ?? $user->kewarganegaraan) == 'WNA' ? 'selected' : '' }}>
                                            WNA</option>
                                    </select>
                                    <div
                                        class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                    </div>
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">Jenis Kelamin</span>
                                    </label>
                                    <!--end::Label-->
                                    <select class="form-select form-select-solid" name="gender">
                                        <!-- <option value="" disabled selected>Pilih Tempat Tinggal</option> -->
                                        <option
                                            {{ (old('gender') ?? $user->jenis_kelamin) == 'Laki-laki' ? 'selected' : '' }}>
                                            Laki-laki</option>
                                        <option
                                            {{ (old('gender') ?? $user->jenis_kelamin) == 'Perempuan' ? 'selected' : '' }}>
                                            Perempuan</option>
                                    </select>
                                    @error('gender')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}</div>
                                    @enderror
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">Anak Ke-</span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="number" class="form-control form-control-solid" placeholder=""
                                        name="anak_ke" min="1" value="{{ old('anak_ke') ?? $user->anak_ke }}">
                                    <div
                                        class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                    </div>
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span>Tempat Lahir</span>
                                        <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="Sesuaikan Dengan Akte Kelahiran">
                                            <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                                        </span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="text" class="form-control form-control-solid" placeholder=""
                                        name="tempat_lahir" value="{{ old('tempat_lahir') ?? $user->tempat_lahir }}">
                                    <div
                                        class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                    </div>
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">Jumlah Saudara Kandung</span>
                                        <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="Tidak Termasuk Calon Peserta">
                                            <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                                        </span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="number" class="form-control form-control-solid" min="0"
                                        name="saudara_kandung"
                                        value="{{ old('saudara_kandung') ?? $user->saudara_kandung }}">
                                    <div
                                        class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                    </div>
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">Tanggal Lahir</span>
                                        <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="Bulan / Tanggal / Tahun">
                                            <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                                        </span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="date" class="form-control form-control-solid" name="birthday"
                                        value="{{ old('tanggal_lahir') ?? $user->tanggal_lahir }}">
                                    @error('birthday')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}</div>
                                    @enderror
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">Jumlah Saudara Tiri</span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="number" class="form-control form-control-solid" min="0"
                                        name="saudara_tiri" value="{{ old('saudara_tiri') ?? $user->saudara_tiri }}">
                                    <div
                                        class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                    </div>
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span>Email</span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="text" class="form-control form-control-solid" name="email"
                                        value="{{ old('email') ?? $user->email }}">
                                    @error('email')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}</div>
                                    @enderror
                                </div>
                                <button type="submit" class="btn btn-primary">Simpan</button>
                            </form>
                        </div>
                        <div class="tab-pane fade" id="santri2_old" role="tabpanel">
                            <form id="form-santri-2" class="form fv-plugins-bootstrap5 fv-plugins-framework row"
                                action="{{ route('santri.biodata.santri2') }}" method="POST">
                                @csrf
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">Berat Badan</span>
                                        <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="Dalam Kilo Gram">
                                            <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                                        </span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="number" class="form-control form-control-solid" name="bb"
                                        value="{{ old('bb') ?? $user->berat_badan }}">
                                    @error('bb')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}</div>
                                    @enderror
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span>Golongan Darah</span>
                                    </label>
                                    <!--end::Label-->
                                    <select class="form-select form-select-solid" name="gol">
                                        <option disabled selected>Pilih Golongan Darah</option>
                                        @foreach ($golongan_darah as $value)
                                            <option
                                                {{ $value == (old('gol') ?? $user->golongan_darah) ? 'selected' : '' }}>
                                                {{ $value }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">Tinggi Badan</span>
                                        <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="Dalam CM">
                                            <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                                        </span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="number" class="form-control form-control-solid" name="tb"
                                        value="{{ old('tb') ?? $user->tinggi_badan }}">

                                    @error('tb')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}</div>
                                    @enderror
                                </div>
                                <div
                                    class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span>Riwayat Penyakit</span>
                                        <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="Penyakit Yang Sering Di Idap / Penyakit Keras">
                                            <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                                        </span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="text" class="form-control form-control-solid" name="riwayat"
                                        value="{{ old('riwayat') ?? $user->riwayat_penyakit }}">

                                    @error('riwayat')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                                <button type="submit" class="btn btn-primary">Simpan</button>
                            </form>
                        </div>
                        <div class="tab-pane fade" id="santri3" role="tabpanel">
                            <form id="form-santri-3" class="form fv-plugins-bootstrap5 fv-plugins-framework"
                                action="{{ route('santri.biodata.santri3') }}" method="POST">
                                @csrf
                                <div
                                    class="col-md-12 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">NISN</span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="number" class="form-control form-control-solid" name="nisn"
                                        min="30" value="{{ old('nisn') ?? $user->nisn }}">

                                    @error('nisn')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                                <div
                                    class="col-md-12 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span class="required">Nama Sekolah</span>
                                        <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="Cari sekolah dari daftar resmi atau tulis nama sekolah sendiri">
                                            <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                                        </span>
                                    </label>
                                    <!--end::Label-->

                                    <!-- Toggle between API search and manual input -->
                                    <div class="mb-4">
                                        <div class="card bg-light-info">
                                            <div class="card-body py-3">
                                                <div class="d-flex align-items-center mb-3">
                                                    <i class="ki-outline ki-information-2 fs-2 text-info me-3"></i>
                                                    <div>
                                                        <h6 class="text-info mb-1">Pilih Cara Mencari Sekolah</h6>
                                                        <p class="text-muted mb-0 fs-7">Pilih salah satu cara di bawah ini
                                                            untuk mengisi data sekolah</p>
                                                    </div>
                                                </div>
                                                <div class="btn-group w-100" role="group"
                                                    aria-label="Pilih cara mencari sekolah">
                                                    <input type="radio" class="btn-check" name="school_input_method"
                                                        id="api_search" value="api" checked>
                                                    <label class="btn btn-outline-primary" for="api_search">
                                                        <div class="text-start">
                                                            <div class="fw-bold">Cari Sekolah</div>
                                                            <small class="opacity-75">Dari daftar resmi</small>
                                                        </div>
                                                    </label>

                                                    <input type="radio" class="btn-check" name="school_input_method"
                                                        id="manual_input" value="manual">
                                                    <label class="btn btn-outline-success" for="manual_input">
                                                        <div class="text-start">
                                                            <div class="fw-bold">Tulis Sendiri</div>
                                                            <small class="opacity-75">Jika tidak ditemukan</small>
                                                        </div>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- API Search Section -->
                                    <div id="api_search_section">
                                        <select class="form-select" data-control="select2" name="sekolah" id="sekolah"
                                            data-placeholder="Ketik nama sekolah untuk mencari...">
                                            <option>{{ old('sekolah') ?? $user->asal_sekolah }}</option>
                                        </select>
                                        <div class="form-text mt-1">
                                            <i class="ki-outline ki-information-2 fs-6 me-1"></i>
                                            Mulai ketik nama sekolah, sistem akan menampilkan daftar sekolah yang sesuai
                                        </div>
                                    </div>

                                    <!-- Manual Input Section -->
                                    <div id="manual_input_section" class="d-none">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <input type="text" class="form-control form-control-solid"
                                                    name="sekolah_manual" id="sekolah_manual"
                                                    placeholder="Tulis nama sekolah lengkap"
                                                    value="{{ old('sekolah_manual') }}">
                                            </div>
                                        </div>
                                        <div class="form-text mt-2">
                                            <i class="ki-outline ki-information-2 fs-6 me-1"></i>
                                            Gunakan opsi ini jika sekolah Anda tidak muncul dalam daftar pencarian
                                        </div>
                                    </div>

                                    @error('sekolah')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                    @error('sekolah_manual')
                                        <div
                                            class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                </div>
                                <div
                                    class="col-md-12 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                    <!--begin::Label-->
                                    <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                        <span>NPSN</span>
                                        <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top"
                                            title="Nomor Pokok Sekolah Nasional">
                                            <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                                        </span>
                                    </label>
                                    <!--end::Label-->
                                    <input type="text" class="form-control form-control-solid" name="npsn"
                                        id="npsn" readonly value="{{ old('npsn') ?? $user->npsn }}">
                                    <div class="form-text">
                                        <i class="ki-outline ki-information-2 fs-6 me-1"></i>
                                        NPSN akan terisi otomatis jika memilih dari daftar sekolah, atau isi manual jika
                                        menulis sendiri
                                    </div>
                                    <div
                                        class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">Simpan</button>
                            </form>
                        </div>
                        <div class="tab-pane fade" id="santri5" role="tabpanel">
                            <form id="form-santri-5" class="form fv-plugins-bootstrap5 fv-plugins-framework row"
                                action="{{ route('santri.biodata.santri5') }}" method="POST">
                                @csrf
                                <div class="col-12 mb-5">
                                    <h4 class="text-primary mb-3">Informasi Saudara Kandung (Maksimal 5)</h4>
                                    <p class="text-muted">Isi informasi saudara kandung yang merupakan peserta didik atau
                                        alumni</p>
                                </div>

                                @for ($i = 1; $i <= 5; $i++)
                                    <div class="col-12 mb-5">
                                        <div class="card">
                                            <div class="card-header">
                                                <h5 class="card-title">Saudara {{ $i }}</h5>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <div
                                                        class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                                        <label
                                                            class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                                            <span>Nama Lengkap</span>
                                                        </label>
                                                        <input type="text" class="form-control form-control-solid"
                                                            name="saudara_{{ $i }}_nama"
                                                            value="{{ old('saudara_' . $i . '_nama') ?? $user->{'saudara_' . $i . '_nama'} }}">
                                                    </div>
                                                    <div
                                                        class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                                        <label
                                                            class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                                            <span>Jenjang Pendidikan</span>
                                                        </label>
                                                        <select class="form-select form-select-solid"
                                                            name="saudara_{{ $i }}_jenjang">
                                                            <option value="">Pilih Jenjang</option>
                                                            @foreach ($jenjang as $item)
                                                                <optgroup label="{{ $item->kategori }}">
                                                                    @foreach ($item->jenjang as $j)
                                                                        <option value="{{ $j->id }}"
                                                                            {{ (old('saudara_' . $i . '_jenjang') ?? $user->{'saudara_' . $i . '_jenjang'}) == $j->id ? 'selected' : '' }}>
                                                                            {{ $j->jenjang }}
                                                                        </option>
                                                                    @endforeach
                                                                </optgroup>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div
                                                        class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                                        <label
                                                            class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                                            <span>Nama Sekolah/Universitas</span>
                                                        </label>
                                                        <input type="text" class="form-control form-control-solid"
                                                            name="saudara_{{ $i }}_sekolah"
                                                            value="{{ old('saudara_' . $i . '_sekolah') ?? $user->{'saudara_' . $i . '_sekolah'} }}">
                                                    </div>
                                                    <div
                                                        class="col-md-6 d-flex flex-column mb-7 fv-row fv-plugins-icon-container fv-plugins-bootstrap5-row-valid">
                                                        <label
                                                            class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                                                            <span>Status</span>
                                                        </label>
                                                        <select class="form-select form-select-solid"
                                                            name="saudara_{{ $i }}_status">
                                                            <option value="">Pilih Status</option>
                                                            <option value="peserta_didik"
                                                                {{ (old('saudara_' . $i . '_status') ?? $user->{'saudara_' . $i . '_status'}) == 'peserta_didik' ? 'selected' : '' }}>
                                                                Peserta Didik</option>
                                                            <option value="alumni"
                                                                {{ (old('saudara_' . $i . '_status') ?? $user->{'saudara_' . $i . '_status'}) == 'alumni' ? 'selected' : '' }}>
                                                                Alumni</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endfor

                                <button type="submit" class="btn btn-primary">Simpan</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="tab-pane fade" id="tab_wali" role="tabpanel">
            <!-- Required Fields Information for Wali Biodata -->
            @if(!empty($missingWaliFields))
                <div class="card bg-light-warning mb-5">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="symbol symbol-50px me-4">
                                <div class="symbol-label bg-warning">
                                    <i class="ki-outline ki-information-2 fs-2x text-white"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="text-warning mb-1">Field Wajib yang Belum Diisi - Biodata Orang Tua/Wali</h5>
                                <div class="text-muted fs-6">Silakan lengkapi field berikut untuk melanjutkan:
                                </div>
                            </div>
                        </div>
                        <div class="row mt-4">
                            @php
                                $groupedFields = collect($missingWaliFields)->groupBy('step_name');
                            @endphp
                            @foreach($groupedFields as $stepName => $fields)
                                <div class="col-md-6 mb-4">
                                    <h6 class="fw-bold text-gray-800 mb-3">
                                        <i class="ki-outline ki-file-down text-warning fs-6 me-2"></i>
                                        {{ $stepName }}
                                        @if(isset($fields[0]['wali_type']))
                                            <span class="badge badge-info ms-2">{{ ucfirst($fields[0]['wali_type']) }}</span>
                                        @endif
                                    </h6>
                                    <ul class="list-unstyled">
                                        @foreach($fields as $field)
                                            <li class="mb-2">
                                                <i class="ki-outline ki-cross-circle text-danger fs-6 me-2"></i>
                                                <strong>{{ $field['field_label'] }}</strong>
                                                <a href="#{{ $field['step_slug'] }}" class="text-primary ms-2" onclick="document.querySelector('[href=\'#{{ $field['step_slug'] }}\']').click(); return false;">
                                                    <i class="ki-outline ki-arrow-right fs-7"></i> Isi Sekarang
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                        <div class="alert alert-warning mt-3">
                            <i class="ki-outline ki-information-2 fs-6 me-2"></i>
                            <small><strong>Catatan:</strong> Field di atas wajib diisi untuk dapat melanjutkan ke tahap berikutnya.</small>
                        </div>
                    </div>
                </div>
            @else
                <div class="card bg-light-success mb-5">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="symbol symbol-50px me-4">
                                <div class="symbol-label bg-success">
                                    <i class="ki-outline ki-check-circle fs-2x text-white"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="text-success mb-1">Semua Field Wajib Sudah Diisi</h5>
                                <div class="text-muted fs-6">Biodata Orang Tua/Wali sudah lengkap. Anda dapat melanjutkan ke tahap berikutnya.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="row">
                <div class="col-md-auto">
                    <ul class="nav nav-tabs nav-pills border-0 flex-row flex-md-column me-5 mb-3 mb-md-0 fs-6">
                        @foreach($waliSteps as $index => $step)
                            <li class="nav-item me-0">
                                <a class="nav-link {{ $index === 0 ? 'active rounded-bottom-0' : ($index === count($waliSteps) - 1 ? 'rounded-top-0' : 'rounded-top-0 rounded-bottom-0') }}" 
                                   data-bs-toggle="tab" href="#{{ $step->step_slug }}">
                                    <span class="d-flex flex-column align-items-start">
                                        <span class="fs-7 fw-bold">{{ $step->step_name }}</span>
                                        <span class="fs-7">Langkah {{ $index + 1 }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="col-md">
                    <div class="tab-content">
                        @foreach($waliSteps as $index => $step)
                            @php
                                // Map step slug ke wali type
                                $waliTypeMap = [
                                    'wali1' => 'ayah',
                                    'wali2' => 'ibu',
                                    'wali3' => 'wali'
                                ];
                                $waliType = $waliTypeMap[$step->step_slug] ?? 'wali';
                                $currentWali = $wali[$waliType][0] ?? null;
                                
                                $fields = $configService->getFieldsForStep($jenjangId, $step->step_slug);
                                $visibleFields = $fields->where('is_visible', true)->sortBy('field_order');
                            @endphp
                            <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="{{ $step->step_slug }}" role="tabpanel">
                                @php
                                    $hasFileField = $visibleFields->contains(function($field) {
                                        return $field->field_type === 'file';
                                    });
                                @endphp
                                <form id="form-{{ $step->step_slug }}" class="form fv-plugins-bootstrap5 fv-plugins-framework row"
                                    action="{{ route('santri.biodata.store', $step->step_slug) }}" method="post"
                                    @if($hasFileField) enctype="multipart/form-data" @endif>
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $user->id }}">
                                    @if($currentWali)
                                        <input type="hidden" name="wali_id" value="{{ $currentWali->id }}">
                                    @endif
                                    
                                    {{-- Render fields dinamis menggunakan component --}}
                                    @foreach($visibleFields as $field)
                                        <x-biodata-field :field="$field" :user="$user" :wali="$currentWali" :waliType="$waliType" />
                                    @endforeach
                                    
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script type="text/javascript">
        // Get the URL with the fragment identifier
        // Function to get the hash value from the URL
        function getHash() {
            return window.location.hash;
        }

        // Function to set the active tab based on the hash value
        function setActiveTab() {
            var hash = getHash();
            if (hash) {
                let tab_inner = hash.slice(1, -1);
                tab_inner = "#tab_" + tab_inner
                tab_inner = document.querySelector('[href="' + tab_inner + '"]');
                var tab = document.querySelector('[href="' + hash + '"]');
                if (tab && tab_inner) {
                    var tabInstance1 = new bootstrap.Tab(tab_inner);
                    tabInstance1.show();
                    var tabInstance2 = new bootstrap.Tab(tab);
                    tabInstance2.show();
                }
            }
        }

        // Function to handle validation errors
        function handleValidationErrors() {
            // First, check if URL has hash (from redirect)
            const hash = window.location.hash;
            if (hash && hash.startsWith('#')) {
                const stepSlug = hash.substring(1);
                const tabPane = document.getElementById(stepSlug);
                
                if (tabPane) {
                    // Check if it's a santri or wali step
                    const isSantriStep = tabPane.closest('#tab_santri');
                    const isWaliStep = tabPane.closest('#tab_wali');
                    
                    if (isSantriStep) {
                        // Open santri tab
                        const santriTab = document.querySelector('#tab_santri_link');
                        if (santriTab) {
                            const tabInstance = new bootstrap.Tab(santriTab);
                            tabInstance.show();
                        }
                    } else if (isWaliStep) {
                        // Open wali tab
                        const waliTab = document.querySelector('#tab_wali_link');
                        if (waliTab) {
                            const tabInstance = new bootstrap.Tab(waliTab);
                            tabInstance.show();
                        }
                    }
                    
                    // Open the specific step tab
                    const tabLink = document.querySelector(`[href="${hash}"]`);
                    if (tabLink) {
                        setTimeout(function() {
                            const tabInstance = new bootstrap.Tab(tabLink);
                            tabInstance.show();
                        }, 100);
                    }
                }
            }
            
            // Check if there are validation errors
            const errorFields = document.querySelectorAll('.is-invalid');
            
            if (errorFields.length > 0) {
                // Get the first error field
                const firstErrorField = errorFields[0];
                
                // Find the step/tab that contains this error field
                const tabPane = firstErrorField.closest('.tab-pane');
                if (tabPane) {
                    const stepSlug = tabPane.id;
                    
                    // Open the tab/step that contains the error
                    const tabLink = document.querySelector(`[href="#${stepSlug}"]`);
                    if (tabLink) {
                        // Check if it's a santri or wali step
                        const isSantriStep = tabPane.closest('#tab_santri');
                        const isWaliStep = tabPane.closest('#tab_wali');
                        
                        if (isSantriStep) {
                            // Open santri tab
                            const santriTab = document.querySelector('#tab_santri_link');
                            if (santriTab) {
                                const tabInstance = new bootstrap.Tab(santriTab);
                                tabInstance.show();
                            }
                        } else if (isWaliStep) {
                            // Open wali tab
                            const waliTab = document.querySelector('#tab_wali_link');
                            if (waliTab) {
                                const tabInstance = new bootstrap.Tab(waliTab);
                                tabInstance.show();
                            }
                        }
                        
                        // Open the specific step tab
                        setTimeout(function() {
                            const tabInstance = new bootstrap.Tab(tabLink);
                            tabInstance.show();
                            
                            // Scroll to the error field after tab is shown
                            setTimeout(function() {
                                firstErrorField.scrollIntoView({ 
                                    behavior: 'smooth', 
                                    block: 'center' 
                                });
                                
                                // Focus on the error field
                                if (firstErrorField.tagName === 'INPUT' || 
                                    firstErrorField.tagName === 'SELECT' || 
                                    firstErrorField.tagName === 'TEXTAREA') {
                                    firstErrorField.focus();
                                }
                                
                                // Add highlight animation (simple CSS animation)
                                firstErrorField.style.transition = 'all 0.3s ease';
                                firstErrorField.style.boxShadow = '0 0 0 3px rgba(220, 53, 69, 0.25)';
                                setTimeout(function() {
                                    firstErrorField.style.boxShadow = '';
                                }, 2000);
                            }, 300);
                        }, 100);
                    }
                }
            }
        }

        // Set the active tab on page load
        document.addEventListener('DOMContentLoaded', function() {
            setActiveTab();
            
            // Handle validation errors
            handleValidationErrors();

            // Set the active tab when the hash changes
            window.addEventListener('hashchange', setActiveTab);
        });
        $(document).ready(function() {
            const apiUrl = 'https://api-sekolah-indonesia.vercel.app/sekolah/s'

            // Initialize Select2 for school search
            $('#sekolah').select2({
                minimumInputLength: 4,
                allowClear: true,
                cache: true,
                ajax: {
                    url: apiUrl,
                    type: "get",
                    dataType: "json",
                    delay: 250,
                    data: function(params) {
                        return {
                            sekolah: params.term, // search term,
                            page: params.page || 1,
                            perPage: 10
                        };
                    },
                    processResults: function(response, params) {
                        let results = []
                        $.each(response.dataSekolah, function(index, item) {
                            results.push({
                                'id': item.sekolah,
                                'text': item.sekolah,
                                'npsn': item.npsn,
                            })
                        });

                        params.page = params.page || 1;
                        return {
                            results: results,
                            pagination: {
                                more: (params.page * 10) < response.total_data
                            }
                        };
                    }
                }
            })

            // Handle school selection from API
            $('#sekolah').on('select2:select', function(e) {
                var data = e.params.data;
                $('#npsn').val(data.npsn)
            });

            // Handle toggle between API search and manual input
            $('input[name="school_input_method"]').change(function() {
                const method = $(this).val();

                if (method === 'api') {
                    // Show API search, hide manual input
                    $('#api_search_section').removeClass('d-none');
                    $('#manual_input_section').addClass('d-none');

                    // Clear manual input fields
                    $('#sekolah_manual').val('');
                    $('#npsn_manual').val('');

                    // Make NPSN readonly for API mode
                    $('#npsn').prop('readonly', true);
                } else {
                    // Show manual input, hide API search
                    $('#api_search_section').addClass('d-none');
                    $('#manual_input_section').removeClass('d-none');

                    // Clear API search
                    $('#sekolah').val(null).trigger('change');
                    $('#npsn').val('');

                    // Make NPSN editable for manual mode
                    $('#npsn').prop('readonly', false);
                }
            });

            // Handle manual school input change
            $('#sekolah_manual').on('input', function() {
                // Clear NPSN when manual school is entered
                $('#npsn').val('');
            });

            // Form submission handler
            $('#form-santri-1').on('submit', function(e) {
                const method = $('input[name="school_input_method"]:checked').val();

                if (method === 'manual') {
                    // Use manual input values
                    const sekolahManual = $('#sekolah_manual').val();
                    const npsnValue = $('#npsn').val();

                    if (!sekolahManual.trim()) {
                        e.preventDefault();
                        alert('Nama sekolah harus diisi! Silakan tulis nama sekolah lengkap Anda.');
                        $('#sekolah_manual').focus();
                        return false;
                    }

                    // Set the values to the main form fields
                    $('#sekolah').val(sekolahManual);
                    // NPSN is already in the main field, no need to copy
                }
            });
        })

        // Delete file handler
        $(document).on('click', '.btn-delete-file', function(e) {
            e.preventDefault();
            const button = $(this);
            const fieldName = button.data('field-name');
            const filePath = button.data('file-path');
            const fileName = filePath.split('/').pop();

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: 'File "' + fileName + '" akan dihapus secara permanen.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    button.prop('disabled', true);
                    button.html('<i class="ki-outline ki-loading fs-2"></i>');

                    $.ajax({
                        url: '{{ route("santri.biodata.file.delete") }}',
                        method: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}',
                            field_name: fieldName,
                            file_path: filePath
                        },
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: response.message,
                                    timer: 1500,
                                    showConfirmButton: false
                                }).then(() => {
                                    // Reload page to refresh file list
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: response.message || 'Gagal menghapus file'
                                });
                                button.prop('disabled', false);
                                button.html('<i class="ki-outline ki-trash"></i>');
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan saat menghapus file'
                            });
                            button.prop('disabled', false);
                            button.html('<i class="ki-outline ki-trash"></i>');
                        }
                    });
                }
            });
        });
    </script>
@endpush
