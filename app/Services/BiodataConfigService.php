<?php

namespace App\Services;

use App\Models\BiodataStep;
use App\Models\BiodataJenjangStep;
use App\Models\BiodataFieldConfig;
use Illuminate\Support\Collection;

/**
 * Service untuk mengelola konfigurasi form biodata per jenjang
 */
class BiodataConfigService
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
            $jenjangSteps = BiodataJenjangStep::forJenjang($jenjangId)
                ->active()
                ->with('step')
                ->get()
                ->pluck('step')
                ->filter(function($step) use ($category) {
                    if (!$step) return false;
                    if ($category && $step->step_category !== $category) return false;
                    return $step->is_active;
                });

            // Jika ada config spesifik, gunakan itu
            if ($jenjangSteps->isNotEmpty()) {
                // Sort by step_order dari biodata_jenjang_steps
                return $jenjangSteps->sortBy(function($step) use ($jenjangId) {
                    $jenjangStep = BiodataJenjangStep::forJenjang($jenjangId)
                        ->where('step_id', $step->id)
                        ->first();
                    return $jenjangStep ? $jenjangStep->step_order : $step->step_order;
                })->values();
            }
        }

        // Fallback: gunakan step default
        $query = BiodataStep::default()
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
    public function getVisibleSteps(?int $jenjangId, ?string $category = null): Collection
    {
        $steps = $this->getStepsForJenjang($jenjangId, $category);

        // Filter steps yang memiliki visible fields
        return $steps->filter(function($step) use ($jenjangId) {
            $fields = $this->getFieldsForStep($jenjangId, $step->step_slug);
            return $fields->where('is_visible', true)->count() > 0;
        });
    }

    /**
     * Get fields untuk step tertentu
     *
     * @param int|null $jenjangId
     * @param string $stepSlug
     * @return Collection
     */
    public function getFieldsForStep(?int $jenjangId, string $stepSlug): Collection
    {
        // Get step by slug
        $step = BiodataStep::where('step_slug', $stepSlug)->first();

        if (!$step) {
            return collect([]);
        }

        // Cek apakah step ini aktif untuk jenjang ini
        if ($jenjangId) {
            $jenjangStep = BiodataJenjangStep::forJenjang($jenjangId)
                ->where('step_id', $step->id)
                ->active()
                ->first();

            // Jika step tidak aktif untuk jenjang ini dan bukan default, return empty
            if (!$jenjangStep && !$step->is_default) {
                return collect([]);
            }
        } elseif (!$step->is_default) {
            return collect([]);
        }

        // Get field configs untuk jenjang dan step
        // Priority: config spesifik jenjang > config default
        $query = BiodataFieldConfig::where('step_id', $step->id)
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

        // Sort semua field berdasarkan field_order setelah merge
        return $mergedFields->sortBy('field_order')->values();
    }

    /**
     * Build validation rule dari field config
     *
     * @param BiodataFieldConfig $field
     * @return string
     */
    public function buildValidationRule(BiodataFieldConfig $field): string
    {
        $rules = [];

        // Parse validation_rules (bisa array atau JSON string)
        $validationRules = [];
        if ($field->validation_rules) {
            if (is_string($field->validation_rules)) {
                $validationRules = json_decode($field->validation_rules, true) ?? [];
            } elseif (is_array($field->validation_rules)) {
                $validationRules = $field->validation_rules;
            }
        }

        // Divider type tidak perlu validasi
        if ($field->field_type === 'divider') {
            return 'nullable';
        }

        // Add required rule
        if ($field->is_required) {
            $rules[] = 'required';
        } else {
            // For optional fields, use nullable
            $rules[] = 'nullable';
        }

        // Add type-specific rules
        switch ($field->field_type) {
            case 'number':
                $rules[] = 'numeric';
                if (isset($validationRules['min'])) {
                    $rules[] = 'min:' . $validationRules['min'];
                }
                if (isset($validationRules['max'])) {
                    $rules[] = 'max:' . $validationRules['max'];
                }
                break;
            case 'email':
                $rules[] = 'email';
                if (isset($validationRules['min'])) {
                    $rules[] = 'min:' . $validationRules['min'];
                }
                if (isset($validationRules['max'])) {
                    $rules[] = 'max:' . $validationRules['max'];
                }
                break;
            case 'date':
                $rules[] = 'date';
                break;
            case 'textarea':
                if (isset($validationRules['min'])) {
                    $rules[] = 'min:' . $validationRules['min'];
                }
                if (isset($validationRules['max'])) {
                    $rules[] = 'max:' . $validationRules['max'];
                }
                break;
            case 'image':
                // Image panduan tidak memerlukan input user, jadikan optional
                return implode('|', ['nullable']);
            case 'file':
                // File validation: nullable|file|mimes|max
                // If not required, use nullable, otherwise required
                if (!$field->is_required) {
                    // Remove nullable if already added, add it before file
                    $rules = array_filter($rules, function($rule) {
                        return $rule !== 'nullable';
                    });
                    $rules = array_values($rules);
                    array_unshift($rules, 'nullable');
                }
                
                // Check if multiple upload is enabled (handle both boolean true and string "true")
                $isMultiple = isset($validationRules['multiple']) && (
                    $validationRules['multiple'] === true || 
                    $validationRules['multiple'] === 'true' || 
                    $validationRules['multiple'] === 1 || 
                    $validationRules['multiple'] === '1'
                );
                
                if ($isMultiple) {
                    // For multiple files, only return array validation
                    // Item validation will be handled separately in controller
                    $rules[] = 'array';
                    $rules[] = 'min:1'; // At least 1 file if required
                } else {
                    $rules[] = 'file';
                    
                    // Add file-specific validation rules for single file
                    if (isset($validationRules['mimes'])) {
                        $rules[] = 'mimes:' . $validationRules['mimes'];
                    } elseif (isset($validationRules['mime_types'])) {
                        $rules[] = 'mimes:' . $validationRules['mime_types'];
                    } else {
                        // Default allowed file types
                        $rules[] = 'mimes:pdf,jpg,jpeg,png,gif,doc,docx';
                    }
                    
                    if (isset($validationRules['max_size'])) {
                        $rules[] = 'max:' . $validationRules['max_size'];
                    } else {
                        // Default max size: 5MB
                        $rules[] = 'max:5120';
                    }
                }
                break;
            case 'text':
            default:
                // Check if pattern is numeric - if so, use digits/regex instead of min/max/size
                $isNumericPattern = isset($validationRules['pattern']) && $validationRules['pattern'] === 'numeric';
                $useDigits = false;
                $digitsValue = null;
                
                if ($isNumericPattern) {
                    // Untuk field text dengan pattern numeric, gunakan digits atau regex
                    // Jika ada size, gunakan digits dengan size tersebut
                    if (isset($validationRules['size'])) {
                        $useDigits = true;
                        $digitsValue = $validationRules['size'];
                    } elseif (isset($validationRules['min']) && isset($validationRules['max']) && 
                              $validationRules['min'] === $validationRules['max']) {
                        // Jika min dan max sama, gunakan digits
                        $useDigits = true;
                        $digitsValue = $validationRules['min'];
                    }
                }
                
                // Add min/max/size rules only if not using digits
                if (!$useDigits) {
                    if (isset($validationRules['min'])) {
                        $rules[] = 'min:' . $validationRules['min'];
                    }
                    if (isset($validationRules['max'])) {
                        $rules[] = 'max:' . $validationRules['max'];
                    }
                    if (isset($validationRules['size'])) {
                        $rules[] = 'size:' . $validationRules['size'];
                    }
                }
                
                // Add pattern rules
                if (isset($validationRules['pattern'])) {
                    if ($validationRules['pattern'] === 'numeric') {
                        if ($useDigits && $digitsValue !== null) {
                            // Use digits rule
                            $rules[] = 'digits:' . $digitsValue;
                        } else {
                            // Default: gunakan regex untuk memastikan hanya angka
                            $min = $validationRules['min'] ?? 1;
                            $max = $validationRules['max'] ?? 255;
                            $rules[] = 'regex:/^[0-9]{' . $min . ',' . $max . '}$/';
                        }
                    } elseif ($validationRules['pattern'] === 'email') {
                        $rules[] = 'email';
                    }
                }
                break;
        }

        return implode('|', $rules);
    }

    /**
     * Get validation rules untuk step tertentu
     *
     * @param int|null $jenjangId
     * @param string $stepSlug
     * @return array
     */
    public function getValidationRules(?int $jenjangId, string $stepSlug): array
    {
        $fields = $this->getFieldsForStep($jenjangId, $stepSlug);
        $rules = [];
        $messages = [];

        foreach ($fields as $field) {
            if ($field->is_visible && $field->is_required) {
                $rules[$field->field_name] = $this->buildValidationRule($field);
                $messages[$field->field_name . '.required'] = $field->field_label . ' wajib diisi';
            }
        }

        return [
            'rules' => $rules,
            'messages' => $messages,
        ];
    }

    /**
     * Get next step untuk redirect
     * Hanya mengembalikan next step dalam kategori yang sama
     *
     * @param int|null $jenjangId
     * @param string $currentStepSlug
     * @return BiodataStep|null
     */
    public function getNextStep(?int $jenjangId, string $currentStepSlug): ?BiodataStep
    {
        // Get current step untuk mendapatkan kategori
        $currentStep = BiodataStep::where('step_slug', $currentStepSlug)->first();
        if (!$currentStep) {
            return null;
        }

        // Get steps dalam kategori yang sama
        $steps = $this->getVisibleSteps($jenjangId, $currentStep->step_category);
        $currentIndex = $steps->search(function($step) use ($currentStepSlug) {
            return $step->step_slug === $currentStepSlug;
        });

        if ($currentIndex !== false && isset($steps[$currentIndex + 1])) {
            return $steps[$currentIndex + 1];
        }

        return null;
    }

    /**
     * Get all fields untuk user (visible dan hidden)
     * Digunakan untuk admin view
     *
     * @param int|null $jenjangId
     * @return Collection
     */
    public function getAllFieldsForUser(?int $jenjangId): Collection
    {
        $steps = $this->getStepsForJenjang($jenjangId);
        $allFields = collect();

        foreach ($steps as $step) {
            $fields = $this->getFieldsForStep($jenjangId, $step->step_slug);
            $allFields = $allFields->merge($fields);
        }

        return $allFields;
    }
}

