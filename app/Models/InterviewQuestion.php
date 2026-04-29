<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InterviewQuestion extends Model
{
    use HasFactory;

    /**
     * Question type constants
     */
    const TYPE_TEXT = 'text';
    const TYPE_TEXTAREA = 'textarea';
    const TYPE_RADIO = 'radio';
    const TYPE_CHECKBOX = 'checkbox';

    /**
     * Available question types
     */
    const TYPES = [
        self::TYPE_TEXT,
        self::TYPE_TEXTAREA,
        self::TYPE_RADIO,
        self::TYPE_CHECKBOX,
    ];

    /**
     * Question types with options
     */
    const TYPES_WITH_OPTIONS = [
        self::TYPE_RADIO,
        self::TYPE_CHECKBOX,
    ];

    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'multiple_answers' => 'boolean',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Relationship ke jenjang
     */
    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }

    /**
     * Relationship ke options (untuk radio & checkbox)
     */
    public function options(): HasMany
    {
        return $this->hasMany(InterviewOption::class)->orderBy('order');
    }

    /**
     * Relationship ke answers
     */
    public function answers(): HasMany
    {
        return $this->hasMany(InterviewAnswer::class);
    }

    /**
     * Scope untuk active questions
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope untuk inactive questions
     */
    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Scope untuk filter by jenjang
     */
    public function scopeByJenjang($query, $jenjangId)
    {
        return $query->where('jenjang_id', $jenjangId);
    }

    /**
     * Scope untuk ordering
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order', 'asc')->orderBy('id', 'asc');
    }

    /**
     * Scope untuk filter by question type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('question_type', $type);
    }

    /**
     * Scope untuk questions yang memiliki options (radio & checkbox)
     */
    public function scopeWithOptionsType($query)
    {
        return $query->whereIn('question_type', self::TYPES_WITH_OPTIONS);
    }

    /**
     * Scope untuk questions yang tidak memiliki options (text & textarea)
     */
    public function scopeWithoutOptionsType($query)
    {
        return $query->whereNotIn('question_type', self::TYPES_WITH_OPTIONS);
    }

    /**
     * Check if question has options
     */
    public function hasOptions(): bool
    {
        return in_array($this->question_type, self::TYPES_WITH_OPTIONS);
    }

    /**
     * Check if question is text type
     */
    public function isText(): bool
    {
        return $this->question_type === self::TYPE_TEXT;
    }

    /**
     * Check if question is textarea type
     */
    public function isTextarea(): bool
    {
        return $this->question_type === self::TYPE_TEXTAREA;
    }

    /**
     * Check if question is radio type
     */
    public function isRadio(): bool
    {
        return $this->question_type === self::TYPE_RADIO;
    }

    /**
     * Check if question is checkbox type
     */
    public function isCheckbox(): bool
    {
        return $this->question_type === self::TYPE_CHECKBOX;
    }

    /**
     * Get question type label
     */
    public function getTypeLabel(): string
    {
        return match ($this->question_type) {
            self::TYPE_TEXT => 'Isian Singkat',
            self::TYPE_TEXTAREA => 'Uraian',
            self::TYPE_RADIO => 'Pilih Satu',
            self::TYPE_CHECKBOX => 'Pilih Banyak',
            default => 'Unknown',
        };
    }

    /**
     * Get question type badge class
     */
    public function getTypeBadgeClass(): string
    {
        return match ($this->question_type) {
            self::TYPE_TEXT => 'badge-light-primary',
            self::TYPE_TEXTAREA => 'badge-light-info',
            self::TYPE_RADIO => 'badge-light-success',
            self::TYPE_CHECKBOX => 'badge-light-warning',
            default => 'badge-light-secondary',
        };
    }

    /**
     * Get question type icon
     */
    public function getTypeIcon(): string
    {
        return match ($this->question_type) {
            self::TYPE_TEXT => 'ki-text',
            self::TYPE_TEXTAREA => 'ki-pencil',
            self::TYPE_RADIO => 'ki-questionnaire-tablet',
            self::TYPE_CHECKBOX => 'ki-row-horizontal',
            default => 'ki-question',
        };
    }

    /**
     * Get correct options for this question
     */
    public function correctOptions()
    {
        return $this->options()->where('is_correct', true);
    }

    /**
     * Get the next order number for this jenjang
     */
    public static function getNextOrder($jenjangId): int
    {
        $maxOrder = self::where('jenjang_id', $jenjangId)->max('order');
        return $maxOrder !== null ? $maxOrder + 1 : 0;
    }
}
