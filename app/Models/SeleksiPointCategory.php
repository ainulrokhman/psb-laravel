<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeleksiPointCategory extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function jenjang()
    {
        return $this->belongsTo(Jenjang::class);
    }

    public function rules()
    {
        return $this->hasMany(SeleksiPointRule::class, 'category_id');
    }

    public function studentPoints()
    {
        return $this->hasMany(StudentSeleksiPoint::class, 'category_id');
    }
}
