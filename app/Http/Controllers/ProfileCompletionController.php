<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ProfileStep;
use App\Models\UserProfileField;
use App\Services\ProfileConfigService;
use App\Helpers\ProgressHelper;
use App\Traits\UserTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProfileCompletionController extends Controller
{
    use UserTrait;

    private ProfileConfigService $configService;

    public function __construct(ProfileConfigService $configService)
    {
        $this->configService = $configService;
    }

    /**
     * Display profile completion form
     */
    public function index(Request $request, string $stepSlug = null)
    {
        $user = $this->getCurrentUserForProfile();
        if (!$user) {
            return redirect('/login')->with('error', 'Please login first.');
        }

        // Eager load profile fields and jenjang
        $user->load('profileFields', 'jenjang');

        // Check if profile completion is active for this jenjang
        if (!$user->jenjang || !$user->jenjang->profile_active) {
            return redirect('/profile')->with('error', 'Fitur Lengkapi Profile tidak tersedia untuk jenjang Anda.');
        }

        $jenjangId = $user->jenjang_id;

        // Get all visible steps
        $steps = $this->configService->getVisibleStepsForJenjang($jenjangId);

        if ($steps->isEmpty()) {
            return redirect('/profile')->with('error', 'Tidak ada step profile yang tersedia.');
        }

        // If no step specified, redirect to first step
        if (!$stepSlug) {
            return redirect()->route('profile.complete', ['stepSlug' => $steps->first()->step_slug]);
        }

        // Find the requested step
        $currentStep = $steps->firstWhere('step_slug', $stepSlug);
        if (!$currentStep) {
            return redirect()->route('profile.complete', ['stepSlug' => $steps->first()->step_slug])
                ->with('error', 'Step tidak ditemukan.');
        }

        // Get field configurations for this step (hanya yang visible)
        $fields = $this->configService->getFieldsForStep($jenjangId, $stepSlug)
            ->where('is_visible', true);

        // Calculate progress
        $totalSteps = $steps->count();
        $currentStepIndex = $steps->search(function ($step) use ($stepSlug) {
            return $step->step_slug === $stepSlug;
        }) + 1;

        $stepProgress = round(($currentStepIndex / $totalSteps) * 100);

        // Check if step is completed
        $isStepCompleted = $this->isStepCompleted($user->id, $currentStep->id, $fields);

        return view('profile.complete', [
            'user' => $user,
            'steps' => $steps,
            'currentStep' => $currentStep,
            'fields' => $fields,
            'stepProgress' => $stepProgress,
            'currentStepIndex' => $currentStepIndex,
            'totalSteps' => $totalSteps,
            'isStepCompleted' => $isStepCompleted,
            'page_title' => 'Lengkapi Profile - ' . $currentStep->step_name
        ]);
    }

    /**
     * Store profile data for a step
     */
    public function store(Request $request, string $stepSlug)
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sesi tidak valid. Silakan login ulang.'
            ], 401);
        }

        // Load jenjang relationship
        $user->load('jenjang');

        // Check if profile completion is active for this jenjang
        if (!$user->jenjang || !$user->jenjang->profile_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Fitur Lengkapi Profile tidak tersedia untuk jenjang Anda.'
            ], 403);
        }

        $jenjangId = $user->jenjang_id;

        // Get step
        $step = ProfileStep::where('step_slug', $stepSlug)->first();
        if (!$step) {
            return response()->json([
                'status' => 'error',
                'message' => 'Step tidak ditemukan.'
            ], 404);
        }

        // Get field configurations (hanya yang visible)
        $fields = $this->configService->getFieldsForStep($jenjangId, $stepSlug)
            ->where('is_visible', true);

        // Check if skip required validation is requested
        $skipRequiredValidation = $request->has('skip_required_validation') && 
                                  ($request->skip_required_validation === '1' || 
                                   $request->skip_required_validation === true ||
                                   $request->skip_required_validation === 'true');

        // Build validation rules
        $rules = [];
        $messages = [];

        foreach ($fields as $field) {
            $fieldName = $field->field_name;
            // Parse validation_rules (can be array or JSON string)
            $validationRules = is_array($field->validation_rules) 
                ? $field->validation_rules 
                : json_decode($field->validation_rules ?? '{}', true);

            // Check if multiple upload is enabled
            $isMultiple = isset($validationRules['multiple']) && (
                $validationRules['multiple'] === true ||
                $validationRules['multiple'] === 'true' ||
                $validationRules['multiple'] === 1 ||
                $validationRules['multiple'] === '1'
            );
            $fileFieldName = $isMultiple ? $field->field_name . '[]' : $field->field_name;

            // Special handling untuk multiple files
            if ($field->field_type === 'file' && $isMultiple) {
                // Array validation
                $arrayRule = [];
                if ($field->is_required && !$skipRequiredValidation) {
                    $arrayRule[] = 'required';
                } else {
                    $arrayRule[] = 'nullable';
                }
                $arrayRule[] = 'array';
                if ($field->is_required && !$skipRequiredValidation) {
                    $arrayRule[] = 'min:1';
                }

                // Item validation
                $itemRule = ['file'];
                if (isset($validationRules['mimes'])) {
                    $itemRule[] = 'mimes:' . $validationRules['mimes'];
                } elseif (isset($validationRules['mime_types'])) {
                    $itemRule[] = 'mimes:' . $validationRules['mime_types'];
                } else {
                    $itemRule[] = 'mimes:pdf,jpg,jpeg,png,gif,doc,docx';
                }

                if (isset($validationRules['max_size'])) {
                    $itemRule[] = 'max:' . $validationRules['max_size'];
                }
                // No default max_size - only use from validation_rules

                $rules[$field->field_name] = implode('|', $arrayRule);
                $rules[$field->field_name . '.*'] = implode('|', $itemRule);
            } else {
                // Build validation rule, but skip required if flag is set
                $ruleString = $this->configService->buildValidationRule($field);
                
                // If skip required validation, replace 'required' with 'nullable'
                if ($skipRequiredValidation && $field->is_required) {
                    $ruleString = str_replace('required', 'nullable', $ruleString);
                    // Also remove min:1 for arrays if it was added for required fields
                    if ($field->field_type === 'file') {
                        $ruleString = preg_replace('/min:1\|?/', '', $ruleString);
                        $ruleString = preg_replace('/\|min:1/', '', $ruleString);
                    }
                }
                
                $rules[$fieldName] = $ruleString;
            }

            // Add custom messages
            $customMessages = $this->configService->getValidationMessages($field);
            $messages = array_merge($messages, $customMessages);
        }

        // Validate request
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Process each field (hanya yang visible)
            $filePaths = []; // Store file paths untuk save setelah transaction

            foreach ($fields as $field) {
                $fieldName = $field->field_name;
                $validationRules = $field->validation_rules ?? [];

                // Check if multiple upload is enabled
                $isMultiple = isset($validationRules['multiple']) && (
                    $validationRules['multiple'] === true ||
                    $validationRules['multiple'] === 'true' ||
                    $validationRules['multiple'] === 1 ||
                    $validationRules['multiple'] === '1'
                );
                $fileFieldName = $isMultiple ? $field->field_name . '[]' : $field->field_name;

                // Handle file uploads
                if ($field->field_type === 'file') {
                    // Check if new files are uploaded
                    $hasNewFile = $request->hasFile($fieldName) || $request->hasFile($fileFieldName);
                    
                    if ($hasNewFile) {
                        // There are new files to upload
                        if ($isMultiple) {
                            // Handle multiple file upload
                            $files = $request->file($fileFieldName);
                            if (!$files) {
                                $files = $request->file($fieldName);
                            }
                            if (!is_array($files)) {
                                $files = [$files];
                            }

                            // Get existing files (if any)
                            $existingValue = $user->getProfileField($fieldName);
                            $existingFiles = [];
                            if ($existingValue) {
                                $decoded = json_decode($existingValue, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                    $existingFiles = $decoded;
                                } else {
                                    $existingFiles = [$existingValue];
                                }
                            }

                            // Store file paths untuk save setelah transaction
                            $filePaths[$fieldName] = [
                                'files' => $files,
                                'directory' => 'profile/' . $user->id,
                                'existingFiles' => $existingFiles,
                                'isMultiple' => true
                            ];
                        } else {
                            // Handle single file upload
                            $file = $request->file($fieldName);
                            $fileName = time() . '_' . $fieldName . '_' . $user->id . '.' . $file->getClientOriginalExtension();
                            $filePath = 'profile/' . $user->id . '/';

                            // Delete old file if exists
                            $oldValue = $user->getProfileField($fieldName);
                            if ($oldValue && Storage::disk('public')->exists($oldValue)) {
                                Storage::disk('public')->delete($oldValue);
                            }

                            // Store file path untuk save setelah transaction
                            $filePaths[$fieldName] = [
                                'file' => $file,
                                'directory' => $filePath,
                                'filename' => $fileName,
                                'path' => $filePath . $fileName,
                                'isMultiple' => false
                            ];
                        }
                    } else {
                        // No new files uploaded - check if existing data exists
                        $existingValue = $user->getProfileField($fieldName);
                        
                        // If existing data exists, skip update (keep existing data)
                        // Only update if there's no existing data and field is not required
                        if (!$existingValue && !$field->is_required) {
                            // No existing data and field is optional - can be null
                            UserProfileField::updateOrCreate(
                                [
                                    'user_id' => $user->id,
                                    'field_name' => $fieldName,
                                ],
                                [
                                    'field_value' => null,
                                    'field_type' => 'file',
                                ]
                            );
                        }
                        // If existing data exists, do nothing (keep existing data)
                    }
                } else {
                    // Non-file fields
                    $fieldValue = $request->input($fieldName);

                    // Save or update profile field
                    UserProfileField::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'field_name' => $fieldName,
                        ],
                        [
                            'field_value' => $fieldValue,
                            'field_type' => $field->field_type,
                        ]
                    );
                }
            }

            // Save files setelah transaction sukses
            foreach ($filePaths as $fieldName => $fileData) {
                try {
                    if ($fileData['isMultiple']) {
                        // Handle multiple file upload
                        $uploadedPaths = [];
                        $existingFiles = $fileData['existingFiles'] ?? [];

                        foreach ($fileData['files'] as $file) {
                            // Generate unique filename
                            $filename = $fieldName . '_' . $user->id . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $path = $fileData['directory'] . '/' . $filename;

                            // Store file
                            $file->storeAs('public/' . $fileData['directory'], $filename);
                            $uploadedPaths[] = $path;
                        }

                        // Merge with existing files (keep existing files)
                        $allFiles = array_merge($existingFiles, $uploadedPaths);
                        $allFiles = array_filter($allFiles); // Remove empty values
                        $allFiles = array_values($allFiles); // Re-index

                        // Save as JSON array
                        $fieldValue = json_encode($allFiles);
                    } else {
                        // Handle single file upload
                        $fileData['file']->storeAs('public/' . $fileData['directory'], $fileData['filename']);
                        $fieldValue = $fileData['path'];
                    }

                    // Save or update profile field
                    UserProfileField::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'field_name' => $fieldName,
                        ],
                        [
                            'field_value' => $fieldValue,
                            'field_type' => 'file',
                        ]
                    );
                } catch (\Exception $e) {
                    Log::error('File upload error', [
                        'user_id' => $user->id,
                        'field_name' => $fieldName,
                        'error' => $e->getMessage()
                    ]);
                    throw $e;
                }
            }

            DB::commit();

            // Check if all steps are completed
            $allSteps = $this->configService->getVisibleStepsForJenjang($jenjangId);
            $isProfileCompleted = $this->isProfileCompleted($user->id, $jenjangId);

            return response()->json([
                'status' => 'success',
                'message' => 'Data profile berhasil disimpan.',
                'is_profile_completed' => $isProfileCompleted,
                'next_step' => $this->getNextStepSlug($allSteps, $stepSlug)
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Profile completion error', [
                'user_id' => $user->id,
                'step_slug' => $stepSlug,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi.'
            ], 500);
        }
    }

    /**
     * Check if a step is completed for a user
     */
    private function isStepCompleted(int $userId, int $stepId, $fields): bool
    {
        // Hanya cek field yang visible dan required
        $requiredFields = $fields->where('is_visible', true)
            ->where('is_required', true)
            ->pluck('field_name');

        if ($requiredFields->isEmpty()) {
            return true;
        }

        $completedFields = UserProfileField::where('user_id', $userId)
            ->whereIn('field_name', $requiredFields)
            ->whereNotNull('field_value')
            ->where('field_value', '!=', '')
            ->pluck('field_name');

        return $completedFields->count() === $requiredFields->count();
    }

    /**
     * Check if profile is completed for a user
     */
    private function isProfileCompleted(int $userId, ?int $jenjangId): bool
    {
        $steps = $this->configService->getVisibleStepsForJenjang($jenjangId);

        foreach ($steps as $step) {
            $fields = $this->configService->getFieldsForStep($jenjangId, $step->step_slug);
            if (!$this->isStepCompleted($userId, $step->id, $fields)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get next step slug
     */
    private function getNextStepSlug($steps, string $currentStepSlug): ?string
    {
        $currentIndex = $steps->search(function ($step) use ($currentStepSlug) {
            return $step->step_slug === $currentStepSlug;
        });

        if ($currentIndex === false || $currentIndex >= $steps->count() - 1) {
            return null;
        }

        return $steps[$currentIndex + 1]->step_slug;
    }

    /**
     * Delete file dari profile field
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteFile(Request $request)
    {
        $user = $this->getCurrentUser();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid. Silakan login ulang.'
            ], 401);
        }

        $fieldName = $request->input('field_name');
        $filePath = $request->input('file_path');

        if (!$fieldName || !$filePath) {
            return response()->json([
                'success' => false,
                'message' => 'Field name dan file path harus diisi'
            ], 422);
        }

        try {
            // Get current value
            $currentValue = $user->getProfileField($fieldName);

            if (!$currentValue) {
                return response()->json([
                    'success' => false,
                    'message' => 'File tidak ditemukan'
                ], 404);
            }

            // Parse current value (could be JSON array or single string)
            $files = [];
            if (is_string($currentValue)) {
                $decoded = json_decode($currentValue, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $files = $decoded;
                } else {
                    $files = [$currentValue];
                }
            } elseif (is_array($currentValue)) {
                $files = $currentValue;
            }

            // Remove file from array
            $files = array_filter($files, function ($path) use ($filePath) {
                return $path !== $filePath;
            });
            $files = array_values($files); // Re-index

            // Delete file from storage
            if (Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }

            // Update database
            $newValue = null;
            if (count($files) > 0) {
                if (count($files) === 1) {
                    // Single file, save as string
                    $newValue = $files[0];
                } else {
                    // Multiple files, save as JSON array
                    $newValue = json_encode($files);
                }
            }

            DB::beginTransaction();
            try {
                UserProfileField::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'field_name' => $fieldName,
                    ],
                    [
                        'field_value' => $newValue,
                        'field_type' => 'file',
                    ]
                );
                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'File berhasil dihapus',
                    'remaining_files' => $files
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            Log::error("Delete file failed: " . $e->getMessage(), [
                'user_id' => $user->id,
                'field_name' => $fieldName,
                'file_path' => $filePath
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus file: ' . $e->getMessage()
            ], 500);
        }
    }
}
