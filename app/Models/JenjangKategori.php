<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenjangKategori extends Model
{
    use HasFactory;
    protected $guarded = ['id', 'created_at', 'updated_at'];

    function jenjang(): HasMany
    {
        return $this->hasMany(Jenjang::class, 'jenjang_kategori_id');
    }

    /**
     * Scope a query to only include active jenjang kategori.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
