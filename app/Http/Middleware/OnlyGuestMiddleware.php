<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OnlyGuestMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->exists("user")) {
            $user = $request->session()->get('user');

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

            // Redirect to appropriate dashboard based on user's role
            switch ($roleName) {
                case 'Administrator':
                    return redirect('/dashboard');
                case 'Staff':
                    return redirect('/staff/dashboard');
                case 'Santri':
                case 'Wali':
                default:
                    return redirect('/profile');
            }
        } else {
            return $next($request);
        }
    }
}
