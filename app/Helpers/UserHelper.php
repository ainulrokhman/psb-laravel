<?php

namespace App\Helpers;

use App\Models\User;
use Illuminate\Support\Facades\Session;

class UserHelper
{
    /**
     * Get current authenticated user from session
     * 
     * @param array $with Relationships to load
     * @return User|null
     */
    public static function getCurrentUser(array $with = []): ?User
    {
        $sessionUser = Session::get('user');
        if (!$sessionUser) {
            return null;
        }

        // Use session user ID instead of phone to get exact user
        $query = User::where('id', $sessionUser->id);

        if (!empty($with)) {
            $query->with($with);
        }

        return $query->first();
    }

    /**
     * Get current authenticated user with common relationships
     * 
     * @return User|null
     */
    public static function getCurrentUserWithRelations(): ?User
    {
        return self::getCurrentUser(['kategori', 'jenjang', 'role']);
    }

    /**
     * Get current authenticated user for profile operations
     * 
     * @return User|null
     */
    public static function getCurrentUserForProfile(): ?User
    {
        return self::getCurrentUser(['kategori', 'jenjang']);
    }

    /**
     * Get current authenticated user for financial operations
     * 
     * @return User|null
     */
    public static function getCurrentUserForFinance(): ?User
    {
        return self::getCurrentUser(['kategori', 'jenjang.jenjangKategori']);
    }

    /**
     * Check if user is authenticated and redirect if not
     * 
     * @return User|null
     */
    public static function requireAuth(): ?User
    {
        $user = self::getCurrentUser();
        if (!$user) {
            abort(redirect('/login')->with('error', 'Please login first.'));
        }
        return $user;
    }

    /**
     * Get current user ID
     * 
     * @return int|null
     */
    public static function getCurrentUserId(): ?int
    {
        $user = self::getCurrentUser();
        return $user ? $user->id : null;
    }

    /**
     * Get current user phone
     * 
     * @return string|null
     */
    public static function getCurrentUserPhone(): ?string
    {
        $user = self::getCurrentUser();
        return $user ? $user->phone : null;
    }
}
