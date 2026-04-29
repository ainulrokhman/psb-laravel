<?php

namespace App\Http\Controllers;

use App\Helpers\ProgressHelper;
use App\Helpers\SettingsHelper;
use App\Helpers\UserHelper;
use App\Traits\UserTrait;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

class ProfileController extends Controller
{
    use UserTrait;

    private ReferralService $referralService;

    public function __construct(ReferralService $referralService)
    {
        $this->referralService = $referralService;

        \Midtrans\Config::$serverKey    = config('services.midtrans.serverKey');
        \Midtrans\Config::$isProduction = config('services.midtrans.isProduction');
        \Midtrans\Config::$isSanitized  = config('services.midtrans.isSanitized');
        \Midtrans\Config::$is3ds        = config('services.midtrans.is3ds');
    }
    public function index(Request $request)
    {
        // Get current authenticated user
        $user = $this->getCurrentUserForProfile();
        if (!$user) {
            return redirect('/login')->with('error', 'Please login first.');
        }

        $tagihan = Tagihan::where([['user_id', $user->id], ['item_type', 'formulir'], ['status', '!=', 'cancel']])->first();

        if ($tagihan && $tagihan->status != 'settlement' && ($tagihan->provider === 'midtrans' || is_null($tagihan->provider))) {
            try {
                $midtrans = \Midtrans\Transaction::status($tagihan->order_id);
                $newStatus = $midtrans->transaction_status ?? null;

                // Only update status if we got a valid response from Midtrans
                if ($newStatus && $newStatus !== $tagihan->status) {
                    $tagihan->status = $newStatus;
                    $tagihan->save();
                }

                // Only set tagihan to null if Midtrans explicitly says it's cancelled
                if ($newStatus === 'cancel') {
                    $tagihan = null;
                }
            } catch (\Throwable $th) {
                // Log the error but don't change the status
                \Log::warning('Failed to check Midtrans status for order: ' . $tagihan->order_id, [
                    'error' => $th->getMessage(),
                    'user_id' => $user->id
                ]);

                // Keep the existing status, don't change to cancel
                // The tagihan remains as is
            }
        }

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            // Generating a unique name for the file
            $fileName = uniqid() . '.' . $file->extension();
            $filePath = 'assets/media/avatars/';

            if ($user->photo) File::delete(public_path($user->photo));

            // Moving the file to the public directory
            $file->move(public_path($filePath), $fileName);

            $user->photo = $filePath . $fileName;
            $user->save();

            return redirect()->back()->with('success', 'Avatar was updated');
        }
        // Eager load userAgeGroup relationship untuk menampilkan kelompok usia
        $user->load('userAgeGroup', 'nomorPendaftaran');

        $progress = ProgressHelper::getProgressStatus($user);
        $currentStep = ProgressHelper::getCurrentStep($user);
        $progressPercentage = ProgressHelper::getProgressPercentage($user);
        $currentStepInfo = ProgressHelper::getCurrentStepInfo($user);
        $nextStepInfo = ProgressHelper::getNextStepInfo($user);
        $allStepsInfo = ProgressHelper::getAllStepsInfo($user);

        // Get dynamic form cost — resolves per-user > per-jenjang > global priority
        $user->load('jenjang');
        $formCost = SettingsHelper::getFormCost($user);

        // Auto-create a free settled tagihan if the user qualifies for free registration
        // and does not yet have an active formulir tagihan
        if ($formCost === 0 && !$tagihan) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($user, &$tagihan) {
                // Double-check inside transaction to prevent race condition (R1)
                $existing = \App\Models\Tagihan::where('user_id', $user->id)
                    ->where('item_type', 'formulir')
                    ->where('status', '!=', 'cancel')
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $tagihan = $existing;
                    return;
                }

                $tagihan = \App\Models\Tagihan::create([
                    'user_id'          => $user->id,
                    'order_id'         => 'FREE-' . $user->id . '-' . time(),
                    'amount'           => 0,
                    'admin_fee'        => 0,
                    'is_free'          => true,
                    'item_type'        => 'formulir',
                    'item_name'        => 'Formulir Pendaftaran (Bebas Biaya)',
                    'status'           => 'settlement',
                    'settlement_time'  => now(),
                    'snap_url'         => 'free',
                    'snap_token'       => 'free',
                ]);

                // Mirror webhook: generate nomor pendaftaran (R6)
                try {
                    app(\App\Services\NomorPendaftaranService::class)
                        ->generateNomorPendaftaran($user, $tagihan);
                } catch (\Throwable $e) {
                    \Log::warning('Free tagihan: failed to generate nomor pendaftaran', [
                        'user_id' => $user->id, 'error' => $e->getMessage(),
                    ]);
                }

                // Mirror webhook: trigger referral reward (R7)
                try {
                    app(\App\Services\ReferralService::class)
                        ->createRewardForValidStudent($user->id);
                } catch (\Throwable $e) {
                    \Log::warning('Free tagihan: failed to create referral reward', [
                        'user_id' => $user->id, 'error' => $e->getMessage(),
                    ]);
                }
            });
        }

        // Determine admin fee based on existing payment method
        $adminFee = SettingsHelper::getAdminFee('midtrans'); // Default to midtrans fee
        // @dd($tagihan->toArray());
        if ($tagihan && $tagihan->admin_fee) {
            $adminFee = $tagihan->admin_fee; // Use existing admin fee from database
        }

        if ($tagihan) {
            $totalCost = $tagihan->total_amount;
        } else {
            $totalCost = $formCost + $adminFee;
        }

        // Check if user already has a referral
        $hasReferral = $user->referralsReceived()->exists();

        return view('profile', [
            'user' => $user,
            'tagihan' => $tagihan,
            'progress' => $progress,
            'currentStep' => $currentStep,
            'progressPercentage' => $progressPercentage,
            'currentStepInfo' => $currentStepInfo,
            'nextStepInfo' => $nextStepInfo,
            'allStepsInfo' => $allStepsInfo,
            'formCost' => $formCost,
            'adminFee' => $adminFee,
            'totalCost' => $totalCost,
            'hasReferral' => $hasReferral,
            'page_title' => 'Profile Peserta',
            'midtrans_admin_fee' => SettingsHelper::getAdminFee('midtrans'),
            'bsi_admin_fee' => SettingsHelper::getAdminFee('bsi'),
        ]);
    }

    /**
     * Submit referral code
     */
    public function submitReferral(Request $request)
    {
        $request->validate([
            'referral_code' => 'nullable|string'
        ], [
            'referral_code.string' => 'Kode referral harus berupa teks.'
        ]);

        // If no referral code provided, just return success
        if (empty($request->referral_code)) {
            return response()->json([
                'status' => 'success',
                'message' => 'Anda dapat melanjutkan tanpa kode referral.'
            ]);
        }

        // Get current user
        $user = $this->getCurrentUser();
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sesi tidak valid. Silakan login ulang.'
            ], 401);
        }

        // Check if payment is already completed
        if (ProgressHelper::isPaymentCompleted($user)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode referral hanya dapat digunakan sebelum pembayaran dilakukan.'
            ], 400);
        }

        // Check if user already has a referral
        $existingReferral = $user->referralsReceived()->first();
        if ($existingReferral) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda sudah menggunakan kode referral sebelumnya.'
            ], 400);
        }

        try {
            // Normalize referral code
            $referralCode = strtoupper(trim($request->referral_code));

            // Process the referral
            $referral = $this->referralService->processReferral($user->id, $referralCode);

            // If we reach here, referral was successfully created
            return response()->json([
                'status' => 'success',
                'message' => 'Kode referral berhasil digunakan!',
                'referral' => [
                    'referrer_name' => $referral->referrer->full_name,
                    'code_used' => $referral->referral_code_used
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
