<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentReadinessTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'jenjang_id',
        'template_path',
        'original_filename',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the jenjang that owns this template
     */
    public function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class);
    }

    /**
     * Get template URL
     */
    public function getTemplateUrl(): ?string
    {
        return $this->template_path ? asset('storage/' . $this->template_path) : null;
    }

    /**
     * Get full storage path
     */
    public function getFullPath(): ?string
    {
        return $this->template_path ? storage_path('app/public/' . $this->template_path) : null;
    }

    /**
     * Check if template file exists
     */
    public function fileExists(): bool
    {
        if (!$this->template_path) {
            return false;
        }
        return \Illuminate\Support\Facades\Storage::disk('public')->exists($this->template_path);
    }

    /**
     * Scope for active templates
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}


