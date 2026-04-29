<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UangPangkal extends Model
{
    protected $table = 'uang_pangkal';
    protected $guarded = ['id', 'created_at', 'updated_at'];
    use HasFactory;
}
