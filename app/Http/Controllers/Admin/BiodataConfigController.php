<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BiodataStep;
use App\Models\BiodataJenjangStep;
use App\Models\BiodataFieldConfig;
use App\Models\Jenjang;
use App\Models\UserBiodataField;
use App\Services\BiodataConfigService;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Controller untuk mengelola konfigurasi form biodata per jenjang
 */
class BiodataConfigController extends Controller
{
    use JenjangFilterable;
    private BiodataConfigService $configService;

    public function __construct(BiodataConfigService $configService)
    {
        $this->configService = $configService;
    }

    /**
     * Index - Tampilkan daftar jenjang dan step
     */
    public function index()
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        $adminJenjangId = $this->getAdminJenjangId();

        // Filter jenjangs for admin jenjang
        $jenjangsQuery = Jenjang::with('jenjangKategori')->orderBy('jenjang');
        if ($adminJenjangId) {
            $jenjangsQuery->where('id', $adminJenjangId);
        }

        $jenjangs = $jenjangsQuery->get();
        $steps = BiodataStep::active()->ordered()->get();

        return view('admin.biodata-config.index', [
            'page_title' => 'Konfigurasi Biodata',
            'jenjangs' => $jenjangs,
            'steps' => $steps,
            'adminJenjangId' => $adminJenjangId,
        ]);
    }

    /**
     * Show - Tampilkan detail konfigurasi untuk jenjang tertentu
     */
    public function show($jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            abort(403, 'Anda tidak memiliki akses ke konfigurasi jenjang ini.');
        }

        $jenjang = Jenjang::with('jenjangKategori')->findOrFail($jenjangId);
        $steps = BiodataStep::active()
            ->orderBy('step_category')
            ->orderBy('step_order')
            ->get();

        // Get steps untuk jenjang ini
        $jenjangSteps = BiodataJenjangStep::forJenjang($jenjangId)
            ->with('step')
            ->ordered()
            ->get();

        // Get field configs untuk jenjang ini
        $fieldConfigs = BiodataFieldConfig::forJenjang($jenjangId)
            ->with('step')
            ->ordered()
            ->get()
            ->groupBy('step_id');

        return view('admin.biodata-config.show', [
            'page_title' => 'Konfigurasi Biodata - ' . $jenjang->jenjang,
            'jenjang' => $jenjang,
            'steps' => $steps,
            'jenjangSteps' => $jenjangSteps,
            'fieldConfigs' => $fieldConfigs,
            'configService' => $this->configService,
            'adminJenjangId' => $adminJenjangId,
        ]);
    }

    /**
     * Get fields untuk step tertentu (untuk AJAX refresh)
     */
    public function getFields($jenjangId, $stepId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses ke konfigurasi jenjang ini.'], 403);
        }

        $jenjang = Jenjang::findOrFail($jenjangId);
        $step = BiodataStep::findOrFail($stepId);

        // Gunakan service method untuk konsistensi dengan user side
        $allFields = $this->configService->getFieldsForStep($jenjangId, $step->step_slug);

        // Format data untuk response
        $fields = $allFields->map(function ($field) use ($jenjang) {
            return [
                'id' => $field->id,
                'field_name' => $field->field_name,
                'field_label' => $field->field_label,
                'field_type' => $field->field_type,
                'is_required' => $field->is_required,
                'is_visible' => $field->is_visible,
                'field_order' => $field->field_order,
                'placeholder' => $field->placeholder ?? '',
                'tooltip' => $field->tooltip ?? '',
                'validation_rules' => $field->validation_rules,
                'options' => $field->options,
                'is_dynamic' => $field->jenjang_id == $jenjang->id,
            ];
        });

        return response()->json([
            'success' => true,
            'fields' => $fields,
            'step' => [
                'id' => $step->id,
                'step_name' => $step->step_name,
            ]
        ]);
    }

    /**
     * Update step untuk jenjang (enable/disable, order)
     */
    public function updateStep(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk mengupdate konfigurasi jenjang ini.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'step_id' => 'required|exists:biodata_steps,id',
            'is_active' => 'boolean',
            'step_order' => 'integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        BiodataJenjangStep::updateOrCreate(
            [
                'jenjang_id' => $jenjangId,
                'step_id' => $request->step_id,
            ],
            [
                'is_active' => $request->has('is_active') ? $request->is_active : true,
                'step_order' => $request->step_order ?? 0,
            ]
        );

        return response()->json(['success' => true, 'message' => 'Step berhasil diupdate']);
    }

    /**
     * Batch update step order untuk jenjang
     */
    public function updateStepsBatch(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk mengupdate konfigurasi jenjang ini.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'steps' => 'required|array',
            'steps.*.step_id' => 'required|exists:biodata_steps,id',
            'steps.*.step_order' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            DB::beginTransaction();

            foreach ($request->steps as $stepData) {
                BiodataJenjangStep::updateOrCreate(
                    [
                        'jenjang_id' => $jenjangId,
                        'step_id' => $stepData['step_id'],
                    ],
                    [
                        'step_order' => $stepData['step_order'],
                    ]
                );
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Urutan step berhasil diupdate'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat update urutan step: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Batch update field order untuk jenjang
     */
    public function updateFieldsBatch(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk mengupdate konfigurasi jenjang ini.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'step_id' => 'required|exists:biodata_steps,id',
            'fields' => 'required|array',
            'fields.*.field_id' => 'required|exists:biodata_field_configs,id',
            'fields.*.field_order' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            DB::beginTransaction();

            // Validasi uniqueness field_name per step
            $fieldNames = [];
            foreach ($request->fields as $fieldData) {
                $field = BiodataFieldConfig::findOrFail($fieldData['field_id']);
                if (isset($fieldNames[$field->field_name])) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Field dengan nama "' . $field->field_name . '" duplikat dalam batch update'
                    ], 422);
                }
                $fieldNames[$field->field_name] = true;
            }

            foreach ($request->fields as $fieldData) {
                $field = BiodataFieldConfig::findOrFail($fieldData['field_id']);

                // Cek apakah field config untuk jenjang ini sudah ada
                $existingField = BiodataFieldConfig::where('jenjang_id', $jenjangId)
                    ->where('step_id', $request->step_id)
                    ->where('field_name', $field->field_name)
                    ->first();

                if ($existingField) {
                    // Jika sudah ada, hanya update field_order saja
                    $existingField->update([
                        'field_order' => $fieldData['field_order']
                    ]);
                } else {
                    // Jika belum ada, create dengan copy semua data dari field asal
                    BiodataFieldConfig::create([
                        'jenjang_id' => $jenjangId,
                        'step_id' => $request->step_id,
                        'field_name' => $field->field_name,
                        'field_label' => $field->field_label,
                        'field_type' => $field->field_type,
                        'is_required' => $field->is_required,
                        'is_visible' => $field->is_visible,
                        'field_order' => $fieldData['field_order'],
                        'validation_rules' => $field->validation_rules,
                        'options' => $field->options,
                        'placeholder' => $field->placeholder,
                        'tooltip' => $field->tooltip,
                    ]);
                }
            }

            DB::commit();

            // Invalidate cache
            $this->invalidateBiodataCache($jenjangId);

            return response()->json([
                'success' => true,
                'message' => 'Urutan field berhasil diupdate'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat update urutan field: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update field config (PUT method)
     */
    public function updateField(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Handle validation_rules dan options yang mungkin dikirim sebagai JSON string atau array
        // Perbaikan: Handle null/empty string untuk clear field
        $validationRules = null;
        $validationRulesDecoded = false;
        $validationRulesShouldClear = false;
        if ($request->has('validation_rules')) {
            $validationRulesInput = $request->validation_rules;
            // Handle null atau empty string untuk clear field
            if ($validationRulesInput === null || $validationRulesInput === '' || $validationRulesInput === 'null') {
                $validationRules = null;
                $validationRulesDecoded = true;
                $validationRulesShouldClear = true;
            } elseif (is_string($validationRulesInput)) {
                $decoded = json_decode($validationRulesInput, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $validationRules = $decoded;
                    $validationRulesDecoded = true;
                }
            } elseif (is_array($validationRulesInput)) {
                $validationRules = $validationRulesInput;
                $validationRulesDecoded = true;
            }
        }

        $options = null;
        $optionsDecoded = false;
        $optionsShouldClear = false;
        if ($request->has('options')) {
            $optionsInput = $request->options;
            // Handle null atau empty string untuk clear field
            if ($optionsInput === null || $optionsInput === '' || $optionsInput === 'null') {
                $options = null;
                $optionsDecoded = true;
                $optionsShouldClear = true;
            } elseif (is_string($optionsInput)) {
                $decoded = json_decode($optionsInput, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $options = $decoded;
                    $optionsDecoded = true;
                }
            } elseif (is_array($optionsInput)) {
                $options = $optionsInput;
                $optionsDecoded = true;
            }
        }

        // Validasi struktur validation_rules jika ada
        if ($validationRulesDecoded && $validationRules !== null && is_array($validationRules)) {
            // Validasi struktur validation_rules
            $allowedRules = ['min', 'max', 'size', 'pattern', 'mimes', 'mime_types', 'max_size', 'multiple'];
            foreach (array_keys($validationRules) as $ruleKey) {
                if (!in_array($ruleKey, $allowedRules)) {
                    return response()->json([
                        'success' => false,
                        'message' => "Validation rule key '{$ruleKey}' tidak valid. Key yang diizinkan: " . implode(', ', $allowedRules)
                    ], 422);
                }
            }
            
            // Validasi nilai untuk beberapa rules
            if (isset($validationRules['pattern']) && !in_array($validationRules['pattern'], ['numeric', 'email'])) {
                return response()->json([
                    'success' => false,
                    'message' => "Pattern '{$validationRules['pattern']}' tidak valid. Pattern yang diizinkan: numeric, email"
                ], 422);
            }
        }

        // Validasi struktur options jika ada
        if ($optionsDecoded && $options !== null) {
            if (!is_array($options)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Options harus berupa array'
                ], 422);
            }
            
            // Untuk select type, options harus array of arrays dengan key 'value' dan 'label'
            if ($request->has('field_type') && $request->field_type === 'select') {
                foreach ($options as $option) {
                    if (!is_array($option) || !isset($option['value']) || !isset($option['label'])) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Options untuk select type harus berupa array dengan key "value" dan "label"'
                        ], 422);
                    }
                }
            }
        }

        // Prepare data untuk validasi
        $validationData = $request->all();
        if ($validationRulesDecoded) {
            $validationData['validation_rules'] = $validationRules;
        }
        if ($optionsDecoded) {
            $validationData['options'] = $options;
        }

        $validator = Validator::make($validationData, [
            'field_id' => 'required|exists:biodata_field_configs,id',
            'field_label' => 'nullable|string|max:255',
            'field_type' => 'nullable|in:text,number,select,date,email,textarea,file,divider,image',
            'is_required' => 'boolean',
            'is_visible' => 'boolean',
            'field_order' => 'nullable|integer|min:0',
            'validation_rules' => 'nullable|array',
            'options' => 'nullable|array',
            'placeholder' => 'nullable|string',
            'tooltip' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $field = BiodataFieldConfig::findOrFail($request->field_id);

        // Validasi field_type change - cek apakah ada data user yang menggunakan field ini
        if ($request->has('field_type') && $request->field_type !== $field->field_type) {
            $step = $field->step;
            $fieldName = $field->field_name;
            
            // Untuk wali fields, cek dengan prefix
            $prefix = '';
            if ($step && in_array($step->step_slug, ['wali1', 'wali2', 'wali3'])) {
                $waliTypeMap = ['wali1' => 'ayah', 'wali2' => 'ibu', 'wali3' => 'wali'];
                $waliType = $waliTypeMap[$step->step_slug] ?? 'wali';
                $prefix = $waliType . '_';
            }
            
            $biodataFieldName = $prefix . $fieldName;
            $hasUserData = UserBiodataField::where('field_name', $biodataFieldName)
                ->orWhere('field_name', $fieldName)
                ->exists();

            if ($hasUserData) {
                // Warning: field type change bisa menyebabkan data tidak valid
                // Tapi kita izinkan dengan warning
                \Illuminate\Support\Facades\Log::warning("Field type changed for field with user data", [
                    'field_id' => $field->id,
                    'field_name' => $fieldName,
                    'old_type' => $field->field_type,
                    'new_type' => $request->field_type
                ]);
            }
        }

        // Prepare update data - hanya update field yang dikirim dan berhasil di-decode
        $updateData = [];

        if ($request->has('field_label')) {
            $updateData['field_label'] = $request->field_label;
        }
        if ($request->has('field_type')) {
            $updateData['field_type'] = $request->field_type;
        }
        if ($request->has('is_required')) {
            $updateData['is_required'] = $request->is_required;
        }
        if ($request->has('is_visible')) {
            $updateData['is_visible'] = $request->is_visible;
        }
        if ($request->has('field_order')) {
            $updateData['field_order'] = $request->field_order;
        }
        // Update validation_rules dan options (termasuk untuk clear field)
        if ($validationRulesDecoded) {
            $updateData['validation_rules'] = $validationRules; // Bisa null untuk clear
        }
        if ($optionsDecoded) {
            $updateData['options'] = $options; // Bisa null untuk clear
        }
        if ($request->has('placeholder')) {
            $updateData['placeholder'] = $request->placeholder;
        }
        if ($request->has('tooltip')) {
            $updateData['tooltip'] = $request->tooltip;
        }

        // Create atau update field config spesifik untuk jenjang ini
        $jenjangField = BiodataFieldConfig::updateOrCreate(
            [
                'jenjang_id' => $jenjangId,
                'step_id' => $field->step_id,
                'field_name' => $field->field_name,
            ],
            $updateData
        );

        // Invalidate cache setelah update
        $this->invalidateBiodataCache($jenjangId);

        return response()->json([
            'success' => true,
            'message' => 'Field berhasil diupdate',
            'field' => $jenjangField
        ]);
    }

    /**
     * Cleanup gambar panduan untuk field type image yang dihapus
     */
    private function cleanupGuideImage(string $imagePath): void
    {
        try {
            // Parse path dari placeholder
            // Format bisa: storage/biodata-guides/guide_xxx.png
            // atau: biodata-guides/guide_xxx.png
            $cleanPath = preg_replace('/^storage\//', '', $imagePath);
            
            // Hanya hapus jika path valid dan ada di storage
            if ($cleanPath && Storage::disk('public')->exists($cleanPath)) {
                Storage::disk('public')->delete($cleanPath);
                \Illuminate\Support\Facades\Log::info("Guide image deleted", [
                    'path' => $cleanPath
                ]);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("Failed to delete guide image", [
                'path' => $imagePath,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Cleanup file untuk field yang dihapus
     */
    private function cleanupFieldFiles(BiodataFieldConfig $field, string $biodataFieldName): void
    {
        try {
            // Get all user biodata fields dengan field name ini
            // Perbaikan: gunakan where closure untuk grouping yang benar
            $userFields = UserBiodataField::where(function($query) use ($biodataFieldName, $field) {
                $query->where('field_name', $biodataFieldName)
                      ->orWhere('field_name', $field->field_name);
            })->get();

            foreach ($userFields as $userField) {
                $fieldValue = $userField->field_value;
                if (empty($fieldValue)) {
                    continue;
                }

                // Parse file paths (bisa JSON array atau single string)
                $files = [];
                if (is_string($fieldValue)) {
                    $decoded = json_decode($fieldValue, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $files = $decoded;
                    } else {
                        $files = [$fieldValue];
                    }
                }

                // Delete files
                foreach ($files as $filePath) {
                    if (!empty($filePath) && \Illuminate\Support\Facades\Storage::disk('public')->exists($filePath)) {
                        try {
                            \Illuminate\Support\Facades\Storage::disk('public')->delete($filePath);
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::warning("Failed to delete file during field cleanup", [
                                'file_path' => $filePath,
                                'field_id' => $field->id,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Field file cleanup failed", [
                'field_id' => $field->id,
                'field_name' => $field->field_name,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Invalidate cache untuk semua user yang memiliki biodata fields
     * Perbaikan: invalidate per-user untuk menghindari masalah dengan wildcard
     */
    private function invalidateBiodataCache(?int $jenjangId = null): void
    {
        // Get unique user IDs yang memiliki biodata fields
        // Perbaikan: optimasi query dan limit untuk menghindari memory issue
        $query = UserBiodataField::distinct('user_id');
        
        if ($jenjangId) {
            // Jika jenjang_id diberikan, filter user berdasarkan jenjang
            $query->join('users', 'user_biodata_fields.user_id', '=', 'users.id')
                  ->where('users.jenjang_id', $jenjangId)
                  ->select('user_biodata_fields.user_id');
        } else {
            $query->select('user_id');
        }

        // Chunk processing untuk menghindari memory issue jika banyak user
        // Perbaikan: chunk() return collection of models, perlu akses property user_id
        $query->chunk(100, function($userFields) {
            foreach ($userFields as $userField) {
                // Chunk return collection of models, akses user_id property
                $userId = $userField->user_id ?? $userField;
                Cache::forget("biodata_fields_user_{$userId}");
                Cache::forget("biodata_fields_{$userId}");
            }
        });

        // Also invalidate general cache
        Cache::forget('users_table_columns');
    }

    /**
     * Copy config dari jenjang lain
     */
    public function copyConfig(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang - only super admin can copy config
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId) {
            // Admin jenjang hanya bisa copy dari jenjang mereka sendiri (tidak bisa copy dari jenjang lain)
            if ($jenjangId != $adminJenjangId) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk mengupdate konfigurasi jenjang ini.'], 403);
            }
            // Admin jenjang tidak bisa copy dari jenjang lain
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk menyalin konfigurasi dari jenjang lain. Hanya Super Admin yang dapat menyalin konfigurasi.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'source_jenjang_id' => 'required|exists:jenjangs,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $sourceJenjangId = $request->source_jenjang_id;

        try {
            DB::beginTransaction();

            // Copy jenjang steps
            $sourceJenjangSteps = BiodataJenjangStep::forJenjang($sourceJenjangId)->get();
            foreach ($sourceJenjangSteps as $sourceStep) {
                BiodataJenjangStep::updateOrCreate(
                    [
                        'jenjang_id' => $jenjangId,
                        'step_id' => $sourceStep->step_id,
                    ],
                    [
                        'step_order' => $sourceStep->step_order,
                        'is_active' => $sourceStep->is_active,
                    ]
                );
            }

            // Copy field configs
            $sourceFieldConfigs = BiodataFieldConfig::forJenjang($sourceJenjangId)
                ->whereNotNull('jenjang_id')
                ->get();

            foreach ($sourceFieldConfigs as $sourceField) {
                BiodataFieldConfig::updateOrCreate(
                    [
                        'jenjang_id' => $jenjangId,
                        'step_id' => $sourceField->step_id,
                        'field_name' => $sourceField->field_name,
                    ],
                    [
                        'field_label' => $sourceField->field_label,
                        'field_type' => $sourceField->field_type,
                        'is_required' => $sourceField->is_required,
                        'is_visible' => $sourceField->is_visible,
                        'validation_rules' => $sourceField->validation_rules,
                        'field_order' => $sourceField->field_order,
                        'options' => $sourceField->options,
                        'placeholder' => $sourceField->placeholder,
                        'tooltip' => $sourceField->tooltip,
                    ]
                );
            }

            DB::commit();

            // Invalidate cache setelah copy
            $this->invalidateBiodataCache($jenjangId);

            return response()->json(['success' => true, 'message' => 'Konfigurasi berhasil disalin']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyalin konfigurasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete field config untuk jenjang tertentu
     */
    public function deleteField(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk menghapus konfigurasi jenjang ini.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'field_id' => 'required|exists:biodata_field_configs,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $field = BiodataFieldConfig::findOrFail($request->field_id);

        // Cek apakah field digunakan oleh user (ada data di user_biodata_fields)
        $fieldName = $field->field_name;
        $step = $field->step;
        
        // Untuk wali fields, cek dengan prefix
        $prefix = '';
        if ($step && in_array($step->step_slug, ['wali1', 'wali2', 'wali3'])) {
            $waliTypeMap = ['wali1' => 'ayah', 'wali2' => 'ibu', 'wali3' => 'wali'];
            $waliType = $waliTypeMap[$step->step_slug] ?? 'wali';
            $prefix = $waliType . '_';
        }
        
        $biodataFieldName = $prefix . $fieldName;
        // Perbaikan: gunakan where closure untuk grouping yang benar
        $hasUserData = UserBiodataField::where(function($query) use ($biodataFieldName, $fieldName) {
            $query->where('field_name', $biodataFieldName)
                  ->orWhere('field_name', $fieldName);
        })->exists();

        if ($hasUserData) {
            return response()->json([
                'success' => false,
                'message' => 'Field tidak dapat dihapus karena sudah digunakan oleh user. Silakan nonaktifkan field dengan mengubah is_visible menjadi false.'
            ], 422);
        }

        // Hanya hapus jika field ini spesifik untuk jenjang ini (bukan default)
        if ($field->jenjang_id == $jenjangId) {
            // Cleanup file jika field type adalah file
            if ($field->field_type === 'file') {
                $this->cleanupFieldFiles($field, $biodataFieldName);
            }
            
            // Cleanup gambar panduan jika field type adalah image
            if ($field->field_type === 'image' && $field->placeholder) {
                $this->cleanupGuideImage($field->placeholder);
            }
            
            $field->delete();
            
            // Invalidate cache
            $this->invalidateBiodataCache($jenjangId);
            
            return response()->json(['success' => true, 'message' => 'Field berhasil dihapus']);
        } else {
            // Jika field default, hapus konfigurasi spesifik jenjang jika ada
            $jenjangField = BiodataFieldConfig::where('jenjang_id', $jenjangId)
                ->where('step_id', $field->step_id)
                ->where('field_name', $field->field_name)
                ->first();

            if ($jenjangField) {
                // Cleanup file jika field type adalah file
                if ($jenjangField->field_type === 'file') {
                    $this->cleanupFieldFiles($jenjangField, $biodataFieldName);
                }
                
                // Cleanup gambar panduan jika field type adalah image
                if ($jenjangField->field_type === 'image' && $jenjangField->placeholder) {
                    $this->cleanupGuideImage($jenjangField->placeholder);
                }
                
                $jenjangField->delete();
                
                // Invalidate cache
                $this->invalidateBiodataCache($jenjangId);
                
                return response()->json(['success' => true, 'message' => 'Konfigurasi field untuk jenjang ini berhasil dihapus']);
            }

            return response()->json(['success' => false, 'message' => 'Field default tidak dapat dihapus. Hanya konfigurasi spesifik jenjang yang dapat dihapus.']);
        }
    }

    /**
     * Store step baru
     */
    public function storeStep(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang - only super admin can create new steps
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk membuat step baru. Hanya Super Admin yang dapat membuat step baru.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'step_slug' => 'required|string|max:50|unique:biodata_steps,step_slug',
            'step_name' => 'required|string|max:255',
            'step_description' => 'nullable|string',
            'step_category' => 'required|in:santri,wali',
            'step_order' => 'nullable|integer|min:0',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $step = BiodataStep::create([
            'step_slug' => $request->step_slug,
            'step_name' => $request->step_name,
            'step_description' => $request->step_description,
            'step_category' => $request->step_category,
            'step_order' => $request->step_order ?? 0,
            'is_default' => $request->is_default ?? false,
            'is_active' => $request->is_active ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Step berhasil ditambahkan',
            'step' => $step
        ]);
    }

    /**
     * Store field baru
     */
    public function storeField(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk menambahkan field ke jenjang ini.'], 403);
        }

        // Field name dan field label tidak wajib untuk divider dan image
        $fieldNameRules = 'required|string|max:100|regex:/^[a-z0-9_]+$/';
        $fieldLabelRules = 'required|string|max:255';
        if ($request->field_type === 'divider' || $request->field_type === 'image') {
            $fieldNameRules = 'nullable|string|max:100|regex:/^[a-z0-9_]+$/';
            $fieldLabelRules = 'nullable|string|max:255';
        }

        $validator = Validator::make($request->all(), [
            'step_id' => 'required|exists:biodata_steps,id',
            'field_name' => $fieldNameRules,
            'field_label' => $fieldLabelRules,
            'field_type' => 'required|in:text,number,select,date,email,textarea,file,divider,image',
            'is_required' => 'boolean',
            'is_visible' => 'boolean',
            'field_order' => 'nullable|integer|min:0',
            'validation_rules' => 'nullable|array',
            'options' => 'nullable|array',
            'placeholder' => 'nullable|string',
            'tooltip' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        // Auto-generate field_name untuk divider dan image jika kosong
        $fieldName = $request->field_name;
        if (($request->field_type === 'divider' || $request->field_type === 'image') && empty($fieldName)) {
            // Generate unique field name
            $baseName = $request->field_type === 'divider' ? 'divider_' : 'image_';
            $baseName .= $request->step_id;
            $counter = 1;
            do {
                $fieldName = $baseName . '_' . $counter;
                $existingField = BiodataFieldConfig::where('jenjang_id', $jenjangId)
                    ->where('step_id', $request->step_id)
                    ->where('field_name', $fieldName)
                    ->first();
                $counter++;
            } while ($existingField && $counter < 1000);
        }

        // Check if field already exists for this step and jenjang (termasuk default)
        $existingField = BiodataFieldConfig::where('step_id', $request->step_id)
            ->where('field_name', $fieldName)
            ->where(function($query) use ($jenjangId) {
                $query->where('jenjang_id', $jenjangId)
                      ->orWhereNull('jenjang_id');
            })
            ->first();

        if ($existingField) {
            return response()->json(['success' => false, 'message' => 'Field dengan nama ini sudah ada untuk step ini'], 422);
        }

        // Auto-adjust field_order jika duplikat
        $fieldOrder = $request->field_order ?? 0;
        $maxOrder = BiodataFieldConfig::where('step_id', $request->step_id)
            ->where(function($query) use ($jenjangId) {
                $query->where('jenjang_id', $jenjangId)
                      ->orWhereNull('jenjang_id');
            })
            ->max('field_order') ?? 0;
        
        // Jika field_order sudah digunakan, gunakan max + 1
        $existingOrder = BiodataFieldConfig::where('step_id', $request->step_id)
            ->where('field_order', $fieldOrder)
            ->where(function($query) use ($jenjangId) {
                $query->where('jenjang_id', $jenjangId)
                      ->orWhereNull('jenjang_id');
            })
            ->exists();
        
        if ($existingOrder && $fieldOrder <= $maxOrder) {
            $fieldOrder = $maxOrder + 1;
        }

        // Handle validation_rules dan options yang mungkin dikirim sebagai JSON string atau array
        $validationRules = null;
        if ($request->has('validation_rules')) {
            $validationRulesInput = $request->validation_rules;
            if (is_string($validationRulesInput) && !empty($validationRulesInput)) {
                $decoded = json_decode($validationRulesInput, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $validationRules = $decoded;
                } else {
                    $validationRules = $validationRulesInput; // Fallback ke string jika decode gagal
                }
            } elseif (is_array($validationRulesInput)) {
                $validationRules = $validationRulesInput;
            }
        }

        $options = null;
        if ($request->has('options')) {
            $optionsInput = $request->options;
            if (is_string($optionsInput) && !empty($optionsInput)) {
                $decoded = json_decode($optionsInput, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $options = $decoded;
                } else {
                    $options = $optionsInput; // Fallback ke string jika decode gagal
                }
            } elseif (is_array($optionsInput)) {
                $options = $optionsInput;
            }
        }

        $field = BiodataFieldConfig::create([
            'jenjang_id' => $jenjangId,
            'step_id' => $request->step_id,
            'field_name' => $fieldName,
            'field_label' => $request->field_label ?? (($request->field_type === 'divider' || $request->field_type === 'image') ? '' : null),
            'field_type' => $request->field_type,
            'is_required' => $request->is_required ?? false,
            'is_visible' => $request->is_visible ?? true,
            'field_order' => $fieldOrder,
            'validation_rules' => $validationRules,
            'options' => $options,
            'placeholder' => $request->placeholder,
            'tooltip' => $request->tooltip,
        ]);

        // Invalidate cache
        $this->invalidateBiodataCache($jenjangId);

        return response()->json([
            'success' => true,
            'message' => 'Field berhasil ditambahkan',
            'field' => $field
        ]);
    }

    /**
     * Duplicate field config
     */
    public function duplicateField(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki akses untuk menduplikasi field ke jenjang ini.'], 403);
        }

        // Field name dan field label tidak wajib untuk divider dan image
        $fieldNameRules = 'required|string|max:100|regex:/^[a-z0-9_]+$/';
        $fieldLabelRules = 'required|string|max:255';
        if ($request->field_type === 'divider' || $request->field_type === 'image') {
            $fieldNameRules = 'nullable|string|max:100|regex:/^[a-z0-9_]+$/';
            $fieldLabelRules = 'nullable|string|max:255';
        }

        $validator = Validator::make($request->all(), [
            'field_id' => 'required|exists:biodata_field_configs,id',
            'step_id' => 'required|exists:biodata_steps,id',
            'new_field_name' => $fieldNameRules,
            'new_field_label' => $fieldLabelRules,
            'field_type' => 'required|in:text,number,select,date,email,textarea,file,divider,image',
            'is_required' => 'boolean',
            'is_visible' => 'boolean',
            'field_order' => 'nullable|integer|min:0',
            'validation_rules' => 'nullable|array',
            'options' => 'nullable|array',
            'placeholder' => 'nullable|string',
            'tooltip' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        // Auto-generate field_name untuk divider dan image jika kosong
        $fieldName = $request->new_field_name;
        if (($request->field_type === 'divider' || $request->field_type === 'image') && empty($fieldName)) {
            // Generate unique field name
            $baseName = $request->field_type === 'divider' ? 'divider_' : 'image_';
            $baseName .= $request->step_id;
            $counter = 1;
            do {
                $fieldName = $baseName . '_' . $counter;
                $existingField = BiodataFieldConfig::where('jenjang_id', $jenjangId)
                    ->where('step_id', $request->step_id)
                    ->where('field_name', $fieldName)
                    ->first();
                $counter++;
            } while ($existingField && $counter < 1000);
        }

        // Check if new field name already exists for this step (termasuk default)
        $existingField = BiodataFieldConfig::where('step_id', $request->step_id)
            ->where('field_name', $fieldName)
            ->where(function($query) use ($jenjangId) {
                $query->where('jenjang_id', $jenjangId)
                      ->orWhereNull('jenjang_id');
            })
            ->first();

        if ($existingField) {
            return response()->json(['success' => false, 'message' => 'Field dengan nama "' . $fieldName . '" sudah ada untuk step ini'], 422);
        }

        // Get original field untuk copy semua atribut
        $originalField = BiodataFieldConfig::findOrFail($request->field_id);

        // Handle validation_rules dan options yang mungkin dikirim sebagai JSON string atau array
        $validationRules = $request->validation_rules ?? $originalField->validation_rules;
        if (is_string($validationRules) && !empty($validationRules)) {
            $decoded = json_decode($validationRules, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $validationRules = $decoded;
            }
        }

        $options = $request->options ?? $originalField->options;
        if (is_string($options) && !empty($options)) {
            $decoded = json_decode($options, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $options = $decoded;
            }
        }

        // Create new field dengan data yang sama kecuali field_name dan field_label
        $field = BiodataFieldConfig::create([
            'jenjang_id' => $jenjangId,
            'step_id' => $request->step_id,
            'field_name' => $fieldName,
            'field_label' => $request->new_field_label ?? (($request->field_type === 'divider' || $request->field_type === 'image') ? '' : null),
            'field_type' => $request->field_type,
            'is_required' => $request->is_required ?? $originalField->is_required,
            'is_visible' => $request->is_visible ?? $originalField->is_visible,
            'field_order' => $request->field_order ?? ($originalField->field_order + 1),
            'validation_rules' => $validationRules,
            'options' => $options,
            'placeholder' => $request->placeholder ?? $originalField->placeholder,
            'tooltip' => $request->tooltip ?? $originalField->tooltip,
        ]);

        // Invalidate cache
        $this->invalidateBiodataCache($jenjangId);

        return response()->json([
            'success' => true,
            'message' => 'Field berhasil diduplikasi',
            'field' => $field
        ]);
    }

    /**
     * Upload image untuk field tipe image (panduan)
     */
    public function uploadGuideImage(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Admin jenjang bisa upload guide image (tidak perlu filter karena tidak terkait jenjang spesifik)

        $validator = Validator::make($request->all(), [
            'image' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $file = $request->file('image');
            $directory = 'biodata-guides';
            $filename = 'guide_' . Str::random(8) . '_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('public/' . $directory, $filename);

            // Return public path (storage/...)
            $publicPath = 'storage/' . $directory . '/' . $filename;

            return response()->json([
                'success' => true,
                'message' => 'Gambar berhasil diupload',
                'path' => $publicPath
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Upload guide image failed', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupload gambar: ' . $e->getMessage()
            ], 500);
        }
    }
}
