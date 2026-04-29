<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BayaJenis extends Model
{
    use HasFactory;
    protected $guarded = ['id', 'created_at', 'updated_at'];

    function biayaItem(): BelongsTo
    {
        return $this->belongsTo(BayaItem::class, 'biaya_item_id');
    }

    function jenjang(): BelongsTo
    {
        return $this->belongsTo(Jenjang::class, 'jenjang_id');
    }

    function ageGroupConfig(): BelongsTo
    {
        return $this->belongsTo(AgeGroupConfig::class, 'age_group_config_id');
    }

    function studentKategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'student_kategori_id');
    }
}
