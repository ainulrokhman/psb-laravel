<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OnlyMemberMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, $role): Response
    {
        $user = $request->session()->get("user");

        if (!$user) {
            return redirect('/login')->with('error', 'Silakan login terlebih dahulu');
        }

        // Handle case where user is serialized and role relationship might not be loaded
        if (is_object($user) && isset($user->role_id)) {
            // If role relationship is not loaded, load it
            if (!isset($user->role) || !$user->role) {
                $user = \App\Models\User::with('role')->find($user->id);
                $request->session()->put('user', $user);
            }
        }

        // Get role name safely
        $roleName = null;
        if (is_array($user)) {
            $roleName = $user['role']['name'] ?? null;
        } elseif (is_object($user) && isset($user->role)) {
            $roleName = is_array($user->role) ? $user->role['name'] : $user->role->name;
        }

        // Special case: 'User' role allows any authenticated user
        if ($role === 'User') {
            return $next($request);
        }

        // Check if user has the required role
        if ($roleName === $role) {
            return $next($request);
        }

        // Redirect to appropriate dashboard based on user's actual role
        switch ($roleName) {
            case 'Administrator':
                return redirect('/dashboard')->with('error', 'Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.');
            case 'Staff':
                return redirect('/staff/dashboard')->with('error', 'Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.');
            case 'Santri':
            case 'Wali':
            default:
                return redirect('/profile')->with('error', 'Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.');
        }
    }
}
