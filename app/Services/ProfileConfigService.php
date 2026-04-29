<?php

namespace App\Services;

use App\Models\ProfileStep;
use App\Models\ProfileJenjangStep;
use App\Models\ProfileFieldConfig;
use Illuminate\Support\Collection;

/**
 * Service untuk mengelola konfigurasi form profile per jenjang
 */
class ProfileConfigService
{
    /**
     * Get steps untuk jenjang tertentu
     * Jika jenjang punya config spesifik, gunakan itu
     * Jika tidak, gunakan step default
     *
     * @param int|null $jenjangId
     * @param string|null $category
     * @return Collection
     */
    public function getStepsForJenjang(?int $jenjangId, ?string $category = null): Collection
    {
        // Cek apakah jenjang punya config step spesifik
        if ($jenjangId) {
            $jenjangSteps = ProfileJenjangStep::forJenjang($jenjangId)
                ->active()
                ->with('step')
                ->get()
                ->pluck('step')
                ->filter(function ($step) {
                    if (!$step) return false;
                    return $step->is_active;
                });

            // Jika ada config spesifik, gunakan itu
            if ($jenjangSteps->isNotEmpty()) {
                // Sort by step_order dari profile_jenjang_steps
                return $jenjangSteps->sortBy(function ($step) use ($jenjangId) {
                    $jenjangStep = ProfileJenjangStep::forJenjang($jenjangId)
                        ->where('step_id', $step->id)
                        ->first();
                    return $jenjangStep ? $jenjangStep->step_order : $step->step_order;
                })->values();
            }
        }

        // Fallback: gunakan step default
        $query = ProfileStep::default()
            ->active();

        if ($category) {
            $query->byCategory($category);
        }

        return $query->ordered()->get();
    }

    /**
     * Get visible steps untuk jenjang (hanya step yang punya visible fields)
     *
     * @param int|null $jenjangId
     * @param string|null $category
     * @return Collection
     */
    public function getVisibleStepsForJenjang(?int $jenjangId, ?string $category = null): Collection
    {
        $steps = $this->getStepsForJenjang($jenjangId, $category);

        return $steps->filter(function ($step) use ($jenjangId) {
            $fields = $this->getFieldsForStep($jenjangId, $step->step_slug);
            return $fields->where('is_visible', true)->isNotEmpty();
        })->values();
    }

    /**
     * Get field configs untuk step tertentu
     *
     * @param int|null $jenjangId
     * @param string $stepSlug
     * @return Collection
     */
    public function getFieldsForStep(?int $jenjangId, string $stepSlug): Collection
    {
        // Get step by slug
        $step = ProfileStep::where('step_slug', $stepSlug)->first();

        if (!$step) {
            return collect([]);
        }

        // Cek apakah step ini aktif untuk jenjang ini
        if ($jenjangId) {
            $jenjangStep = ProfileJenjangStep::forJenjang($jenjangId)
                ->where('step_id', $step->id)
                ->first();

            // Jika ada config jenjang spesifik, gunakan is_active dari config tersebut
            if ($jenjangStep) {
                if (!$jenjangStep->is_active) {
                    return collect([]);
                }
            } else {
                // Jika tidak ada config jenjang spesifik, cek is_active dari step default
                if (!$step->is_active || !$step->is_default) {
                    return collect([]);
                }
            }
        } else {
            // Jika tidak ada jenjangId, cek is_active dari step
            if (!$step->is_active) {
                return collect([]);
            }
        }

        // Get field configs untuk jenjang dan step
        // Priority: config spesifik jenjang > config default
        $query = ProfileFieldConfig::where('step_id', $step->id)
            ->forJenjang($jenjangId)
            ->ordered();

        $fields = $query->get();

        // Merge: config spesifik override default
        $mergedFields = collect();
        $processedFields = [];

        // First, add jenjang-specific configs
        if ($jenjangId) {
            foreach ($fields->where('jenjang_id', $jenjangId) as $field) {
                $mergedFields->push($field);
                $processedFields[] = $field->field_name;
            }
        }

        // Then, add default configs that don't have jenjang-specific config
        foreach ($fields->whereNull('jenjang_id') as $field) {
            if (!in_array($field->field_name, $processedFields)) {
                $mergedFields->push($field);
            }
        }

        // Filter hanya field yang visible dan sort berdasarkan field_order setelah merge
        return $mergedFields->where('is_visible', true)
            ->sortBy('field_order')
            ->values();
    }

    /**
     * Build validation rule dari field config
     *
     * @param ProfileFieldConfig $field
     * @return string
     */
    public function buildValidationRule(ProfileFieldConfig $field): string
    {
        $rules = [];

        // Required rule
        if ($field->is_required) {
            $rules[] = 'required';
        } else {
            $rules[] = 'nullable';
        }

        // Type-specific rules
        switch ($field->field_type) {
            case 'email':
                $rules[] = 'email';
                break;
            case 'number':
                $rules[] = 'numeric';
                break;
            case 'date':
                $rules[] = 'date';
                break;
            case 'file':
                // Check if multiple upload is enabled
                $validationRules = is_array($field->validation_rules) ? $field->validation_rules : json_decode($field->validation_rules, true);
                $isMultiple = isset($validationRules['multiple']) && (
                    $validationRules['multiple'] === true ||
                    $validationRules['multiple'] === 'true' ||
                    $validationRules['multiple'] === 1 ||
                    $validationRules['multiple'] === '1'
                );

                if ($isMultiple) {
                    // For multiple files, return array validation
                    // Item validation will be handled separately in controller
                    $rules[] = 'array';
                    if ($field->is_required) {
                        $rules[] = 'min:1';
                    }
                } else {
                    $rules[] = 'file';
                    // max_size will be added from validation_rules if defined
                }
                break;
        }

        // Custom validation rules dari JSON
        if ($field->validation_rules) {
            $customRules = is_array($field->validation_rules) ? $field->validation_rules : json_decode($field->validation_rules, true);

            if (is_array($customRules)) {
                foreach ($customRules as $rule => $value) {
                    switch ($rule) {
                        case 'min':
                            if ($field->field_type === 'number') {
                                $rules[] = "min:{$value}";
                            } elseif ($field->field_type === 'text' || $field->field_type === 'textarea') {
                                $rules[] = "min:{$value}";
                            }
                            break;
                        case 'max':
                            if ($field->field_type === 'number') {
                                $rules[] = "max:{$value}";
                            } elseif ($field->field_type === 'text' || $field->field_type === 'textarea') {
                                $rules[] = "max:{$value}";
                            }
                            break;
                        case 'pattern':
                            $rules[] = "regex:/{$value}/";
                            break;
                        case 'mimes':
                        case 'mime_types':
                            // Add mimes validation for file type
                            if ($field->field_type === 'file') {
                                $rules[] = "mimes:{$value}";
                            }
                            break;
                        case 'max_size':
                            // Add max file size validation (in KB, convert to Laravel validation)
                            if ($field->field_type === 'file') {
                                $rules[] = "max:{$value}";
                            }
                            break;
                    }
                }
            }
        }

        return implode('|', $rules);
    }

    /**
     * Get validation messages untuk field
     *
     * @param ProfileFieldConfig $field
     * @return array
     */
    public function getValidationMessages(ProfileFieldConfig $field): array
    {
        $messages = [];

        $fieldName = $field->field_name;
        $fieldLabel = $field->field_label ?: $field->field_name;

        // Check if multiple upload is enabled (for file type)
        $isMultiple = false;
        if ($field->field_type === 'file' && $field->validation_rules) {
            $validationRules = is_array($field->validation_rules) ? $field->validation_rules : json_decode($field->validation_rules, true);
            $isMultiple = isset($validationRules['multiple']) && (
                $validationRules['multiple'] === true ||
                $validationRules['multiple'] === 'true' ||
                $validationRules['multiple'] === 1 ||
                $validationRules['multiple'] === '1'
            );
        }

        if ($field->is_required) {
            $messages["{$fieldName}.required"] = "{$fieldLabel} wajib diisi.";
        }

        // Type-specific messages
        switch ($field->field_type) {
            case 'email':
                $messages["{$fieldName}.email"] = "{$fieldLabel} harus berupa email yang valid.";
                break;
            case 'number':
                $messages["{$fieldName}.numeric"] = "{$fieldLabel} harus berupa angka.";
                break;
            case 'date':
                $messages["{$fieldName}.date"] = "{$fieldLabel} harus berupa tanggal yang valid.";
                break;
            case 'file':
                if ($isMultiple) {
                    $messages["{$fieldName}.array"] = "{$fieldLabel} harus berupa array file.";
                    $messages["{$fieldName}.min"] = "{$fieldLabel} minimal harus ada 1 file.";
                    $messages["{$fieldName}.*.file"] = "File pada {$fieldLabel} harus berupa file yang valid.";
                    // max_size message will be added from validation_rules if defined
                } else {
                    $messages["{$fieldName}.file"] = "{$fieldLabel} harus berupa file.";
                    // max_size message will be added from validation_rules if defined
                }
                break;
        }

        // Custom validation messages
        if ($field->validation_rules) {
            $customRules = is_array($field->validation_rules) ? $field->validation_rules : json_decode($field->validation_rules, true);

            if (is_array($customRules)) {
                foreach ($customRules as $rule => $value) {
                    switch ($rule) {
                        case 'min':
                            if ($field->field_type === 'number') {
                                $messages["{$fieldName}.min"] = "{$fieldLabel} minimal {$value}.";
                            } elseif ($field->field_type === 'text' || $field->field_type === 'textarea') {
                                $messages["{$fieldName}.min"] = "{$fieldLabel} minimal {$value} karakter.";
                            }
                            break;
                        case 'max':
                            if ($field->field_type === 'number') {
                                $messages["{$fieldName}.max"] = "{$fieldLabel} maksimal {$value}.";
                            } elseif ($field->field_type === 'text' || $field->field_type === 'textarea') {
                                $messages["{$fieldName}.max"] = "{$fieldLabel} maksimal {$value} karakter.";
                            }
                            break;
                        case 'pattern':
                            $messages["{$fieldName}.regex"] = "{$fieldLabel} format tidak valid.";
                            break;
                        case 'max_size':
                            // Add max_size validation message for file type
                            if ($field->field_type === 'file') {
                                $maxSizeMB = $value / 1024; // Convert KB to MB
                                $maxSizeFormatted = $maxSizeMB < 1
                                    ? number_format($maxSizeMB, 1) . 'MB'
                                    : number_format($maxSizeMB, 0) . 'MB';

                                if ($isMultiple) {
                                    $messages["{$fieldName}.*.max"] = "File pada {$fieldLabel} tidak boleh lebih dari {$maxSizeFormatted}.";
                                } else {
                                    $messages["{$fieldName}.max"] = "{$fieldLabel} tidak boleh lebih dari {$maxSizeFormatted}.";
                                }
                            }
                            break;
                    }
                }
            }
        }

        return $messages;
    }
}
