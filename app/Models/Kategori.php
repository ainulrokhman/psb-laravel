<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    use HasFactory;

    protected $fillable = [
        'kategori',
        'enabled'
    ];

    /**
     * Get the users for the kategori.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
