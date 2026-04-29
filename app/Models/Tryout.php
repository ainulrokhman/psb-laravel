<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tryout extends Model
{
    use HasFactory;
    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function exam(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class, 'item_id');
    }
}
