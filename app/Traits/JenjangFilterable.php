<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Trait untuk mempermudah filtering data berdasarkan jenjang
 * 
 * Trait ini digunakan di controller untuk otomatis apply filter jenjang
 * jika user adalah admin jenjang (memiliki assigned_jenjang_id)
 */
trait JenjangFilterable
{
    /**
     * Get jenjang_id dari admin yang login
     * 
     * @param Request|null $request
     * @return int|null
     */
    protected function getAdminJenjangId(?Request $request = null): ?int
    {
        $request = $request ?? request();
        
        // Cek dari request attributes (yang di-set oleh middleware)
        if ($request->attributes->has('admin_jenjang_id')) {
            return $request->attributes->get('admin_jenjang_id');
        }
        
        // Fallback: cek dari session user (session-based auth)
        $user = $request->session()->get('user');
        if ($user && is_object($user) && isset($user->assigned_jenjang_id)) {
            return $user->assigned_jenjang_id;
        }
        
        // Double fallback: auth() user (jika menggunakan Laravel auth)
        $authUser = auth()->user();
        return $authUser?->assigned_jenjang_id;
    }
    
    /**
     * Check apakah user adalah admin jenjang
     * 
     * @param Request|null $request
     * @return bool
     */
    protected function isAdminJenjang(?Request $request = null): bool
    {
        $request = $request ?? request();
        
        if ($request->attributes->has('is_admin_jenjang')) {
            return $request->attributes->get('is_admin_jenjang');
        }
        
        // Cek dari session user
        $user = $request->session()->get('user');
        if ($user && is_object($user) && isset($user->assigned_jenjang_id)) {
            return $user->assigned_jenjang_id !== null;
        }
        
        // Fallback ke auth()
        return auth()->user()?->assigned_jenjang_id !== null;
    }
    
    /**
     * Apply filter jenjang ke query
     * Otomatis filter jika user adalah admin jenjang
     * 
     * @param Builder $query
     * @param string $column Column name untuk filter (default: 'jenjang_id')
     * @param Request|null $request
     * @return Builder
     */
    protected function applyJenjangFilter(Builder $query, string $column = 'jenjang_id', ?Request $request = null): Builder
    {
        $jenjangId = $this->getAdminJenjangId($request);
        
        if ($jenjangId) {
            $query->where($column, $jenjangId);
        }
        
        return $query;
    }
    
    /**
     * Apply filter jenjang via relasi
     * Untuk kasus seperti Wali yang tidak punya jenjang_id langsung
     * 
     * @param Builder $query
     * @param string $relation Nama relasi (e.g., 'user')
     * @param string $column Column di relasi (default: 'jenjang_id')
     * @param Request|null $request
     * @return Builder
     */
    protected function applyJenjangFilterViaRelation(
        Builder $query, 
        string $relation, 
        string $column = 'jenjang_id',
        ?Request $request = null
    ): Builder {
        $jenjangId = $this->getAdminJenjangId($request);
        
        if ($jenjangId) {
            $query->whereHas($relation, function ($q) use ($column, $jenjangId) {
                $q->where($column, $jenjangId);
            });
        }
        
        return $query;
    }
    
    /**
     * Validate apakah data dengan jenjang_id tertentu boleh diakses oleh admin
     * 
     * @param int|null $jenjangId
     * @param Request|null $request
     * @return bool
     */
    protected function canAccessJenjang(?int $jenjangId, ?Request $request = null): bool
    {
        $adminJenjangId = $this->getAdminJenjangId($request);
        
        // Super admin (tidak punya assigned_jenjang_id) bisa akses semua
        if (!$adminJenjangId) {
            return true;
        }
        
        // Admin jenjang hanya bisa akses jenjang mereka
        return $adminJenjangId === $jenjangId;
    }
    
    /**
     * Abort jika tidak bisa akses jenjang
     * 
     * @param int|null $jenjangId
     * @param Request|null $request
     * @param string $message
     * @return void
     */
    protected function authorizeJenjangAccess(?int $jenjangId, ?Request $request = null, string $message = 'Anda tidak memiliki akses ke jenjang ini.'): void
    {
        if (!$this->canAccessJenjang($jenjangId, $request)) {
            abort(403, $message);
        }
    }
    
    /**
     * Get nama jenjang yang di-assign ke admin
     * 
     * @param Request|null $request
     * @return string|null
     */
    protected function getAdminJenjangName(?Request $request = null): ?string
    {
        $request = $request ?? request();
        
        // Cek dari session user
        $user = $request->session()->get('user');
        
        if (!$user || !is_object($user) || !isset($user->assigned_jenjang_id) || !$user->assigned_jenjang_id) {
            return null;
        }
        
        // Load relasi jika belum
        if (!$user->relationLoaded('assignedJenjang')) {
            $user->load('assignedJenjang');
        }
        
        return $user->assignedJenjang?->jenjang;
    }
}

