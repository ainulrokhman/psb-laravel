@props(['field', 'user', 'oldValue' => null, 'wali' => null, 'waliType' => null])

@php
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;
@endphp

@php
    $fieldName = $field->field_name;
    $fieldLabel = $field->field_label;
    $fieldType = $field->field_type;
    $isRequired = $field->is_required;
    $isVisible = $field->is_visible;
    $placeholder = $field->placeholder ?? '';
    $tooltip = $field->tooltip ?? '';
    $columnClass = $fieldType === 'image' ? 'col-12' : 'col-md-6';
    
    // Ensure options is an array
    $options = $field->options ?? [];
    if (is_string($options)) {
        $options = json_decode($options, true) ?? [];
    }
    if (!is_array($options)) {
        $options = [];
    }
    
    // Ensure validation_rules is an array
    $validationRules = $field->validation_rules ?? [];
    if (is_string($validationRules)) {
        $validationRules = json_decode($validationRules, true) ?? [];
    }
    if (!is_array($validationRules)) {
        $validationRules = [];
    }
    
    // Map field name to database column
    $fieldMapping = [
        'nik' => 'nik',
        'fullname' => 'full_name',
        'address' => 'tempat_tinggal',
        'gender' => 'jenis_kelamin',
        'birthday' => 'tanggal_lahir',
        'tempat_lahir' => 'tempat_lahir',
        'kewarganegaraan' => 'kewarganegaraan',
        'anak_ke' => 'anak_ke',
        'saudara_kandung' => 'saudara_kandung',
        'saudara_tiri' => 'saudara_tiri',
        'email' => 'email',
        'bb' => 'berat_badan',
        'tb' => 'tinggi_badan',
        'gol' => 'golongan_darah',
        'riwayat' => 'riwayat_penyakit',
        'nisn' => 'nisn',
        'sekolah' => 'asal_sekolah',
        'sekolah_manual' => 'asal_sekolah',
        'npsn' => 'npsn',
        'rapor_bahasa_indonesia_sem1' => 'rapor_bahasa_indonesia_sem1',
        'rapor_matematika_sem1' => 'rapor_matematika_sem1',
        'rapor_ipa_sem1' => 'rapor_ipa_sem1',
        'rapor_bahasa_indonesia_sem2' => 'rapor_bahasa_indonesia_sem2',
        'rapor_matematika_sem2' => 'rapor_matematika_sem2',
        'rapor_ipa_sem2' => 'rapor_ipa_sem2',
        'saudara_1_nama' => 'saudara_1_nama',
        'saudara_1_jenjang' => 'saudara_1_jenjang',
        'saudara_1_sekolah' => 'saudara_1_sekolah',
        'saudara_1_status' => 'saudara_1_status',
        'saudara_2_nama' => 'saudara_2_nama',
        'saudara_2_jenjang' => 'saudara_2_jenjang',
        'saudara_2_sekolah' => 'saudara_2_sekolah',
        'saudara_2_status' => 'saudara_2_status',
        'saudara_3_nama' => 'saudara_3_nama',
        'saudara_3_jenjang' => 'saudara_3_jenjang',
        'saudara_3_sekolah' => 'saudara_3_sekolah',
        'saudara_3_status' => 'saudara_3_status',
        'saudara_4_nama' => 'saudara_4_nama',
        'saudara_4_jenjang' => 'saudara_4_jenjang',
        'saudara_4_sekolah' => 'saudara_4_sekolah',
        'saudara_4_status' => 'saudara_4_status',
        'saudara_5_nama' => 'saudara_5_nama',
        'saudara_5_jenjang' => 'saudara_5_jenjang',
        'saudara_5_sekolah' => 'saudara_5_sekolah',
        'saudara_5_status' => 'saudara_5_status',
    ];
    
    $dbField = $fieldMapping[$fieldName] ?? $fieldName;
    
    // Try get from users table first
    $value = old($fieldName);
    if ($value === null) {
        // Jika ini field wali, ambil dari wali data
        if ($wali && $waliType) {
            // Map field name ke wali column
            $waliFieldMap = [
                'nama' => 'nama',
                'pekerjaan' => 'pekerjaan',
                'tempat_lahir' => 'tempat_lahir',
                'tanggal_lahir' => 'tanggal_lahir',
                'tempat_tinggal' => 'tempat_tinggal',
                'penghasilan' => 'penghasilan',
                'jabatan' => 'jabatan',
                'pendidikan' => 'pendidikan',
                'no_hp' => 'no_hp',
                'handpone' => 'no_hp', // backward compatibility
                'instansi' => 'instansi',
                'status' => 'status',
                'tanggungan' => 'tanggungan',
            ];
            
            $waliColumn = $waliFieldMap[$fieldName] ?? $fieldName;
            if (isset($wali->$waliColumn)) {
                $value = $wali->$waliColumn ?? '';
            }
            
            // Jika tidak ditemukan di tabel walis, cek di user_biodata_fields dengan prefix
            // Ini untuk field dinamis seperti NIK yang tidak ada di tabel walis
            // Perbaikan: gunakan empty() tapi handle value 0 dan false dengan benar
            if (($value === null || $value === '') && $value !== '0' && $value !== 0) {
                $prefix = $waliType . '_';
                $biodataFieldName = $prefix . $fieldName;
                $biodataFieldValue = $user->getBiodataField($biodataFieldName);
                if ($biodataFieldValue !== null && $biodataFieldValue !== '') {
                    $value = $biodataFieldValue;
                }
            }
        } else {
            // Check if column exists in users table (cached)
            $usersColumns = \Illuminate\Support\Facades\Cache::remember('users_table_columns', 3600, function () {
                return \Illuminate\Support\Facades\Schema::getColumnListing('users');
            });
            
            if (in_array($dbField, $usersColumns)) {
                // Get from users table
                $value = $user->$dbField ?? '';
            } else {
                // Get from biodata_fields table (with caching)
                $value = $user->getBiodataField($fieldName) ?? '';
            }
        }
    }
@endphp

@if($isVisible)
    @if($fieldType === 'divider')
        <div class="col-12 mb-7">
            <div class="separator separator-dashed border-gray-300 my-3">
                @if($fieldLabel)
                    <span class="separator-label fw-semibold fs-6 text-gray-700">{{ $fieldLabel }}</span>
                @endif
            </div>
        </div>
    @else
        <div class="{{ $columnClass }} d-flex flex-column mb-7 fv-row fv-plugins-icon-container">
            <label class="d-flex align-items-center fs-6 fw-semibold form-label mb-2">
                <span @if($isRequired) class="required" @endif>{{ $fieldLabel }}</span>
                @if($tooltip)
                    <span class="ms-1" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $tooltip }}">
                        <i class="ki-outline ki-information-5 text-gray-500 fs-6"></i>
                    </span>
                @endif
            </label>

            @if($fieldType === 'select' && !empty($options))
            <select class="form-select form-select-solid @error($fieldName) is-invalid @enderror" 
                    name="{{ $fieldName }}" 
                    @if($isRequired) required @endif>
                <option value="">Pilih {{ $fieldLabel }}</option>
                @foreach($options as $option)
                    <option value="{{ $option['value'] }}" 
                            {{ $value == $option['value'] ? 'selected' : '' }}>
                        {{ $option['label'] }}
                    </option>
                @endforeach
            </select>
        @elseif($fieldType === 'textarea')
            <textarea class="form-control form-control-solid @error($fieldName) is-invalid @enderror" 
                      name="{{ $fieldName }}" 
                      placeholder="{{ $placeholder }}"
                      @if($isRequired) required @endif>{{ $value }}</textarea>
        @elseif($fieldType === 'image')
            @php
                $imagePath = $placeholder;
                $imageAlt = $fieldLabel ?: 'Panduan';
                $imageUrl = '';
                if ($imagePath) {
                    $isAbsolute = Str::startsWith($imagePath, ['http://', 'https://', '//']);
                    $isRooted = Str::startsWith($imagePath, ['/']);
                    $cleanPath = preg_replace('/^storage\//', '', $imagePath);
                    $imageUrl = $isAbsolute
                        ? $imagePath
                        : ($isRooted ? $imagePath : Storage::url($cleanPath));
                }
            @endphp
            @if($imageUrl)
                <div class="border rounded p-3 bg-light text-center">
                    <img src="{{ $imageUrl }}" alt="{{ $imageAlt }}" class="img-fluid">
                    @if($tooltip)
                        <div class="text-muted small mt-2">{{ $tooltip }}</div>
                    @endif
                </div>
            @else
                <div class="alert alert-warning mb-0">
                    <i class="ki-outline ki-information-5"></i> Gambar panduan belum diset.
                </div>
            @endif
        @elseif($fieldType === 'file')
            @php
                // Check if multiple upload is enabled (handle both boolean true and string "true")
                $isMultiple = isset($validationRules['multiple']) && (
                    $validationRules['multiple'] === true || 
                    $validationRules['multiple'] === 'true' || 
                    $validationRules['multiple'] === 1 || 
                    $validationRules['multiple'] === '1'
                );
                $fieldNameInput = $isMultiple ? $fieldName . '[]' : $fieldName;
            @endphp
            <input type="file" 
                   class="form-control form-control-solid @error($fieldName) is-invalid @enderror" 
                   name="{{ $fieldNameInput }}" 
                   @if($isMultiple) multiple="multiple" @endif
                   @if($isRequired) required @endif
                   @if(isset($validationRules['accept'])) accept="{{ $validationRules['accept'] }}" @endif
                   @if(isset($validationRules['max_size'])) data-max-size="{{ $validationRules['max_size'] }}" @endif>
            @if($value)
                <div class="mt-2">
                    @php
                        // Handle multiple files (stored as JSON array) or single file (string)
                        $files = [];
                        if (is_string($value)) {
                            // Try to decode as JSON first (for multiple files)
                            $decoded = json_decode($value, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                $files = $decoded;
                            } else {
                                // Single file (string path)
                                $files = [$value];
                            }
                        } elseif (is_array($value)) {
                            $files = $value;
                        }
                    @endphp
                    @if($isMultiple || count($files) > 1)
                        <small class="text-muted d-block mb-2">File saat ini:</small>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($files as $index => $filePath)
                                @if($filePath)
                                    @php
                                        $cleanPath = preg_replace('/^storage\//', '', $filePath);
                                        $fileUrl = route('biodata.file.serve', ['path' => $cleanPath]);
                                    @endphp
                                    <div class="d-flex align-items-center gap-1">
                                        <a href="{{ $fileUrl }}" target="_blank" class="btn btn-sm btn-info">
                                            <i class="ki-outline ki-file"></i> {{ basename($filePath) }}
                                        </a>
                                        <button type="button" class="btn btn-sm btn-danger btn-delete-file" 
                                                data-field-name="{{ $fieldName }}"
                                                data-file-path="{{ $filePath }}"
                                                data-file-index="{{ $index }}"
                                                title="Hapus file">
                                            <i class="ki-outline ki-trash"></i>
                                        </button>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @else
                        @php
                            $singleFilePath = $files[0] ?? $value;
                            $cleanSinglePath = $singleFilePath ? preg_replace('/^storage\//', '', $singleFilePath) : '';
                            $singleFileUrl = $cleanSinglePath ? route('biodata.file.serve', ['path' => $cleanSinglePath]) : '#';
                        @endphp
                        <small class="text-muted">File saat ini: 
                            <a href="{{ $singleFileUrl }}" target="_blank" class="text-primary">
                                <i class="ki-outline ki-file"></i> Lihat File
                            </a>
                            @if($files[0] ?? $value)
                                <button type="button" class="btn btn-sm btn-danger ms-2 btn-delete-file" 
                                        data-field-name="{{ $fieldName }}"
                                        data-file-path="{{ $files[0] ?? $value }}"
                                        title="Hapus file">
                                    <i class="ki-outline ki-trash"></i>
                                </button>
                            @endif
                        </small>
                    @endif
                </div>
            @endif
            @php
                // Get allowed file types
                $allowedTypes = [];
                if (isset($validationRules['mimes'])) {
                    $allowedTypes = explode(',', $validationRules['mimes']);
                } elseif (isset($validationRules['mime_types'])) {
                    $allowedTypes = explode(',', $validationRules['mime_types']);
                } elseif (isset($validationRules['accept'])) {
                    // Parse accept attribute (e.g., ".pdf,.jpg,.png" or "application/pdf,image/jpeg")
                    $accept = $validationRules['accept'];
                    $allowedTypes = array_map(function($type) {
                        $type = trim($type);
                        // Remove leading dot and MIME type prefix
                        $type = str_replace(['.', 'application/', 'image/', 'text/'], '', $type);
                        return $type;
                    }, explode(',', $accept));
                } else {
                    // Default allowed file types
                    $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx'];
                }
                
                // Format file types untuk display (uppercase, unique)
                $allowedTypes = array_unique(array_map('strtoupper', array_map('trim', $allowedTypes)));
                $allowedTypesFormatted = implode(', ', $allowedTypes);
            @endphp
            
            @if(!empty($allowedTypesFormatted))
                <small class="text-muted d-block mt-1">
                    <i class="ki-outline ki-information-5"></i> 
                    Jenis file yang diizinkan: {{ $allowedTypesFormatted }}
                </small>
            @endif
            
            @if(isset($validationRules['max_size']))
                @php
                    // max_size disimpan dalam KB, convert ke MB
                    $maxSizeMB = $validationRules['max_size'] / 1024;
                    // Format dengan 1 desimal jika < 1 MB, atau tanpa desimal jika >= 1 MB
                    $maxSizeFormatted = $maxSizeMB < 1 
                        ? number_format($maxSizeMB, 1) 
                        : number_format($maxSizeMB, 0);
                @endphp
                <small class="text-muted d-block mt-1">
                    <i class="ki-outline ki-information-5"></i> 
                    Maksimal ukuran: {{ $maxSizeFormatted }} MB
                </small>
            @endif
        @else
            <input type="{{ $fieldType === 'number' ? 'number' : ($fieldType === 'email' ? 'email' : ($fieldType === 'date' ? 'date' : 'text')) }}" 
                   class="form-control form-control-solid @error($fieldName) is-invalid @enderror" 
                   name="{{ $fieldName }}" 
                   value="{{ $value }}"
                   placeholder="{{ $placeholder }}"
                   @if($isRequired) required @endif
                   @if($fieldType === 'number' && isset($field->validation_rules['min'])) min="{{ $field->validation_rules['min'] }}" @endif
                   @if($fieldType === 'number' && isset($field->validation_rules['max'])) max="{{ $field->validation_rules['max'] }}" @endif>
        @endif

        @error($fieldName)
            <div class="fv-plugins-message-container fv-plugins-message-container--enabled invalid-feedback">
                {{ $message }}
            </div>
        @enderror
        </div>
    @endif
@endif

