@extends('layouts.main')

@push('styles')
    <style>
        .step-indicator {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            font-weight: 700;
            font-size: 18px;
            margin: 0 auto 12px;
            transition: all 0.3s ease;
            border: 3px solid;
        }

        .step-indicator.active {
            background: linear-gradient(135deg, #009ef7 0%, #0095e8 100%);
            color: white;
            border-color: #009ef7;
            box-shadow: 0 4px 15px rgba(0, 158, 247, 0.3);
            transform: scale(1.1);
        }

        .step-indicator.completed {
            background: linear-gradient(135deg, #50cd89 0%, #47be7d 100%);
            color: white;
            border-color: #50cd89;
            box-shadow: 0 4px 15px rgba(80, 205, 137, 0.3);
        }

        .step-indicator.completed i {
            color: white !important;
        }

        .step-indicator.pending {
            background-color: #f1f1f2;
            color: #a1a5b7;
            border-color: #e4e6ef;
        }

        .step-item {
            text-align: center;
            margin-bottom: 20px;
            position: relative;
        }

        .step-item:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 25px;
            left: 75%;
            width: 50%;
            height: 2px;
            background: #e4e6ef;
            z-index: 0;
        }

        .step-item.completed:not(:last-child)::after {
            background: linear-gradient(90deg, #50cd89 0%, #e4e6ef 100%);
        }

        .step-name {
            font-size: 13px;
            font-weight: 600;
            margin-top: 8px;
            transition: all 0.3s ease;
            line-height: 1.4;
        }

        .step-name.active {
            color: #009ef7;
            font-weight: 700;
        }

        .step-name.completed {
            color: #50cd89;
        }

        .step-name.pending {
            color: #a1a5b7;
        }

        .progress-container {
            background: linear-gradient(135deg, #f5f8fa 0%, #ffffff 100%);
            padding: 25px 30px;
            border-radius: 12px;
            margin-bottom: 40px;
            border: 1px solid #e4e6ef;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .progress {
            height: 10px;
            border-radius: 10px;
            background-color: #f1f1f2;
            overflow: hidden;
        }

        .progress-bar {
            background: linear-gradient(90deg, #009ef7 0%, #0095e8 100%);
            transition: width 0.6s ease;
        }

        .field-tooltip {
            cursor: help;
            margin-left: 6px;
            color: #a1a5b7;
        }

        .field-tooltip:hover {
            color: #009ef7;
        }

        .form-label {
            font-weight: 600;
            color: #181c32;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-control,
        .form-select {
            border-radius: 8px;
            border: 1px solid #e4e6ef;
            padding: 12px 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #009ef7;
            box-shadow: 0 0 0 0.25rem rgba(0, 158, 247, 0.1);
        }

        .form-control.is-invalid-required,
        .form-select.is-invalid-required {
            border-color: #f1416c;
            box-shadow: 0 0 0 0.25rem rgba(241, 65, 108, 0.1);
        }

        .invalid-feedback-required {
            color: #f1416c;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }

        .card {
            border-radius: 12px;
            border: 1px solid #e4e6ef;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
        }

        .card-header {
            background: linear-gradient(135deg, #f5f8fa 0%, #ffffff 100%);
            border-bottom: 1px solid #e4e6ef;
            padding: 20px 30px;
            border-radius: 12px 12px 0 0;
        }

        .card-title {
            font-weight: 700;
            font-size: 20px;
            color: #181c32;
        }

        .card-body {
            padding: 30px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #009ef7 0%, #0095e8 100%);
            border: none;
            border-radius: 8px;
            padding: 14px 32px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0, 158, 247, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 158, 247, 0.4);
        }

        .btn-primary:disabled {
            opacity: 0.7;
            transform: none;
        }

        .btn-light-primary {
            background: #f1faff;
            border: 1px solid #009ef7;
            color: #009ef7;
            border-radius: 8px;
            padding: 14px 32px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-light-primary:hover {
            background: #009ef7;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 158, 247, 0.3);
        }

        .btn-light-primary:disabled {
            opacity: 0.7;
            transform: none;
        }

        .file-upload-preview {
            margin-top: 12px;
            padding: 12px;
            background: #f5f8fa;
            border-radius: 8px;
            border: 1px dashed #e4e6ef;
        }

        .image-preview-container {
            border: 1px solid #e4e6ef;
            border-radius: 12px;
            padding: 20px;
            background: #fafafa;
            text-align: center;
            margin-bottom: 20px;
        }

        .image-preview-container img {
            max-height: 500px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        @media (max-width: 768px) {
            .step-item:not(:last-child)::after {
                display: none;
            }

            .step-indicator {
                width: 45px;
                height: 45px;
                font-size: 16px;
            }
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid">
        <!--begin::Progress Card-->
        <div class="card shadow-sm mb-8">
            <div class="card-body">
                <div class="progress-container">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="d-flex align-items-center mb-3">
                                <i class="ki-outline ki-user-tick fs-2x text-primary me-3"></i>
                                <div>
                                    <h3 class="fw-bold text-gray-900 mb-1">Lengkapi Profile Peserta</h3>
                                    <p class="text-muted mb-0">Lengkapi semua informasi yang diperlukan untuk melengkapi
                                        profil Anda</p>
                                </div>
                            </div>
                            <div class="progress mb-3" style="height: 12px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                                    style="width: {{ $stepProgress }}%" aria-valuenow="{{ $stepProgress }}"
                                    aria-valuemin="0" aria-valuemax="100">
                                </div>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="badge badge-light-primary me-3">
                                    <i class="ki-outline ki-arrow-right fs-7 me-1"></i>
                                    Step {{ $currentStepIndex }} dari {{ $totalSteps }}
                                </span>
                                <span class="text-muted fs-7">
                                    <i class="ki-outline ki-chart fs-7 me-1"></i>
                                    {{ $stepProgress }}% selesai
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex flex-column align-items-end">
                                <span
                                    class="badge fs-6 mb-2 {{ $isStepCompleted ? 'badge-light-success' : 'badge-light-warning' }}">
                                    <i
                                        class="ki-solid {{ $isStepCompleted ? 'ki-check-circle' : 'ki-information-2' }} fs-7 me-1"></i>
                                    {{ $isStepCompleted ? 'Step Selesai' : 'Dalam Proses' }}
                                </span>
                                @if ($isStepCompleted)
                                    <span class="text-success fs-7">
                                        <i class="ki-outline ki-check fs-7 me-1"></i>
                                        Semua field wajib telah diisi
                                    </span>
                                @else
                                    <span class="text-warning fs-7">
                                        <i class="ki-outline ki-information fs-7 me-1"></i>
                                        Lengkapi field yang wajib
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!--end::Progress Card-->

        <!--begin::Step Navigation-->
        <div class="card shadow-sm mb-8">
            <div class="card-body">
                <div class="row g-4">
                    @foreach ($steps as $index => $step)
                        @php
                            $isActive = $step->step_slug === $currentStep->step_slug;
                            $isCompleted = $index < $currentStepIndex - 1;
                            $isPending = !$isActive && !$isCompleted;
                        @endphp
                        <div class="col-md-4 col-lg-3">
                            <div class="step-item {{ $isCompleted ? 'completed' : '' }}">
                                <a href="{{ route('profile.complete', ['stepSlug' => $step->step_slug]) }}"
                                    class="text-decoration-none d-block">
                                    <div
                                        class="step-indicator {{ $isActive ? 'active' : ($isCompleted ? 'completed' : 'pending') }}">
                                        @if ($isCompleted)
                                            <i class="ki-solid ki-check fs-2 text-white"></i>
                                        @else
                                            {{ $index + 1 }}
                                        @endif
                                    </div>
                                    <div
                                        class="step-name {{ $isActive ? 'active' : ($isCompleted ? 'completed' : 'pending') }}">
                                        {{ $step->step_name }}
                                    </div>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <!--end::Step Navigation-->

        <!--begin::Form Card-->
        <div class="card shadow-sm">
            <div class="card-header border-0 pt-6">
                <div class="card-title">
                    <div class="d-flex align-items-center">
                        <i class="ki-outline ki-file-added fs-2x text-primary me-3"></i>
                        <div>
                            <h3 class="fw-bold text-gray-900 mb-1">{{ $currentStep->step_name }}</h3>
                            @if ($currentStep->step_description)
                                <p class="text-muted fs-7 mb-0">{{ $currentStep->step_description }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form id="profileForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('POST')

                    <div class="row g-5">
                        @foreach ($fields->where('is_visible', true) as $field)
                            <div
                                class="col-md-{{ in_array($field->field_type, ['textarea', 'image', 'divider']) ? '12' : '6' }} mb-7">
                                @if ($field->field_type !== 'divider' && $field->field_type !== 'image')
                                    <label class="form-label fw-semibold fs-6 text-gray-700 mb-3">
                                        {{ $field->field_label }}
                                        @if ($field->is_required)
                                            <span class="text-danger">*</span>
                                        @endif
                                        @if ($field->tooltip)
                                            <i class="ki-outline ki-information-5 fs-7 text-muted field-tooltip ms-1"
                                                title="{{ $field->tooltip }}" data-bs-toggle="tooltip"></i>
                                        @endif
                                    </label>
                                @endif

                                @if ($field->field_type === 'text' || $field->field_type === 'number' || $field->field_type === 'email')
                                    <input type="{{ $field->field_type }}" name="{{ $field->field_name }}"
                                        value="{{ old($field->field_name, $user->getProfileField($field->field_name)) }}"
                                        class="form-control form-control-solid @error($field->field_name) is-invalid @enderror"
                                        @if ($field->placeholder) placeholder="{{ $field->placeholder }}" @endif
                                        @if ($field->is_required) required @endif>
                                @elseif($field->field_type === 'textarea')
                                    <textarea name="{{ $field->field_name }}"
                                        class="form-control form-control-solid @error($field->field_name) is-invalid @enderror" rows="4"
                                        @if ($field->placeholder) placeholder="{{ $field->placeholder }}" @endif
                                        @if ($field->is_required) required @endif>{{ old($field->field_name, $user->getProfileField($field->field_name)) }}</textarea>
                                @elseif($field->field_type === 'select')
                                    <select name="{{ $field->field_name }}"
                                        class="form-select form-select-solid @error($field->field_name) is-invalid @enderror"
                                        @if ($field->is_required) required @endif>
                                        <option value="">Pilih {{ $field->field_label }}</option>
                                        @if ($field->options)
                                            @foreach (json_decode($field->options, true) ?? [] as $option)
                                                <option value="{{ $option['value'] }}"
                                                    {{ old($field->field_name, $user->getProfileField($field->field_name)) == $option['value'] ? 'selected' : '' }}>
                                                    {{ $option['label'] }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                @elseif($field->field_type === 'date')
                                    <input type="date" name="{{ $field->field_name }}"
                                        value="{{ old($field->field_name, $user->getProfileField($field->field_name)) }}"
                                        class="form-control form-control-solid @error($field->field_name) is-invalid @enderror"
                                        @if ($field->is_required) required @endif>
                                @elseif($field->field_type === 'file')
                                    @php
                                        $validationRules = is_array($field->validation_rules)
                                            ? $field->validation_rules
                                            : json_decode($field->validation_rules ?? '{}', true);
                                        $isMultiple =
                                            isset($validationRules['multiple']) &&
                                            ($validationRules['multiple'] === true ||
                                                $validationRules['multiple'] === 'true' ||
                                                $validationRules['multiple'] === 1 ||
                                                $validationRules['multiple'] === '1');
                                        $fieldNameInput = $isMultiple ? $field->field_name . '[]' : $field->field_name;

                                        // Get existing files
                                        $existingValue = $user->getProfileField($field->field_name);
                                        $files = [];
                                        if ($existingValue) {
                                            $decoded = json_decode($existingValue, true);
                                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                                $files = $decoded;
                                            } else {
                                                $files = [$existingValue];
                                            }
                                        }

                                        // Build accept attribute
                                        $accept = '';
                                        if (isset($validationRules['mimes'])) {
                                            $mimes = explode(',', $validationRules['mimes']);
                                            $mimes = array_map('trim', $mimes);
                                            // Build accept with proper MIME types
                                            $mimeMap = [
                                                'jpg' => 'image/jpeg',
                                                'jpeg' => 'image/jpeg',
                                                'png' => 'image/png',
                                                'gif' => 'image/gif',
                                                'pdf' => 'application/pdf',
                                                'doc' => 'application/msword',
                                                'docx' =>
                                                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                                'xls' => 'application/vnd.ms-excel',
                                                'xlsx' =>
                                                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                            ];
                                            $acceptTypes = [];
                                            foreach ($mimes as $mime) {
                                                if (isset($mimeMap[$mime])) {
                                                    $acceptTypes[] = $mimeMap[$mime];
                                                }
                                                // Also add extension format for better browser support
                                                $acceptTypes[] = '.' . $mime;
                                            }
                                            $accept = implode(',', array_unique($acceptTypes));
                                        } elseif (isset($validationRules['mime_types'])) {
                                            $mimes = explode(',', $validationRules['mime_types']);
                                            $mimes = array_map('trim', $mimes);
                                            $mimeMap = [
                                                'jpg' => 'image/jpeg',
                                                'jpeg' => 'image/jpeg',
                                                'png' => 'image/png',
                                                'gif' => 'image/gif',
                                                'pdf' => 'application/pdf',
                                                'doc' => 'application/msword',
                                                'docx' =>
                                                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                            ];
                                            $acceptTypes = [];
                                            foreach ($mimes as $mime) {
                                                if (isset($mimeMap[$mime])) {
                                                    $acceptTypes[] = $mimeMap[$mime];
                                                }
                                                $acceptTypes[] = '.' . $mime;
                                            }
                                            $accept = implode(',', array_unique($acceptTypes));
                                        } else {
                                            // Default: allow common image and document types
                                            $accept = 'image/*,.pdf,.doc,.docx';
                                        }
                                    @endphp
                                    <input type="file" name="{{ $fieldNameInput }}"
                                        class="form-control form-control-solid @error($field->field_name) is-invalid @enderror"
                                        @if ($isMultiple) multiple="multiple" @endif
                                        accept="{{ $accept }}" @if ($field->is_required) required @endif>

                                    @if (!empty($files))
                                        <div class="file-upload-preview mt-3">
                                            <small class="text-muted d-block mb-2">
                                                <i class="ki-outline ki-file fs-7 me-1"></i>
                                                File
                                                {{ $isMultiple || count($files) > 1 ? 'yang sudah diupload' : 'sudah diupload' }}:
                                            </small>
                                            <div class="d-flex flex-wrap gap-2">
                                                @foreach ($files as $index => $filePath)
                                                    @if ($filePath)
                                                        @php
                                                            $cleanPath = preg_replace('/^storage\//', '', $filePath);
                                                            $fileUrl = asset('storage/' . $cleanPath);
                                                            $fileName = basename($filePath);
                                                        @endphp
                                                        <div
                                                            class="d-flex align-items-center gap-2 border rounded p-2 bg-light">
                                                            <a href="{{ $fileUrl }}" target="_blank"
                                                                class="btn btn-sm btn-light-primary d-flex align-items-center">
                                                                <i class="ki-outline ki-file fs-6 me-1"></i>
                                                                <span class="text-truncate"
                                                                    style="max-width: 150px;">{{ $fileName }}</span>
                                                            </a>
                                                            <button type="button"
                                                                class="btn btn-sm btn-icon btn-light-danger btn-delete-file"
                                                                data-field-name="{{ $field->field_name }}"
                                                                data-file-path="{{ $filePath }}"
                                                                data-file-index="{{ $index }}" title="Hapus file">
                                                                <i class="ki-outline ki-trash fs-6"></i>
                                                            </button>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if ($field->tooltip)
                                        <div class="form-text mt-2">
                                            <i class="ki-outline ki-information-5 fs-7 me-1"></i>
                                            {{ $field->tooltip }}
                                        </div>
                                    @endif

                                    @if (isset($validationRules['max_size']))
                                        @php
                                            $maxSizeMB = $validationRules['max_size'] / 1024;
                                            $maxSizeFormatted =
                                                $maxSizeMB < 1
                                                    ? number_format($maxSizeMB, 1)
                                                    : number_format($maxSizeMB, 0);
                                        @endphp
                                        <small class="text-muted d-block mt-1">
                                            <i class="ki-outline ki-information-5 fs-7 me-1"></i>
                                            Maksimal ukuran: {{ $maxSizeFormatted }} MB
                                        </small>
                                    @endif
                                @elseif($field->field_type === 'divider')
                                    <div class="separator separator-dashed my-8"></div>
                                    @if ($field->field_label)
                                        <h5 class="text-center text-gray-600 fw-semibold mb-0">{{ $field->field_label }}
                                        </h5>
                                    @endif
                                @elseif($field->field_type === 'image')
                                    @php
                                        // Field type 'image' adalah untuk menampilkan gambar panduan dari admin
                                        // Gambar disimpan di kolom 'placeholder' di tabel profile_field_configs
                                        $imagePath = $field->placeholder;
                                        $imageAlt = $field->field_label ?: 'Panduan';
                                        $imageUrl = '';
                                        if ($imagePath) {
                                            // Check if absolute URL
                                            if (
                                                str_starts_with($imagePath, 'http://') ||
                                                str_starts_with($imagePath, 'https://') ||
                                                str_starts_with($imagePath, '//')
                                            ) {
                                                $imageUrl = $imagePath;
                                            }
                                            // Check if rooted path
                                            elseif (str_starts_with($imagePath, '/')) {
                                                $imageUrl = $imagePath;
                                            }
                                            // Relative path - handle storage path
                                            else {
                                                $cleanPath = preg_replace('/^storage\//', '', $imagePath);
                                                $imageUrl = asset('storage/' . $cleanPath);
                                            }
                                        }
                                    @endphp
                                    @if ($imageUrl)
                                        <div class="image-preview-container">
                                            <img src="{{ $imageUrl }}" alt="{{ $imageAlt }}" class="img-fluid">
                                            @if ($field->tooltip)
                                                <div class="text-muted small mt-3">
                                                    <i class="ki-outline ki-information-5 fs-7 me-1"></i>
                                                    {{ $field->tooltip }}
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <div class="alert alert-warning d-flex align-items-center p-5 mb-0">
                                            <i class="ki-outline ki-information-5 fs-2x text-warning me-4"></i>
                                            <div class="d-flex flex-column">
                                                <h4 class="mb-1 text-warning">Gambar Panduan Belum Tersedia</h4>
                                                <span>Gambar panduan untuk step ini belum diset oleh administrator.</span>
                                            </div>
                                        </div>
                                    @endif
                                @endif

                                @error($field->field_name)
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <!--begin::Form Actions-->
                    <div class="d-flex justify-content-end gap-3 mt-10">
                        <button type="button" id="saveBtn" class="btn btn-light-primary">
                            <i class="ki-outline ki-check fs-2 me-2"></i>
                            Simpan
                        </button>
                        <button type="button" id="nextBtn" class="btn btn-primary"
                            @if (!$isStepCompleted) disabled 
                            data-bs-toggle="tooltip" 
                            data-bs-placement="top" 
                            title="Lengkapi semua field wajib terlebih dahulu" @endif>
                            <i class="ki-outline ki-arrow-right fs-2 me-2"></i>
                            Lanjut
                        </button>
                    </div>
                    <!--end::Form Actions-->
                </form>
            </div>
        </div>
        <!--end::Form Card-->
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Remove error highlight when user starts typing/selecting
            $(document).on('input change', 'input, select, textarea', function() {
                $(this).removeClass('is-invalid-required');
                $(this).siblings('.invalid-feedback-required').remove();
                $(this).closest('.mb-7').find('.invalid-feedback-required').remove();
            });

            // Validate file on change
            $(document).on('change', 'input[type="file"]', function() {
                const $input = $(this);
                const fieldName = $input.attr('name').replace('[]', '');
                const isMultiple = $input.attr('multiple') !== undefined;
                const files = this.files;

                // Remove previous error highlights
                $input.removeClass('is-invalid-required');
                $input.siblings('.invalid-feedback-required').remove();
                $input.closest('.mb-7').find('.invalid-feedback-required').remove();

                // Get validation rules from data attribute or accept attribute
                const accept = $input.attr('accept');
                if (accept && files.length > 0) {
                    const allowedExtensions = accept.split(',').map(function(ext) {
                        return ext.trim().replace(/^\./, '').toLowerCase();
                    });

                    let hasError = false;
                    let errorMessage = '';

                    for (let i = 0; i < files.length; i++) {
                        const file = files[i];
                        const fileName = file.name.toLowerCase();
                        const fileExtension = fileName.substring(fileName.lastIndexOf('.') + 1);

                        // Check file extension
                        const isValidExtension = allowedExtensions.some(function(ext) {
                            return ext === fileExtension || ext === 'image/*' && ['jpg', 'jpeg',
                                'png', 'gif', 'webp'
                            ].includes(fileExtension);
                        });

                        if (!isValidExtension) {
                            hasError = true;
                            errorMessage = 'File ' + file.name +
                                ' tidak diizinkan. Format yang diizinkan: ' + allowedExtensions.filter(
                                    function(ext) {
                                        return ext !== 'image/*';
                                    }).join(', ');
                            break;
                        }
                    }

                    if (hasError) {
                        $input.addClass('is-invalid-required');
                        $input.after('<div class="invalid-feedback invalid-feedback-required d-block">' +
                            errorMessage + '</div>');
                        // Clear the file input
                        $input.val('');
                    }
                }
            });

            // Get required fields data from PHP
            const requiredFields = [
                @foreach ($fields->where('is_visible', true)->where('is_required', true) as $field)
                    @php
                        $validationRules = is_array($field->validation_rules) ? $field->validation_rules : json_decode($field->validation_rules ?? '{}', true);
                        $isMultiple = $field->field_type === 'file' && isset($validationRules['multiple']) && ($validationRules['multiple'] === true || $validationRules['multiple'] === 'true' || $validationRules['multiple'] === 1 || $validationRules['multiple'] === '1');
                    @endphp {
                        name: '{{ $field->field_name }}',
                        label: '{{ addslashes($field->field_label) }}',
                        type: '{{ $field->field_type }}',
                        isMultiple: {{ $isMultiple ? 'true' : 'false' }}
                    },
                @endforeach
            ];

            // Get next step slug
            @php
                $nextStepSlug = null;
                if ($currentStepIndex < $totalSteps) {
                    $nextStep = $steps[$currentStepIndex] ?? null;
                    $nextStepSlug = $nextStep ? $nextStep->step_slug : null;
                }
            @endphp
            const nextStepSlug = @json($nextStepSlug);

            // Function to validate required fields
            function validateRequiredFields() {
                const errors = [];
                const form = document.getElementById('profileForm');

                requiredFields.forEach(function(field) {
                    let isValid = false;
                    let fieldElement = null;

                    if (field.type === 'file') {
                        if (field.isMultiple === 'true') {
                            // Multiple file input
                            fieldElement = form.querySelector('input[name="' + field.name + '[]"]');

                            // Check for existing files - multiple methods
                            // Method 1: Look for delete buttons with data-field-name
                            const existingFileButtons = form.querySelectorAll(
                                'button.btn-delete-file[data-field-name="' + field.name + '"]');

                            // Method 2: Check if file-upload-preview container exists and has content
                            const filePreviewContainer = form.querySelector('.file-upload-preview');
                            const hasFilePreview = filePreviewContainer &&
                                filePreviewContainer.querySelector('button[data-field-name="' + field.name +
                                    '"]') !== null;

                            // Check for new files
                            const newFiles = fieldElement ? fieldElement.files : null;
                            const hasNewFiles = newFiles && newFiles.length > 0;

                            // Check if there are existing files or new files
                            const hasExistingFiles = (existingFileButtons && existingFileButtons.length >
                                0) || hasFilePreview;

                            isValid = hasExistingFiles || hasNewFiles;
                        } else {
                            // Single file input
                            fieldElement = form.querySelector('input[name="' + field.name + '"]');

                            // Check for existing file - multiple methods
                            // Method 1: Look for delete button with data-field-name
                            const existingFileButton = form.querySelector(
                                'button.btn-delete-file[data-field-name="' + field.name + '"]');

                            // Method 2: Check if file-upload-preview container exists and has content for this field
                            const filePreviewContainer = form.querySelector('.file-upload-preview');
                            const hasFilePreview = filePreviewContainer &&
                                filePreviewContainer.querySelector('button[data-field-name="' + field.name +
                                    '"]') !== null;

                            // Check for new file
                            const newFile = fieldElement ? fieldElement.files[0] : null;
                            const hasNewFile = newFile !== null;

                            // Check if there is existing file or new file
                            const hasExistingFile = existingFileButton !== null || hasFilePreview;

                            isValid = hasExistingFile || hasNewFile;
                        }
                    } else if (field.type === 'select') {
                        // Select field
                        fieldElement = form.querySelector('select[name="' + field.name + '"]');
                        if (fieldElement) {
                            const value = fieldElement.value ? fieldElement.value.trim() : '';
                            // Select is valid if value is not empty (not the default "Pilih..." option)
                            isValid = value !== '' && value !== null;
                        }
                    } else if (field.type === 'textarea') {
                        // Textarea field
                        fieldElement = form.querySelector('textarea[name="' + field.name + '"]');
                        if (fieldElement) {
                            const value = fieldElement.value ? fieldElement.value.trim() : '';
                            isValid = value !== '';
                        }
                    } else {
                        // Text, number, email, date fields
                        fieldElement = form.querySelector('[name="' + field.name + '"]');
                        if (fieldElement) {
                            const value = fieldElement.value ? fieldElement.value.trim() : '';
                            isValid = value !== '';
                        }
                    }

                    if (!isValid) {
                        errors.push(field.label);
                    }
                });

                return errors;
            }

            // Function to submit form
            function submitForm(skipRequiredValidation = false) {
                const $saveBtn = $('#saveBtn');
                const $nextBtn = $('#nextBtn');
                const $activeBtn = skipRequiredValidation ? $saveBtn : $nextBtn;
                const originalText = $activeBtn.html();

                // Disable both buttons
                $saveBtn.prop('disabled', true);
                $nextBtn.prop('disabled', true);

                // Set loading state on active button
                $activeBtn.html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...');

                // Create FormData
                const formData = new FormData(document.getElementById('profileForm'));
                if (skipRequiredValidation) {
                    formData.append('skip_required_validation', '1');
                }

                // Submit form via AJAX
                $.ajax({
                    url: '{{ route('profile.complete.store', ['stepSlug' => $currentStep->step_slug]) }}',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.status === 'success') {
                            // Show success message
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: response.message,
                                timer: 2000,
                                showConfirmButton: false,
                                customClass: {
                                    popup: 'rounded-lg'
                                }
                            });

                            // Just reload page (for save button)
                            setTimeout(function() {
                                window.location.reload();
                            }, 1500);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: response.message,
                                customClass: {
                                    popup: 'rounded-lg'
                                }
                            });
                            // Reset button state
                            $saveBtn.prop('disabled', false).html(
                                '<i class="ki-outline ki-check fs-2 me-2"></i>Simpan');
                            $nextBtn.prop('disabled', false).html(
                                '<i class="ki-outline ki-arrow-right fs-2 me-2"></i>Lanjut');
                        }
                    },
                    error: function(xhr) {
                        let message = 'Terjadi kesalahan saat menyimpan data.';

                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            const errors = Object.values(xhr.responseJSON.errors).flat();
                            message = errors.join('<br>');
                        }

                        Swal.fire({
                            icon: 'error',
                            title: 'Validasi Error!',
                            html: message,
                            customClass: {
                                popup: 'rounded-lg'
                            }
                        });

                        // Reset button state
                        $saveBtn.prop('disabled', false).html(
                            '<i class="ki-outline ki-check fs-2 me-2"></i>Simpan');
                        $nextBtn.prop('disabled', false).html(
                            '<i class="ki-outline ki-arrow-right fs-2 me-2"></i>Lanjut');
                    }
                });
            }

            // Save button handler (skip required validation)
            $('#saveBtn').click(function() {
                submitForm(true);
            });

            // Next button handler (only works if isStepCompleted is true)
            $('#nextBtn').click(function() {
                // Check if button is disabled (step not completed)
                if ($(this).prop('disabled')) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Step Belum Selesai!',
                        text: 'Silakan lengkapi semua field wajib terlebih dahulu sebelum melanjutkan ke step berikutnya.',
                        customClass: {
                            popup: 'rounded-lg'
                        }
                    });
                    return false;
                }

                // If step is completed, redirect to next step
                if (nextStepSlug) {
                    window.location.href = '{{ route('profile.complete') }}/' + nextStepSlug;
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Tidak Ada Step Selanjutnya',
                        text: 'Anda sudah berada di step terakhir.',
                        customClass: {
                            popup: 'rounded-lg'
                        }
                    });
                }
            });

            // Handle delete file button
            $(document).on('click', '.btn-delete-file', function(e) {
                e.preventDefault();
                const $btn = $(this);
                const fieldName = $btn.data('field-name');
                const filePath = $btn.data('file-path');
                const $fileContainer = $btn.closest('.file-upload-preview');

                Swal.fire({
                    title: 'Hapus File?',
                    text: 'Apakah Anda yakin ingin menghapus file ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#d33',
                    customClass: {
                        popup: 'rounded-lg'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Show loading
                        $btn.prop('disabled', true).html(
                            '<span class="spinner-border spinner-border-sm"></span>');

                        $.ajax({
                            url: '{{ route('profile.delete-file') }}',
                            type: 'POST',
                            data: {
                                _token: '{{ csrf_token() }}',
                                field_name: fieldName,
                                file_path: filePath
                            },
                            success: function(response) {
                                if (response.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Berhasil!',
                                        text: response.message,
                                        timer: 1500,
                                        showConfirmButton: false,
                                        customClass: {
                                            popup: 'rounded-lg'
                                        }
                                    });

                                    // Remove file from UI
                                    $btn.closest('.d-flex').remove();

                                    // If no files left, hide the preview container
                                    if ($fileContainer.find('.d-flex').length === 0) {
                                        $fileContainer.remove();
                                    }

                                    // Reload page after a short delay to refresh the form
                                    setTimeout(function() {
                                        window.location.reload();
                                    }, 1500);
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error!',
                                        text: response.message,
                                        customClass: {
                                            popup: 'rounded-lg'
                                        }
                                    });
                                    $btn.prop('disabled', false).html(
                                        '<i class="ki-outline ki-trash fs-6"></i>');
                                }
                            },
                            error: function(xhr) {
                                let message = 'Terjadi kesalahan saat menghapus file.';
                                if (xhr.responseJSON && xhr.responseJSON.message) {
                                    message = xhr.responseJSON.message;
                                }
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: message,
                                    customClass: {
                                        popup: 'rounded-lg'
                                    }
                                });
                                $btn.prop('disabled', false).html(
                                    '<i class="ki-outline ki-trash fs-6"></i>');
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
