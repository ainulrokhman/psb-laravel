<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProfileStep;
use App\Models\ProfileFieldConfig;
use App\Models\ProfileJenjangStep;
use App\Models\Jenjang;
use App\Services\ProfileConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Controller untuk mengelola konfigurasi form profile
 */
class ProfileConfigController extends Controller
{
    private ProfileConfigService $configService;

    public function __construct(ProfileConfigService $configService)
    {
        $this->configService = $configService;
    }

    /**
     * Index - Tampilkan daftar jenjang untuk konfigurasi profile
     */
    public function index()
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        $jenjangs = Jenjang::with('jenjangKategori')->orderBy('jenjang')->get();

        return view('admin.profile-config.index', [
            'page_title' => 'Konfigurasi Profile',
            'jenjangs' => $jenjangs,
        ]);
    }

    /**
     * Show - Tampilkan konfigurasi step untuk jenjang tertentu
     */
    public function show($jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return redirect('/')->with('error', 'Akses ditolak');
        }

        $jenjang = Jenjang::with('jenjangKategori')->findOrFail($jenjangId);
        $steps = ProfileStep::active()
            ->orderBy('step_order')
            ->get();

        // Get steps untuk jenjang ini
        $jenjangSteps = ProfileJenjangStep::forJenjang($jenjangId)
            ->with('step')
            ->ordered()
            ->get();

        // Get field configs untuk jenjang ini
        $fieldConfigs = ProfileFieldConfig::forJenjang($jenjangId)
            ->with('step')
            ->ordered()
            ->get()
            ->groupBy('step_id');

        return view('admin.profile-config.show', [
            'page_title' => 'Konfigurasi Profile - ' . $jenjang->jenjang,
            'jenjang' => $jenjang,
            'steps' => $steps,
            'jenjangSteps' => $jenjangSteps,
            'fieldConfigs' => $fieldConfigs,
        ]);
    }

    /**
     * Store field config
     */
    public function storeField(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        // Field name dan field label tidak wajib untuk divider dan image
        $fieldNameRules = 'required|string|max:100|regex:/^[a-z0-9_]+$/';
        $fieldLabelRules = 'required|string|max:255';
        if ($request->field_type === 'divider' || $request->field_type === 'image') {
            $fieldNameRules = 'nullable|string|max:100|regex:/^[a-z0-9_]+$/';
            $fieldLabelRules = 'nullable|string|max:255';
        }

        $validator = Validator::make($request->all(), [
            'step_id' => 'required|exists:profile_steps,id',
            'field_name' => $fieldNameRules,
            'field_label' => $fieldLabelRules,
            'field_type' => 'required|in:text,number,select,date,email,textarea,file,divider,image',
            'is_required' => 'boolean',
            'is_visible' => 'boolean',
            'field_order' => 'nullable|integer|min:0',
            'validation_rules' => 'nullable|array',
            'options' => 'nullable|array',
            'placeholder' => 'nullable|string|max:255',
            'tooltip' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $stepId = $request->step_id;

        // Auto-generate field_name untuk divider dan image jika kosong
        $fieldName = $request->field_name;
        if (($request->field_type === 'divider' || $request->field_type === 'image') && empty($fieldName)) {
            // Generate unique field name
            $baseName = $request->field_type === 'divider' ? 'divider_' : 'image_';
            $baseName .= $stepId;
            $counter = 1;
            do {
                $fieldName = $baseName . '_' . $counter;
                $existingField = ProfileFieldConfig::where('jenjang_id', $jenjangId)
                    ->where('step_id', $stepId)
                    ->where('field_name', $fieldName)
                    ->first();
                $counter++;
            } while ($existingField && $counter < 1000);
        }

        // Check if field already exists for this step and jenjang (termasuk default)
        $existingField = ProfileFieldConfig::where('step_id', $stepId)
            ->where('field_name', $fieldName)
            ->where(function ($query) use ($jenjangId) {
                $query->where('jenjang_id', $jenjangId)
                    ->orWhereNull('jenjang_id');
            })
            ->first();

        if ($existingField) {
            return response()->json(['success' => false, 'message' => 'Field dengan nama ini sudah ada untuk step ini'], 422);
        }

        // Auto-adjust field_order jika duplikat
        $fieldOrder = $request->field_order ?? 0;
        $maxOrder = ProfileFieldConfig::where('step_id', $stepId)
            ->where(function ($query) use ($jenjangId) {
                $query->where('jenjang_id', $jenjangId)
                    ->orWhereNull('jenjang_id');
            })
            ->max('field_order') ?? 0;

        // Jika field_order sudah digunakan, gunakan max + 1
        $existingOrder = ProfileFieldConfig::where('step_id', $stepId)
            ->where('field_order', $fieldOrder)
            ->where(function ($query) use ($jenjangId) {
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

        try {
            $fieldConfig = ProfileFieldConfig::create([
                'jenjang_id' => $jenjangId,
                'step_id' => $stepId,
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

            return response()->json([
                'success' => true,
                'message' => 'Field berhasil ditambahkan',
                'field' => $fieldConfig
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update field config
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
            'field_id' => 'required|exists:profile_field_configs,id',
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
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $field = ProfileFieldConfig::findOrFail($request->field_id);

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

        try {
            $field->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'Field berhasil diperbarui',
                'field' => $field
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete field config
     */
    public function deleteField(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $validator = Validator::make($request->all(), [
            'field_id' => 'required|exists:profile_field_configs,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $field = ProfileFieldConfig::findOrFail($request->field_id);
            $field->delete();

            return response()->json([
                'success' => true,
                'message' => 'Field berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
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

        // Field name dan field label tidak wajib untuk divider dan image
        $fieldNameRules = 'required|string|max:100|regex:/^[a-z0-9_]+$/';
        $fieldLabelRules = 'required|string|max:255';
        if ($request->field_type === 'divider' || $request->field_type === 'image') {
            $fieldNameRules = 'nullable|string|max:100|regex:/^[a-z0-9_]+$/';
            $fieldLabelRules = 'nullable|string|max:255';
        }

        $validator = Validator::make($request->all(), [
            'field_id' => 'required|exists:profile_field_configs,id',
            'step_id' => 'required|exists:profile_steps,id',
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
                $existingField = ProfileFieldConfig::where('jenjang_id', $jenjangId)
                    ->where('step_id', $request->step_id)
                    ->where('field_name', $fieldName)
                    ->first();
                $counter++;
            } while ($existingField && $counter < 1000);
        }

        // Check if new field name already exists for this step (termasuk default)
        $existingField = ProfileFieldConfig::where('step_id', $request->step_id)
            ->where('field_name', $fieldName)
            ->where(function ($query) use ($jenjangId) {
                $query->where('jenjang_id', $jenjangId)
                    ->orWhereNull('jenjang_id');
            })
            ->first();

        if ($existingField) {
            return response()->json(['success' => false, 'message' => 'Field dengan nama "' . $fieldName . '" sudah ada untuk step ini'], 422);
        }

        // Get original field untuk copy semua atribut
        $originalField = ProfileFieldConfig::findOrFail($request->field_id);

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
        $field = ProfileFieldConfig::create([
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

        return response()->json([
            'success' => true,
            'message' => 'Field berhasil diduplikasi',
            'field' => $field
        ]);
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

        $validator = Validator::make($request->all(), [
            'step_id' => 'required|exists:profile_steps,id',
            'fields' => 'required|array',
            'fields.*.field_id' => 'required|exists:profile_field_configs,id',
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
                $field = ProfileFieldConfig::findOrFail($fieldData['field_id']);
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
                $field = ProfileFieldConfig::findOrFail($fieldData['field_id']);

                // Cek apakah field config untuk jenjang ini sudah ada
                $existingField = ProfileFieldConfig::where('jenjang_id', $jenjangId)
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
                    ProfileFieldConfig::create([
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
     * Upload image untuk field tipe image (panduan)
     */
    public function uploadGuideImage(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $validator = Validator::make($request->all(), [
            'image' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $file = $request->file('image');
            $directory = 'profile-guides';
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
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupload gambar: ' . $e->getMessage()
            ], 500);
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

        $validator = Validator::make($request->all(), [
            'step_slug' => 'required|string|max:50|unique:profile_steps,step_slug',
            'step_name' => 'required|string|max:255',
            'step_description' => 'nullable|string',
            'step_order' => 'nullable|integer|min:0',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $step = ProfileStep::create([
            'step_slug' => $request->step_slug,
            'step_name' => $request->step_name,
            'step_description' => $request->step_description,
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
     * Update step per jenjang (untuk is_active dan step_order)
     */
    public function updateStep(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $validator = Validator::make($request->all(), [
            'step_id' => 'required|exists:profile_steps,id',
            'is_active' => 'boolean',
            'step_order' => 'integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        \App\Models\ProfileJenjangStep::updateOrCreate(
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
     * Update step global (step_name, step_description, step_order, is_active, is_default)
     */
    public function updateStepGlobal(Request $request)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $validator = Validator::make($request->all(), [
            'step_id' => 'required|exists:profile_steps,id',
            'step_name' => 'required|string|max:255',
            'step_description' => 'nullable|string',
            'step_order' => 'nullable|integer|min:0',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $step = ProfileStep::findOrFail($request->step_id);

        $step->update([
            'step_name' => $request->step_name,
            'step_description' => $request->step_description,
            'step_order' => $request->step_order ?? $step->step_order,
            'is_default' => $request->has('is_default') ? $request->is_default : $step->is_default,
            'is_active' => $request->has('is_active') ? $request->is_active : $step->is_active,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Step berhasil diupdate',
            'step' => $step
        ]);
    }

    /**
     * Delete step
     */
    public function deleteStep($stepId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $step = ProfileStep::findOrFail($stepId);

        // Check if step has field configs
        $hasFields = $step->fieldConfigs()->exists();
        if ($hasFields) {
            return response()->json([
                'success' => false,
                'message' => 'Step tidak dapat dihapus karena masih memiliki field konfigurasi. Hapus semua field terlebih dahulu.'
            ], 422);
        }

        $step->delete();

        return response()->json([
            'success' => true,
            'message' => 'Step berhasil dihapus'
        ]);
    }

    /**
     * Batch update step order per jenjang
     */
    public function updateStepsBatch(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $validator = Validator::make($request->all(), [
            'steps' => 'required|array',
            'steps.*.step_id' => 'required|exists:profile_steps,id',
            'steps.*.step_order' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            DB::beginTransaction();

            foreach ($request->steps as $stepData) {
                ProfileJenjangStep::updateOrCreate(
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
     * Copy config dari jenjang lain
     */
    public function copyConfig(Request $request, $jenjangId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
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
            $sourceJenjangSteps = ProfileJenjangStep::forJenjang($sourceJenjangId)->get();
            foreach ($sourceJenjangSteps as $sourceStep) {
                ProfileJenjangStep::updateOrCreate(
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
            $sourceFieldConfigs = ProfileFieldConfig::forJenjang($sourceJenjangId)
                ->whereNotNull('jenjang_id')
                ->get();

            foreach ($sourceFieldConfigs as $sourceField) {
                ProfileFieldConfig::updateOrCreate(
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
                        'field_order' => $sourceField->field_order,
                        'validation_rules' => $sourceField->validation_rules,
                        'options' => $sourceField->options,
                        'placeholder' => $sourceField->placeholder,
                        'tooltip' => $sourceField->tooltip,
                    ]
                );
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Konfigurasi berhasil disalin'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyalin konfigurasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get fields untuk step tertentu
     */
    public function getFields($jenjangId, $stepId)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $jenjang = Jenjang::findOrFail($jenjangId);
        $step = ProfileStep::findOrFail($stepId);

        // Get fields untuk jenjang ini
        $allFields = ProfileFieldConfig::forJenjang($jenjangId)
            ->where('step_id', $stepId)
            ->ordered()
            ->get();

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
     * Get field options template
     */
    public function getFieldTemplate($fieldType)
    {
        $currentUser = Session::get('user');
        if (!$currentUser || $currentUser->role->name !== 'Administrator') {
            return response()->json(['success' => false, 'message' => 'Akses ditolak'], 403);
        }

        $template = '';

        switch ($fieldType) {
            case 'select':
                $template = json_encode([
                    ['value' => 'option1', 'label' => 'Pilihan 1'],
                    ['value' => 'option2', 'label' => 'Pilihan 2'],
                ], JSON_PRETTY_PRINT);
                break;
            case 'text':
                $template = json_encode([
                    'min' => 5,
                    'max' => 100
                ], JSON_PRETTY_PRINT);
                break;
            case 'number':
                $template = json_encode([
                    'min' => 0,
                    'max' => 100
                ], JSON_PRETTY_PRINT);
                break;
            case 'textarea':
                $template = json_encode([
                    'max' => 500
                ], JSON_PRETTY_PRINT);
                break;
        }

        return response()->json([
            'success' => true,
            'template' => $template
        ]);
    }
}
