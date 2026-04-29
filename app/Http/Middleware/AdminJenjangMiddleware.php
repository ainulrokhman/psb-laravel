<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware untuk Admin Jenjang
 * 
 * Middleware ini akan mendeteksi jika user adalah admin dengan assigned_jenjang_id
 * dan menyimpan informasi tersebut ke request untuk digunakan di controller
 */
class AdminJenjangMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Gunakan Session::get('user') sesuai dengan sistem yang ada
        $user = $request->session()->get('user');
        
        // Validasi tipe data user
        if ($user && is_object($user)) {
            // Set assigned_jenjang_id ke request attributes
            // Controller bisa akses via $request->get('admin_jenjang_id')
            if (isset($user->assigned_jenjang_id) && $user->assigned_jenjang_id) {
                $request->attributes->set('admin_jenjang_id', $user->assigned_jenjang_id);
                $request->attributes->set('is_admin_jenjang', true);
                
                // Load jenjang relation untuk performance jika belum loaded
                if (!$user->relationLoaded('assignedJenjang')) {
                    $user->load('assignedJenjang');
                }
            } else {
                $request->attributes->set('is_admin_jenjang', false);
            }
        } else {
            $request->attributes->set('is_admin_jenjang', false);
        }
        
        return $next($request);
    }
}
