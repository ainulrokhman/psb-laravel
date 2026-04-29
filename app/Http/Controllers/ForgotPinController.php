<?php

namespace App\Http\Controllers;

use App\Helpers\SettingsHelper;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ForgotPinController extends Controller
{
    private OtpService $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    /**
     * Show forgot PIN form (input phone number)
     */
    public function showForgotPinForm()
    {
        return view('forgot-pin', [
            'title' => 'Lupa PIN',
            'appSettings' => SettingsHelper::getAppSettings()
        ]);
    }

    /**
     * Process forgot PIN request and send OTP
     */
    public function sendOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
        ], [
            'phone.required' => 'Nomor HP harus diisi'
        ]);

        $phone = $request->input('phone');

        // Check if phone exists
        $userExists = User::where('phone', $phone)->exists();

        if (!$userExists) {
            return redirect()->back()
                ->with('error', 'Nomor HP tidak terdaftar dalam sistem.')
                ->withInput();
        }

        // Send OTP
        $otpResult = $this->otpService->sendOtp($phone, \App\Models\Otp::TYPE_FORGOT_PIN);

        if ($otpResult['success']) {
            // Store phone in session for verification
            session(['forgot_pin_phone' => $phone]);

            \Illuminate\Support\Facades\Log::info('Forgot PIN OTP sent', ['phone' => $phone]);

            return redirect()->route('forgot-pin.verify')
                ->with('success', $otpResult['message']);
        } else {
            return redirect()->back()
                ->with('error', $otpResult['message'])
                ->withInput();
        }
    }

    /**
     * Show verify OTP and reset PIN form
     */
    public function showResetPinForm()
    {
        if (!session()->has('forgot_pin_phone')) {
            return redirect()->route('forgot-pin.form')
                ->with('error', 'Sesi tidak valid. Silakan ulangi proses lupa PIN.');
        }

        return view('reset-pin', [
            'title' => 'Reset PIN',
            'phone' => session('forgot_pin_phone'),
            'appSettings' => SettingsHelper::getAppSettings()
        ]);
    }

    /**
     * Verify OTP and reset PIN
     */
    public function resetPin(Request $request)
    {
        if (!session()->has('forgot_pin_phone')) {
            return redirect()->route('forgot-pin.form')
                ->with('error', 'Sesi tidak valid. Silakan ulangi proses lupa PIN.');
        }

        $request->validate([
            'otp_code' => 'required|string|size:6',
            'new_pin' => 'required|string|min:6',
            'new_pin_confirmation' => 'required|string|same:new_pin'
        ], [
            'otp_code.required' => 'Kode OTP harus diisi',
            'otp_code.size' => 'Kode OTP harus 6 digit',
            'new_pin.required' => 'PIN baru harus diisi',
            'new_pin.min' => 'PIN baru minimal 6 karakter',
            'new_pin_confirmation.required' => 'Konfirmasi PIN harus diisi',
            'new_pin_confirmation.same' => 'Konfirmasi PIN tidak cocok dengan PIN baru'
        ]);

        $phone = session('forgot_pin_phone');
        $otpCode = $request->input('otp_code');
        $newPin = $request->input('new_pin');

        // Verify OTP
        $otpResult = $this->otpService->verifyOtp($phone, $otpCode, \App\Models\Otp::TYPE_FORGOT_PIN);

        if (!$otpResult['success']) {
            return redirect()->back()
                ->with('error', $otpResult['message'])
                ->withInput();
        }

        // Update PIN for all users with this phone number
        try {
            $hashedPin = Hash::make($newPin);

            $updatedCount = User::where('phone', $phone)
                ->update(['pin' => $hashedPin]);

            if ($updatedCount === 0) {
                return redirect()->back()
                    ->with('error', 'Gagal memperbarui PIN. Silakan coba lagi.');
            }

            // Clear session
            session()->forget('forgot_pin_phone');

            return redirect()->route('login')
                ->with('success', 'PIN berhasil diperbarui. Silakan login dengan PIN baru Anda.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan. Silakan coba lagi.');
        }
    }

    /**
     * Resend OTP
     */
    public function resendOtp(Request $request)
    {
        if (!session()->has('forgot_pin_phone')) {
            return redirect()->route('forgot-pin.form')
                ->with('error', 'Sesi tidak valid. Silakan ulangi proses lupa PIN.');
        }

        $phone = session('forgot_pin_phone');
        $result = $this->otpService->resendOtp($phone, \App\Models\Otp::TYPE_FORGOT_PIN);

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        } else {
            return redirect()->back()->with('error', $result['message']);
        }
    }
}
