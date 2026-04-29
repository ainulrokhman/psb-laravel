<?php

namespace App\Http\Middleware;

use App\Helpers\ProgressHelper;
use App\Helpers\UserHelper;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class CheckProgressMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ?string $requiredStep = null): Response
    {
        if (!$requiredStep) {
            return $next($request);
        }

        $user = UserHelper::getCurrentUser();

        if (!$user) {
            return redirect('/login')->with('error', 'User tidak ditemukan');
        }


        // Check if user can access this step
        if (!ProgressHelper::isStepAccessible($user, $requiredStep)) {
            $nextStep = ProgressHelper::getNextStep($user);
            $stepNames = [
                'registration' => 'Pendaftaran',
                'payment' => 'Pembayaran',
                'biodata_anak' => 'Biodata Anak',
                'biodata_ortu' => 'Biodata Orang Tua',
                'form_keuangan' => 'Form Keuangan',
                'kesiapan' => 'Form Kesiapan Orang Tua',
                'survey' => 'Survey',
                'term' => 'Daftar Ulang',
                'mcu' => 'Medical Check Up',
                'ujian_online' => 'Ujian Online'
            ];

            return redirect('/profile')->with('error', "Anda harus menyelesaikan langkah: {$stepNames[$nextStep]}");
        }

        return $next($request);
    }
}
