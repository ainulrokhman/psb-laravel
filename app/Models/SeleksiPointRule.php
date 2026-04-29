<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeleksiPointRule extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'is_default_else' => 'boolean',
        'point' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(SeleksiPointCategory::class, 'category_id');
    }
}
