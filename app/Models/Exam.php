<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use HasFactory;
    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function examOption(): HasMany
    {
        return $this->hasMany(ExamOption::class)->select(['id', 'exam_id', 'option', 'is_answer']);
    }
}
