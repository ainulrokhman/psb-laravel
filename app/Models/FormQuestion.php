<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormQuestion extends Model
{
    use HasFactory;
    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function formOption(): HasMany
    {
        return $this->hasMany(FormOption::class)->select(['id', 'form_question_id', 'option']);
    }

    public function formAnswer(): HasMany
    {
        return $this->hasMany(FormAnswer::class)->select(['id', 'form_question_id', 'user_id', 'answer']);
    }
}
