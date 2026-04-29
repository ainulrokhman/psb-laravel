<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Jenjang;
use App\Models\Kategori;
use App\Models\UserBiodataField;
use App\Models\Tagihan;
use App\Services\BiodataConfigService;
use App\Services\BiodataFieldService;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use ZipArchive;
use Yajra\DataTables\DataTables;

class BiodataReportController extends Controller
{
    use JenjangFilterable;

    private BiodataConfigService $configService;

    public function __construct(BiodataConfigService $configService)
    {
        $this->configService = $configService;
    }

    /**
     * Display biodata report page
     */
    public function index(Request $request)
    {
        // Get all active jenjangs
        $jenjangsQuery = Jenjang::with('jenjangKategori:id,kategori')
            ->orderBy('jenjang');

        // Apply jenjang filter for Admin Jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId) {
            $jenjangsQuery->where('id', $adminJenjangId);
        }

        $jenjangs = $jenjangsQuery->get();

        // Get selected filters from request
        $selectedJenjangId = $request->get('jenjang_id');
        if ($adminJenjangId && !$selectedJenjangId) {
            $selectedJenjangId = $adminJenjangId;
        }
        $selectedJenisKelamin = $request->get('jenis_kelamin', '');
        $selectedKategoriId = $request->get('kategori_id', '');

        // Get all kategoris for filter dropdown
        $kategoris = Kategori::orderBy('kategori')->get();

        // Get visible steps for selected jenjang
        $steps = collect([]);
        $hasFileFields = false;
        $selectedJenjang = null;
        if ($selectedJenjangId) {
            $selectedJenjang = Jenjang::find($selectedJenjangId);
            $steps = $this->configService->getVisibleSteps($selectedJenjangId);

            // Check if there are any file fields across all steps
            foreach ($steps as $step) {
                $fields = $this->configService->getFieldsForStep($selectedJenjangId, $step->step_slug)
                    ->where('is_visible', true)
                    ->where('field_type', 'file');
                if ($fields->isNotEmpty()) {
                    $hasFileFields = true;
                    break;
                }
            }
        }

        return view('admin.biodata-report.index', [
            'jenjangs' => $jenjangs,
            'kategoris' => $kategoris,
            'selectedJenjangId' => $selectedJenjangId,
            'selectedJenjang' => $selectedJenjang,
            'selectedJenisKelamin' => $selectedJenisKelamin,
            'selectedKategoriId' => $selectedKategoriId,
            'steps' => $steps,
            'hasFileFields' => $hasFileFields,
            'page_title' => 'Laporan Biodata'
        ]);
    }

    /**
     * Get data for DataTable (AJAX)
     */
    public function getData(Request $request)
    {
        $jenjangId = $request->get('jenjang_id');
        $stepSlug = $request->get('step_slug');
        $jenisKelamin = $request->get('jenis_kelamin', '');
        $kategoriId = $request->get('kategori_id', '');

        if (!$jenjangId) {
            return response()->json([
                'draw' => intval($request->get('draw')),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => []
            ]);
        }

        // Handle berkas tab (no stepSlug required for berkas tab)
        $isBerkasTab = ($stepSlug === 'berkas');

        // For non-berkas tabs, stepSlug is required
        if (!$isBerkasTab && !$stepSlug) {
            return response()->json([
                'draw' => intval($request->get('draw')),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => []
            ]);
        }

        // Apply jenjang filter for Admin Jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json([
                'draw' => intval($request->get('draw')),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => []
            ]);
        }

        // Get first step slug untuk menentukan apakah ini step pertama (untuk nomor registrasi)
        $firstStepSlug = null;
        $allSteps = $this->configService->getVisibleSteps($jenjangId);
        if ($allSteps->isNotEmpty()) {
            $firstStepSlug = $allSteps->first()->step_slug;
        }
        $isFirstStep = !$isBerkasTab && $stepSlug === $firstStepSlug;

        // Get fields for this step
        if ($isBerkasTab) {
            // For berkas tab, get all file fields from all steps
            $steps = $allSteps;
            $fileFields = collect();
            foreach ($steps as $step) {
                $stepFields = $this->configService->getFieldsForStep($jenjangId, $step->step_slug)
                    ->where('is_visible', true)
                    ->where('field_type', 'file')
                    ->sortBy('field_order');
                $fileFields = $fileFields->merge($stepFields);
            }
            $fields = $fileFields->unique('field_name')->values();
        } else {
            // For regular tabs, exclude file, divider, image fields, and fullname (already shown in Nama column)
            $allFields = $this->configService->getFieldsForStep($jenjangId, $stepSlug)
                ->where('is_visible', true)
                ->sortBy('field_order');
            $fields = $allFields->reject(function ($field) {
                // Exclude file, divider, image types
                if (in_array($field->field_type, ['file', 'divider', 'image'])) {
                    return true;
                }
                // Exclude fullname/full_name field (already shown in Nama column)
                if (in_array($field->field_name, ['fullname', 'full_name', 'nama_lengkap'])) {
                    return true;
                }
                return false;
            });
        }

        if ($fields->isEmpty()) {
            return response()->json([
                'draw' => intval($request->get('draw')),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => []
            ]);
        }

        // Get required field names for completion check
        $requiredFieldNames = $fields->where('is_required', true)->pluck('field_name')->toArray();
        $totalRequiredFields = count($requiredFieldNames);

        // Get all field names that might be in users table (exclude fullname as it's already in Nama column)
        $usersColumns = $this->getUsersTableColumns();
        $allFieldNames = $fields->pluck('field_name')->toArray();
        $usersTableFields = [];
        foreach ($allFieldNames as $fieldName) {
            // Skip fullname fields as they're already shown in Nama column
            if (in_array($fieldName, ['fullname', 'full_name', 'nama_lengkap'])) {
                continue;
            }
            $dbField = BiodataFieldService::mapFieldToColumn($fieldName);
            if (in_array($dbField, $usersColumns)) {
                $usersTableFields[] = 'users.' . $dbField;
            }
        }

        // Get users with this jenjang - hanya yang sudah lunas pendaftaran
        // Optimasi: Gunakan subquery untuk tagihans untuk menghindari duplikasi dan meningkatkan performa
        $usersQuery = User::query()
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->join('jenjangs', 'users.jenjang_id', '=', 'jenjangs.id')
            ->whereIn('users.id', function ($query) {
                $query->select('user_id')
                    ->from('tagihans')
                    ->where('item_type', 'formulir')
                    ->whereIn('status', ['paid', 'settlement']);
            })
            ->where('users.jenjang_id', $jenjangId)
            ->where('roles.name', 'Santri');

        // Apply jenis kelamin filter
        if ($jenisKelamin && in_array($jenisKelamin, ['Laki-laki', 'Perempuan'])) {
            $usersQuery->where('users.jenis_kelamin', $jenisKelamin);
        }

        // Apply kategori filter
        if ($kategoriId) {
            $usersQuery->where('users.kategori_id', $kategoriId);
        }

        // Select all necessary columns from users table
        $selectColumns = array_merge([
            'users.id',
            'users.full_name',
            'users.nik',
            'users.phone',
            'users.email',
            'users.jenjang_id',
            'users.kategori_id',
            'users.created_at',
            'jenjangs.age_grouping_active as jenjang_age_grouping_active' // Ambil langsung dari join dengan alias untuk menghindari konflik
        ], array_unique($usersTableFields));

        $usersQuery->select($selectColumns)
            ->with([
                'nomorPendaftaran:id,user_id,nomor',
                'userAgeGroup:id,user_id,age_group',
                'kategori:id,kategori',
                'wali',
                'biodataFields' => function ($query) use ($fields, $stepSlug, $isBerkasTab) {
                    $fieldNames = $fields->pluck('field_name')->toArray();
                    
                    // For wali steps, also include prefixed field names
                    $isWaliStep = in_array($stepSlug, ['wali1', 'wali2', 'wali3']);
                    
                    if ($isWaliStep) {
                        // Single wali step: add prefix for that specific wali type
                        $waliTypeMap = [
                            'wali1' => 'ayah',
                            'wali2' => 'ibu',
                            'wali3' => 'wali'
                        ];
                        $waliType = $waliTypeMap[$stepSlug];
                        
                        // Add prefixed field names (e.g., ayah_nik, ibu_nik, wali_nik)
                        $prefixedFieldNames = array_map(function($fieldName) use ($waliType) {
                            return $waliType . '_' . $fieldName;
                        }, $fieldNames);
                        
                        // Merge both regular and prefixed field names
                        $fieldNames = array_merge($fieldNames, $prefixedFieldNames);
                    } elseif ($isBerkasTab) {
                        // Berkas tab: includes fields from all steps (santri + all wali)
                        // Add all three wali prefixes to cover file fields from wali steps
                        $waliTypes = ['ayah', 'ibu', 'wali'];
                        foreach ($waliTypes as $waliType) {
                            $prefixedFieldNames = array_map(function($fieldName) use ($waliType) {
                                return $waliType . '_' . $fieldName;
                            }, $fieldNames);
                            $fieldNames = array_merge($fieldNames, $prefixedFieldNames);
                        }
                    }
                    
                    $query->whereIn('field_name', $fieldNames);
                }
            ]);

        // Apply search filter
        $search = $request->get('search')['value'] ?? '';
        if ($search) {
            $usersQuery->where(function ($query) use ($search) {
                $query->where('users.full_name', 'like', "%{$search}%")
                      ->orWhereHas('nomorPendaftaran', function ($q) use ($search) {
                          $q->where('nomor', 'like', "%{$search}%");
                      });
            });
        }

        // Clone query untuk count (sebelum orderBy dan pagination)
        $countQuery = clone $usersQuery;
        $totalRecords = $countQuery->count('users.id');

        // Order by full_name (asc) - completed count will be calculated in PHP
        $usersQuery->orderBy('users.full_name', 'asc');

        // Apply pagination
        $start = intval($request->get('start', 0));
        $length = intval($request->get('length', 10));
        $users = $usersQuery->skip($start)->take($length)->get();

        // Format data for DataTable
        $data = [];
        $usersColumns = $this->getUsersTableColumns();

        foreach ($users as $index => $user) {
            $row = [
                'DT_RowIndex' => $start + $index + 1,
                'id' => $user->id,
                'full_name' => $user->full_name ?? '-',
            ];

            // Add nomor registrasi, kelompok usia, dan kategori siswa untuk step pertama saja atau tab berkas
            if ($isFirstStep || $isBerkasTab) {
                $row['nomor_registrasi'] = $user->nomorPendaftaran ? htmlspecialchars($user->nomorPendaftaran->nomor) : '<span class="text-muted">-</span>';
                
                if ($isFirstStep) {
                    // Add kelompok usia jika jenjang memiliki age_grouping_active
                    // Gunakan age_grouping_active dari join langsung (lebih efisien)
                    $ageGroupingActive = $user->getAttribute('jenjang_age_grouping_active') ?? false;
                    if ($ageGroupingActive) {
                        $row['kelompok_usia'] = $user->userAgeGroup ? htmlspecialchars($user->userAgeGroup->age_group) : '<span class="text-muted">-</span>';
                    }
                    
                    // Add kategori siswa
                    $row['kategori_siswa'] = $user->kategori ? htmlspecialchars($user->kategori->kategori) : '<span class="text-muted">-</span>';
                }
            }

            // Calculate completed fields count for this user
            if ($totalRequiredFields > 0) {
                $completedCount = 0;
                foreach ($requiredFieldNames as $fieldName) {
                    $dbField = BiodataFieldService::mapFieldToColumn($fieldName);
                    if (in_array($dbField, $usersColumns)) {
                        // Check in users table
                        $value = $user->$dbField ?? null;
                        if (!empty($value)) {
                            $completedCount++;
                        }
                    } else {
                        // Check in biodata_fields table
                        $biodataField = $user->biodataFields->where('field_name', $fieldName)->first();
                        if ($biodataField && !empty($biodataField->field_value)) {
                            $completedCount++;
                        }
                    }
                }
                // Store for sorting (though we already sorted in query)
            }

            // Add field values - check users table first, then biodata_fields
            foreach ($fields as $field) {
                $fieldValue = $this->getFieldValue($user, $field->field_name, $stepSlug);
                $row[$field->field_name] = $this->formatFieldValue($fieldValue, $field);
            }

            // Add download zip column untuk berkas tab atau jika step memiliki field file
            $hasFileField = $isBerkasTab || $fields->contains(function ($field) {
                return $field->field_type === 'file';
            });

            if ($hasFileField) {
                // For berkas tab, use 'berkas' as step slug for download
                $downloadStepSlug = $isBerkasTab ? 'berkas' : $stepSlug;
                $row['download_zip'] = $this->getDownloadZipButton($user, $jenjangId, $downloadStepSlug, $fields);
            }

            $data[] = $row;
        }

        return response()->json([
            'draw' => intval($request->get('draw')),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $totalRecords,
            'data' => $data
        ]);
    }


    /**
     * Get users table columns (cached)
     *
     * @return array
     */
    private function getUsersTableColumns(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('users_table_columns', 3600, function () {
            return \Illuminate\Support\Facades\Schema::getColumnListing('users');
        });
    }

    /**
     * Get field value from user (check users table first, then biodata_fields, then wali)
     *
     * @param User $user
     * @param string $fieldName
     * @param string|null $stepSlug
     * @return mixed
     */
    private function getFieldValue(User $user, string $fieldName, ?string $stepSlug = null)
    {
        // Map step slug to wali type
        $waliTypeMap = [
            'wali1' => 'ayah',
            'wali2' => 'ibu',
            'wali3' => 'wali'
        ];
        
        // Check if this is a wali step
        $isWaliStep = $stepSlug && isset($waliTypeMap[$stepSlug]);
        
        if ($isWaliStep) {
            $waliType = $waliTypeMap[$stepSlug];
            
            // Map field names to wali table column names
            $waliFieldMap = [
                'handpone' => 'no_hp',
                'no_hp' => 'no_hp',
                'no_handphone' => 'no_hp',
            ];
            
            // Get wali table column name if mapped, otherwise use field name as-is
            $waliColumnName = $waliFieldMap[$fieldName] ?? $fieldName;
            
            // Get the appropriate wali record from eager loaded relationship
            if ($user->relationLoaded('wali')) {
                $waliRecord = $user->wali->where('type', $waliType)->first();
                if ($waliRecord) {
                    // Try to get field value from wali record using mapped column name
                    // Check if column exists in wali table schema
                    $waliColumns = ['nama', 'tempat_lahir', 'tanggal_lahir', 'status', 'tempat_tinggal', 'no_hp', 'pekerjaan', 'jabatan', 'instansi', 'pendidikan', 'penghasilan', 'tanggungan'];
                    if (in_array($waliColumnName, $waliColumns) && isset($waliRecord->{$waliColumnName})) {
                        return $waliRecord->{$waliColumnName};
                    }
                }
            }
            
            // If not found in wali table, check biodataFields (for dynamic wali fields like NIK)
            // First check with wali type prefix (wali_nik, ayah_nik, ibu_nik)
            if ($user->relationLoaded('biodataFields')) {
                $prefixedFieldName = $waliType . '_' . $fieldName;
                $biodataField = $user->biodataFields->where('field_name', $prefixedFieldName)->first();
                if ($biodataField) {
                    return $biodataField->field_value;
                }
                
                // Also try without prefix as fallback
                $biodataField = $user->biodataFields->where('field_name', $fieldName)->first();
                if ($biodataField) {
                    return $biodataField->field_value;
                }
            }
            
            return null;
        }
        
        // Check if this is a wali field (ayah_*, ibu_*, wali_*) - for backward compatibility
        if (preg_match('/^(ayah|ibu|wali)_(.+)$/', $fieldName, $matches)) {
            $waliType = $matches[1];
            $waliField = $matches[2];
            
            // Get the appropriate wali record from eager loaded relationship
            if ($user->relationLoaded('wali')) {
                $waliRecord = $user->wali->where('type', $waliType)->first();
                if ($waliRecord && isset($waliRecord->{$waliField})) {
                    return $waliRecord->{$waliField};
                }
            }
            
            // If not found in wali table, check biodataFields (for dynamic wali fields)
            if ($user->relationLoaded('biodataFields')) {
                $biodataField = $user->biodataFields->where('field_name', $fieldName)->first();
                if ($biodataField) {
                    return $biodataField->field_value;
                }
            }
            
            return null;
        }
        
        $dbField = BiodataFieldService::mapFieldToColumn($fieldName);
        $usersColumns = $this->getUsersTableColumns();

        // Check if field exists in users table
        if (in_array($dbField, $usersColumns)) {
            return $user->$dbField ?? null;
        }

        // If not found in users table, check biodata_fields (for fields not in users table schema)
        if ($user->relationLoaded('biodataFields')) {
            $biodataField = $user->biodataFields->where('field_name', $fieldName)->first();
            if ($biodataField) {
                return $biodataField->field_value;
            }
        }
        
        // Last resort: try all wali prefixes (for berkas tab or when we don't know the specific wali step)
        // This handles file fields from wali steps when accessed via berkas tab
        if ($user->relationLoaded('biodataFields')) {
            $waliTypes = ['ayah', 'ibu', 'wali'];
            foreach ($waliTypes as $waliType) {
                $prefixedFieldName = $waliType . '_' . $fieldName;
                $biodataField = $user->biodataFields->where('field_name', $prefixedFieldName)->first();
                if ($biodataField) {
                    return $biodataField->field_value;
                }
            }
        }

        // Fallback to getBiodataField if not eager loaded or not found in eager loaded fields
        return $user->getBiodataField($fieldName);
    }

    /**
     * Format field value based on field type
     */
    private function formatFieldValue($value, $field)
    {
        if (empty($value)) {
            return '<span class="text-muted">-</span>';
        }

        switch ($field->field_type) {
            case 'file':
                // Handle file field - just show check icon if file exists
                $files = [];
                if (is_string($value)) {
                    // Try to decode if it's JSON string
                    $decoded = json_decode($value, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $files = $decoded;
                    } else {
                        // If not JSON, treat as single file path
                        $files = [$value];
                    }
                } elseif (is_array($value)) {
                    // Already an array, use directly
                    $files = $value;
                }

                if (empty($files)) {
                    return '<span class="text-muted">-</span>';
                }

                // Check if at least one file exists
                $hasFile = !empty($files) && !empty(array_filter($files));

                if ($hasFile) {
                    return '<i class="ki-solid ki-check-circle fs-2x text-success" data-export-value="✓"></i>';
                } else {
                    return '<span class="text-muted" data-export-value="-">-</span>';
                }

            case 'date':
                if ($value) {
                    try {
                        $date = \Carbon\Carbon::parse($value);
                        return $date->format('d/m/Y');
                    } catch (\Exception $e) {
                        return htmlspecialchars($value);
                    }
                }
                return '<span class="text-muted">-</span>';

            case 'select':
                // Try to get label from options
                if ($field->options) {
                    $options = $field->options;
                    // If options is string, decode it
                    if (is_string($options)) {
                        $options = json_decode($options, true);
                    }
                    // If options is array, use it directly
                    if (is_array($options)) {
                        foreach ($options as $option) {
                            if (isset($option['value']) && $option['value'] == $value) {
                                return htmlspecialchars($option['label'] ?? $value);
                            }
                        }
                    }
                }
                return htmlspecialchars($value);

            case 'textarea':
                // Truncate long text
                $text = strip_tags($value);
                if (strlen($text) > 100) {
                    return '<span title="' . htmlspecialchars($text) . '">' . htmlspecialchars(substr($text, 0, 100)) . '...</span>';
                }
                return htmlspecialchars($text);

            default:
                return htmlspecialchars($value);
        }
    }

    /**
     * Get download zip button HTML
     */
    private function getDownloadZipButton($user, int $jenjangId, string $stepSlug, $fields, $biodataFieldsMap = null)
    {
        // Check if user has any file fields in this step
        $hasFiles = false;
        foreach ($fields as $field) {
            if ($field->field_type === 'file') {
                $fieldValue = $this->getFieldValue($user, $field->field_name);
                if ($fieldValue) {
                    $files = [];
                    if (is_string($fieldValue)) {
                        // Try to decode if it's JSON string
                        $decoded = json_decode($fieldValue, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            $files = $decoded;
                        } else {
                            // If not JSON, treat as single file path
                            $files = [$fieldValue];
                        }
                    } elseif (is_array($fieldValue)) {
                        // Already an array, use directly
                        $files = $fieldValue;
                    }

                    if (!empty($files) && !empty(array_filter($files))) {
                        $hasFiles = true;
                        break;
                    }
                }
            }
        }

        if (!$hasFiles) {
            return '<span class="text-muted">-</span>';
        }

        $downloadUrl = route('admin.biodata-report.download-zip', [
            'user_id' => $user->id,
            'jenjang_id' => $jenjangId,
            'step_slug' => $stepSlug
        ]);

        return '<a href="' . $downloadUrl . '" class="btn btn-sm btn-light-primary" title="Download ZIP" style="white-space: nowrap;">
            <i class="ki-outline ki-file-down fs-7 me-1"></i><span>Download ZIP</span>
        </a>';
    }

    /**
     * Download ZIP file containing all files from a user's step
     */
    public function downloadZip(Request $request, int $userId, int $jenjangId, string $stepSlug)
    {
        // Apply jenjang filter for Admin Jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            abort(403, 'Unauthorized access to this jenjang.');
        }

        // Get user with relations needed for retrieving dynamic fields (especially for berkas tab)
        $user = User::with(['wali', 'biodataFields'])->findOrFail($userId);
        if ($user->jenjang_id != $jenjangId) {
            abort(404, 'User not found in this jenjang.');
        }

        // Get fields for this step
        if ($stepSlug === 'berkas') {
            // For berkas tab, get all file fields from all steps
            $steps = $this->configService->getVisibleSteps($jenjangId);
            $fileFields = collect();
            foreach ($steps as $step) {
                $stepFields = $this->configService->getFieldsForStep($jenjangId, $step->step_slug)
                    ->where('is_visible', true)
                    ->where('field_type', 'file')
                    ->sortBy('field_order');
                $fileFields = $fileFields->merge($stepFields);
            }
            $fields = $fileFields->unique('field_name')->values();
        } else {
            $fields = $this->configService->getFieldsForStep($jenjangId, $stepSlug)
                ->where('is_visible', true)
                ->where('field_type', 'file')
                ->sortBy('field_order');
        }

        if ($fields->isEmpty()) {
            abort(404, 'No file fields found.');
        }

        // Collect all files
        $filesToZip = [];
        foreach ($fields as $field) {
            $fieldValue = $this->getFieldValue($user, $field->field_name, $stepSlug);
            if ($fieldValue) {
                $files = [];
                if (is_string($fieldValue)) {
                    // Try to decode if it's JSON string
                    $decoded = json_decode($fieldValue, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $files = $decoded;
                    } else {
                        // If not JSON, treat as single file path
                        $files = [$fieldValue];
                    }
                } elseif (is_array($fieldValue)) {
                    // Already an array, use directly
                    $files = $fieldValue;
                }

                foreach ($files as $filePath) {
                    if ($filePath) {
                        $cleanPath = preg_replace('/^storage\//', '', $filePath);
                        $fullPath = Storage::disk('public')->path($cleanPath);

                        if (file_exists($fullPath)) {
                            $fileName = basename($filePath);
                            $fieldLabel = $field->field_label ?: $field->field_name;
                            // Use field label and original filename to avoid conflicts
                            $zipPath = $fieldLabel . '_' . $fileName;
                            $filesToZip[$zipPath] = $fullPath;
                        }
                    }
                }
            }
        }

        if (empty($filesToZip)) {
            abort(404, 'No files found to download.');
        }

        // Create ZIP file
        $zipFileName = 'biodata_' . $user->full_name . '_' . $stepSlug . '_' . time() . '.zip';
        $zipPath = storage_path('app/temp/' . $zipFileName);

        // Create temp directory if not exists
        if (!file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            foreach ($filesToZip as $zipPathName => $filePath) {
                $zip->addFile($filePath, $zipPathName);
            }
            $zip->close();

            // Download and delete temp file
            return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
        } else {
            abort(500, 'Failed to create ZIP file.');
        }
    }

    /**
     * Export all data to Excel
     */
    public function exportAll(Request $request)
    {
        $jenjangId = $request->get('jenjang_id');
        $jenisKelamin = $request->get('jenis_kelamin');
        $kategoriId = $request->get('kategori_id');

        if (!$jenjangId) {
            return redirect()->back()->with('error', 'Silakan pilih jenjang terlebih dahulu');
        }

        // Get Jenjang info
        $jenjang = \App\Models\Jenjang::find($jenjangId);
        if (!$jenjang) {
            return redirect()->back()->with('error', 'Jenjang tidak ditemukan');
        }

        // 1. Get all steps and fields
        $steps = $this->configService->getVisibleSteps($jenjangId);
        $stepFields = [];
        $requiredUserColumns = [];
        $availableUserColumns = $this->getUsersTableColumns();
        
        foreach ($steps as $step) {
            // Get fields for this step (excluding file/divider/image)
            $fields = $this->configService->getFieldsForStep($jenjangId, $step->step_slug)
                ->where('is_visible', true)
                ->whereNotIn('field_type', ['file', 'divider', 'image'])
                ->sortBy('field_order');
            
            if ($fields->isNotEmpty()) {
                $stepFields[] = [
                    'step' => $step,
                    'fields' => $fields
                ];
                
                // Collect DB columns from fields to ensure they are selected
                foreach ($fields as $field) {
                    $dbField = BiodataFieldService::mapFieldToColumn($field->field_name);
                    if (in_array($dbField, $availableUserColumns)) {
                        $requiredUserColumns[] = 'users.' . $dbField;
                    }
                }
            }
        }
        
        $requiredUserColumns = array_unique($requiredUserColumns);

        // 2. Build Query (similar to users query in getData)
        $usersQuery = User::query()
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->join('jenjangs', 'users.jenjang_id', '=', 'jenjangs.id')
            ->whereIn('users.id', function ($query) {
                $query->select('user_id')
                    ->from('tagihans')
                    ->where('item_type', 'formulir')
                    ->whereIn('status', ['paid', 'settlement']);
            })
            ->where('users.jenjang_id', $jenjangId)
            ->where('roles.name', 'Santri');

        if ($jenisKelamin && in_array($jenisKelamin, ['Laki-laki', 'Perempuan'])) {
            $usersQuery->where('users.jenis_kelamin', $jenisKelamin);
        }

        if ($kategoriId) {
            $usersQuery->where('users.kategori_id', $kategoriId);
        }

        // Base select columns
        $selectColumns = [
            'users.id', 
            'users.full_name', 
            'users.nik', 
            'users.phone', 
            'users.email', 
            'users.created_at',
            'users.jenis_kelamin',
            'users.tempat_lahir',
            'users.tanggal_lahir',
            'users.kategori_id',
            'jenjangs.jenjang',
            'jenjangs.age_grouping_active as jenjang_age_grouping_active'
        ];
        
        // Merge with dynamic user columns
        $finalSelectColumns = array_unique(array_merge($selectColumns, $requiredUserColumns));

        // Select columns
        $usersQuery->select($finalSelectColumns)
        ->with([
            'nomorPendaftaran',
            'userAgeGroup',
            'kategori',
            'wali',
            'biodataFields' // Load all fields
        ])
        ->orderBy('users.full_name', 'asc');

        // Optimasi memory: gunakan chunk
        // $users = $usersQuery->get();

        // 3. Create Spreadsheet
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set metadata
        $spreadsheet->getProperties()
            ->setCreator(config('app.name'))
            ->setLastModifiedBy(config('app.name'))
            ->setTitle('Laporan Biodata ' . $jenjang->jenjang)
            ->setSubject('Export Data Siswa')
            ->setDescription('Export data biodata siswa lengkap');

        // 4. Build Header Row
        $headerRow = 1;
        $col = 1;
        
        // Standard Columns
        $sheet->setCellValueByColumnAndRow($col++, $headerRow, 'No');
        $sheet->setCellValueByColumnAndRow($col++, $headerRow, 'Nama Lengkap');
        $sheet->setCellValueByColumnAndRow($col++, $headerRow, 'Nomor Pendaftaran');
        $sheet->setCellValueByColumnAndRow($col++, $headerRow, 'Kelompok Usia');
        $sheet->setCellValueByColumnAndRow($col++, $headerRow, 'Kategori');
        $sheet->setCellValueByColumnAndRow($col++, $headerRow, 'NISN');
        $sheet->setCellValueByColumnAndRow($col++, $headerRow, 'Jenis Kelamin');
        $sheet->setCellValueByColumnAndRow($col++, $headerRow, 'Tempat Lahir');
        $sheet->setCellValueByColumnAndRow($col++, $headerRow, 'Tanggal Lahir');
        
        // Dynamic Columns from Steps
        foreach ($stepFields as $stepGroup) {
            $step = $stepGroup['step'];
            foreach ($stepGroup['fields'] as $field) {
                // Use field_label, fall back to field_name
                $label = $field->field_label ?: $field->field_name;
                $headerLabel = $step->step_name . ' - ' . $label;
                $sheet->setCellValueByColumnAndRow($col++, $headerRow, $headerLabel);
            }
        }
        
        // Style Header
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col - 1);
        $sheet->getStyle('A1:' . $lastCol . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . $lastCol . '1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFEEEEEE');

        // 5. Populate Data
        $row = 2;
        $usersQuery->chunk(100, function($users) use (&$row, $sheet, $stepFields) {
            foreach ($users as $user) {
                $col = 1;
                
                // Standard Data
                // Use ($row - 1) as index number since row starts at 2
                $sheet->setCellValueByColumnAndRow($col++, $row, $row - 1);
                $sheet->setCellValueByColumnAndRow($col++, $row, $user->full_name);
                
                $nomor = $user->nomorPendaftaran ? $user->nomorPendaftaran->nomor : '-';
                if ($nomor !== '-' && preg_match('/^\+?[0-9]+$/', trim($nomor))) $nomor = "'" . trim($nomor);
                $sheet->setCellValueByColumnAndRow($col++, $row, $nomor);
                
                // Age Group
                $ageGroup = '-';
                if ($user->getAttribute('jenjang_age_grouping_active') && $user->userAgeGroup) {
                    $ageGroup = $user->userAgeGroup->age_group;
                }
                $sheet->setCellValueByColumnAndRow($col++, $row, $ageGroup);
                
                $kategori = $user->kategori ? $user->kategori->kategori : '-';
                $sheet->setCellValueByColumnAndRow($col++, $row, $kategori);
                
                // NISN
                $nisn = $user->nisn ?? $this->getFieldValue($user, 'nisn');
                if ($nisn && preg_match('/^[0-9]+$/', trim($nisn))) $nisn = "'" . trim($nisn);
                $sheet->setCellValueByColumnAndRow($col++, $row, $nisn);
                
                $sheet->setCellValueByColumnAndRow($col++, $row, $user->jenis_kelamin);
                $sheet->setCellValueByColumnAndRow($col++, $row, $user->tempat_lahir);
                $sheet->setCellValueByColumnAndRow($col++, $row, $user->tanggal_lahir);
                
                // Dynamic Data
                foreach ($stepFields as $stepGroup) {
                    $step = $stepGroup['step'];
                    foreach ($stepGroup['fields'] as $field) {
                        $value = $this->getFieldValue($user, $field->field_name, $step->step_slug);
                        $formattedValue = $this->formatFieldValue($value, $field);
                        $plainValue = strip_tags($formattedValue);
                        
                        $valToExport = trim($plainValue);
                        // Jika value merupakan angka (termasuk prefix + untuk no hp)
                        if ($valToExport !== '' && $valToExport !== '-' && preg_match('/^\+?[0-9]+$/', $valToExport)) {
                            $valToExport = "'" . $valToExport;
                        }
                        
                        $sheet->setCellValueByColumnAndRow($col++, $row, $valToExport);
                    }
                }
                
                $row++;
            }
        });

        // Auto size columns
        foreach (range(1, $col - 1) as $columnID) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnID))
                ->setAutoSize(true);
        }

        // Download
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'biodata-report-' . \Illuminate\Support\Str::slug($jenjang->jenjang) . '-' . date('Y-m-d-His') . '.xlsx';
        
        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName);
    }
}
