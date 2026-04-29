<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentSeleksiStatus extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'jenjang_id', 'status'];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function jenjang()
    {
        return $this->belongsTo(Jenjang::class);
    }
}
