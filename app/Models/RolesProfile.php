<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RolesProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'role_ids',
        'permissions',
        'settings',
        'description',
        'is_active',
        'sort_order'
    ];

    protected $casts = [
        'role_ids' => 'array',
        'permissions' => 'array',
        'settings' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer'
    ];

    /**
     * Get roles associated with this profile
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_profile_relations', 'roles_profile_id', 'role_id');
    }

    /**
     * Get users with this profile
     */
    public function users()
    {
        return $this->hasMany(User::class, 'roles_profile_id');
    }

    /**
     * Check if profile has specific role
     */
    public function hasRole(int $roleId): bool
    {
        return in_array($roleId, $this->role_ids ?? []);
    }

    /**
     * Check if profile has specific permission
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions ?? []);
    }

    /**
     * Get setting value
     */
    public function getSetting(string $key, $default = null)
    {
        return data_get($this->settings, $key, $default);
    }

    /**
     * Set setting value
     */
    public function setSetting(string $key, $value): void
    {
        $settings = $this->settings ?? [];
        data_set($settings, $key, $value);
        $this->settings = $settings;
    }

    /**
     * Scope for active profiles
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for ordering
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Get profile by slug
     */
    public static function getBySlug(string $slug): ?self
    {
        return self::where('slug', $slug)->first();
    }

    /**
     * Get profiles by role ID
     */
    public static function getByRoleId(int $roleId)
    {
        return self::whereJsonContains('role_ids', $roleId);
    }

    /**
     * Create or update profile with role IDs
     */
    public static function createOrUpdate(array $data, array $roleIds = []): self
    {
        $profile = self::updateOrCreate(
            ['slug' => $data['slug']],
            array_merge($data, ['role_ids' => $roleIds])
        );

        return $profile;
    }
}
