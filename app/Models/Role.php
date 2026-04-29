<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    /**
     * Role constants
     */
    const ADMINISTRATOR = 'Administrator';
    const SANTRI = 'Santri';
    const STAFF = 'Staff';

    /**
     * Get role by name
     */
    public static function getByName(string $name): ?self
    {
        return self::where('name', $name)->first();
    }

    /**
     * Get role ID by name
     */
    public static function getIdByName(string $name): ?int
    {
        $role = self::getByName($name);
        return $role ? $role->id : null;
    }
}
