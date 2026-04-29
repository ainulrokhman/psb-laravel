<?php

namespace App\Traits;

use App\Helpers\UserHelper;
use App\Models\User;

trait UserTrait
{
    /**
     * Get current authenticated user
     * 
     * @param array $with Relationships to load
     * @return User|null
     */
    protected function getCurrentUser(array $with = []): ?User
    {
        return UserHelper::getCurrentUser($with);
    }

    /**
     * Get current authenticated user with common relationships
     * 
     * @return User|null
     */
    protected function getCurrentUserWithRelations(): ?User
    {
        return UserHelper::getCurrentUserWithRelations();
    }

    /**
     * Get current authenticated user for profile operations
     * 
     * @return User|null
     */
    protected function getCurrentUserForProfile(): ?User
    {
        return UserHelper::getCurrentUserForProfile();
    }

    /**
     * Get current authenticated user for financial operations
     * 
     * @return User|null
     */
    protected function getCurrentUserForFinance(): ?User
    {
        return UserHelper::getCurrentUserForFinance();
    }

    /**
     * Require authentication and return user or redirect
     * 
     * @return User
     */
    protected function requireAuth(): User
    {
        $user = UserHelper::requireAuth();
        return $user;
    }

    /**
     * Get current user ID
     * 
     * @return int|null
     */
    protected function getCurrentUserId(): ?int
    {
        return UserHelper::getCurrentUserId();
    }

    /**
     * Get current user phone
     * 
     * @return string|null
     */
    protected function getCurrentUserPhone(): ?string
    {
        return UserHelper::getCurrentUserPhone();
    }
}
