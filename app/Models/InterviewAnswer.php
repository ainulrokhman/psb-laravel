<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InterviewAnswer extends Model
{
    use HasFactory;
    
    protected $guarded = ['id', 'created_at', 'updated_at'];
    
    /**
     * Relationship ke question
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(InterviewQuestion::class, 'interview_question_id');
    }
    
    /**
     * Relationship ke user
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    
    /**
     * Relationship ke selected option (untuk multiple choice)
     */
    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(InterviewOption::class, 'selected_option_id');
    }
    
    /**
     * Scope untuk filter by user
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }
    
    /**
     * Scope untuk filter by filled_by
     */
    public function scopeFilledBy($query, $filledBy)
    {
        return $query->where('filled_by', $filledBy);
    }
}
