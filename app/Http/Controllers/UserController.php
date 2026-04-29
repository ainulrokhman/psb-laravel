<?php

namespace App\Http\Controllers;

use App\Models\JenjangKategori;
use App\Models\Kategori;
use App\Services\UserService;
use App\Services\OtpService;
use App\Services\ReferralService;
use App\Services\WhatsAppBroadcastService;
use App\Services\Impl\ReferralServiceImpl;
use App\Helpers\SettingsHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    private UserService $userService;
    private OtpService $otpService;
    private ReferralService $referralService;
    private WhatsAppBroadcastService $whatsappBroadcastService;

    public function __construct(UserService $userService, OtpService $otpService, WhatsAppBroadcastService $whatsappBroadcastService)
    {
        $this->userService = $userService;
        $this->otpService = $otpService;
        $this->referralService = new ReferralServiceImpl();
        $this->whatsappBroadcastService = $whatsappBroadcastService;
    }

    public function login(): Response
    {
        return response()
            ->view("login", [
                "title" => "Login",
                'jenjang' => JenjangKategori::active()->with(['jenjang' => function ($query) {
                    $query->active();
                }])->get(),
                'kategori' => Kategori::where('enabled', true)->get(),
                'appSettings' => SettingsHelper::getAppSettings(),
            ]);
    }

    public function doLogin(Request $request): Response|RedirectResponse|\Illuminate\View\View
    {
        $request->validate([
            'phone' => 'required',
            'pin' => 'required',
        ]);

        $phone = $request->input('phone');
        $pin = $request->input('pin');

        $loginResult = $this->userService->login($phone, $pin);

        if (!$loginResult['success']) {
            return redirect()->back()->with('error', $loginResult['message']);
        }

        if ($loginResult['user']) {
            // Single user found, login directly
            $user = $loginResult['user'];

            // Ensure role relationship is loaded
            if (is_object($user) && isset($user->role_id)) {
                if (!isset($user->role) || !$user->role) {
                    $user = \App\Models\User::with('role')->find($user->id);
                }
            }

            $request->session()->put('user', $user);
            return $this->redirectByRole($user);
        } else {
            // Multiple users found, show selection
            return view('family-selection', [
                'users' => $loginResult['users'],
                'phone' => $phone,
                'pin' => $pin
            ]);
        }
    }

    public function selectUser(Request $request)
    {
        $user_id = $request->input('user_id');
        $user = \App\Models\User::find($user_id);

        if ($user) {
            // Ensure role relationship is loaded
            if (!isset($user->role) || !$user->role) {
                $user = \App\Models\User::with('role')->find($user->id);
            }

            $request->session()->put('user', $user);
            return $this->redirectByRole($user);
        }

        return redirect()->back()->with('error', 'Invalid user selection');
    }

    private function redirectByRole($user)
    {
        $roleName = null;
        if (is_array($user)) {
            $roleName = $user['role']['name'] ?? null;
        } elseif (is_object($user) && isset($user->role)) {
            $roleName = is_array($user->role) ? $user->role['name'] : $user->role->name;
        }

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
    }

    public function doRegister(Request $request)
    {
        $jenjang_id = $request->input('jenjang');
        
        // Check if jenjang requires titip_akte
        $jenjang = \App\Models\Jenjang::find($jenjang_id);
        $requiresAkte = $jenjang && $jenjang->titip_akte;

        $validationRules = [
            'phone' => 'required',
            'wali_name' => 'required',
            'name' => 'required',
            'jenis_kelamin' => 'required|string|in:Laki-laki,Perempuan',
            'jenjang' => 'required',
            'kategori' => 'required',
            'referral_code' => 'nullable|string',
            // 'provinsi' => 'required',
            // 'kota' => 'required',
        ];

        // Add akte_kelahiran validation if required
        if ($requiresAkte) {
            $validationRules['akte_kelahiran'] = 'required|file|mimes:pdf,jpg,jpeg,png|max:5120'; // 5MB max
        }

        $request->validate($validationRules);

        $phone = $request->input('phone');
        $name = $request->input('name');
        $jenis_kelamin = $request->input('jenis_kelamin');
        $kategori_id = $request->input('kategori');
        $referral_code = $request->input('referral_code');
        // $provinsi = $request->input('provinsi');
        // $kota = $request->input('kota');
        $wali_name = $request->input('wali_name');

        // Validate referral code if provided
        if ($referral_code) {
            $referral_code = strtoupper(trim($referral_code));
            $referrer = $this->referralService->validateReferralCode($referral_code);
            if (!$referrer) {
                return redirect()->back()->with('error', 'Kode referral tidak valid atau sudah tidak aktif')->withInput();
            }
        }

        // Handle file upload if required
        $aktePath = null;
        if ($requiresAkte && $request->hasFile('akte_kelahiran')) {
            try {
                $file = $request->file('akte_kelahiran');
                $extension = $file->getClientOriginalExtension();
                $filename = 'akte_temp_' . time() . '_' . uniqid() . '.' . $extension;
                $path = $file->storeAs('public/temp/akte', $filename);
                $aktePath = $path;
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Gagal mengupload akte kelahiran. Silakan coba lagi.');
            }
        }

        // Store registration data in session for OTP verification
        $registrationData = [
            'phone' => $phone,
            'name' => $name,
            'jenis_kelamin' => $jenis_kelamin,
            'jenjang' => $jenjang_id,
            'kategori' => $kategori_id,
            'wali_name' => $wali_name,
            'referral_code' => $referral_code ? strtoupper(trim($referral_code)) : null,
            'pin' => '123456',
        ];

        if ($aktePath) {
            $registrationData['akte_path'] = $aktePath;
        }

        $request->session()->put('registration_data', $registrationData);

        // Send OTP
        $otpResult = $this->otpService->sendOtp($phone, 'registration');

        if ($otpResult['success']) {
            return redirect('/verify-otp')->with('success', $otpResult['message']);
        } else {
            // Clean up uploaded file if OTP send fails
            if ($aktePath && \Storage::exists($aktePath)) {
                \Storage::delete($aktePath);
            }
            return redirect()->back()->with('error', $otpResult['message']);
        }
    }

    /**
     * Show OTP verification page
     */
    public function showVerifyOtp(): Response|RedirectResponse
    {
        if (!session()->has('registration_data')) {
            return redirect('/login')->with('error', 'Sesi registrasi tidak ditemukan. Silakan daftar ulang.');
        }

        return response()->view('verify-otp', [
            'title' => 'Verifikasi OTP',
            'phone' => session('registration_data.phone')
        ]);
    }

    /**
     * Verify OTP and complete registration
     */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'otp_code' => 'required|string|size:6',
        ]);

        if (!session()->has('registration_data')) {
            return redirect('/login')->with('error', 'Sesi registrasi tidak ditemukan. Silakan daftar ulang.');
        }

        $registrationData = session('registration_data');
        $otpCode = $request->input('otp_code');
        $phone = $registrationData['phone'];

        // Verify OTP
        $otpResult = $this->otpService->verifyOtp($phone, $otpCode, 'registration');

        if ($otpResult['success']) {
            // Complete registration
            try {
                $sessionUser = $this->userService->register($registrationData);

                // Process referral if code was provided
                if (!empty($registrationData['referral_code']) && $sessionUser && $sessionUser->id) {
                    try {
                        $this->referralService->processReferral($sessionUser->id, $registrationData['referral_code']);
                    } catch (\Exception $e) {
                        // Log error but don't fail registration
                        \Log::error('Referral processing failed: ' . $e->getMessage(), [
                            'user_id' => $sessionUser->id,
                            'referral_code' => $registrationData['referral_code']
                        ]);
                    }
                }

                // Generate referral code for new user
                // if ($sessionUser && $sessionUser->id) {
                //     try {
                //         $this->referralService->generateReferralCode($sessionUser->id);
                //     } catch (\Exception $e) {
                //         // Log error but don't fail registration
                //         \Log::error('Failed to generate referral code for new user: ' . $e->getMessage(), [
                //             'user_id' => $sessionUser->id
                //         ]);
                //     }
                // }

                // Clear registration data from session
                $request->session()->forget('registration_data');

                // Ensure role relationship is loaded
                if (is_object($sessionUser) && isset($sessionUser->role_id)) {
                    if (!isset($sessionUser->role) || !$sessionUser->role) {
                        $sessionUser = \App\Models\User::with('role')->find($sessionUser->id);
                    }
                }

                // Set user session
                $request->session()->put('user', $sessionUser);

                // Send WhatsApp broadcast message
                try {
                    $broadcastResult = $this->whatsappBroadcastService->sendRegistrationSuccess($sessionUser);
                    if (!$broadcastResult['success']) {
                        \Log::warning('WhatsApp broadcast failed but registration completed', [
                            'user_id' => $sessionUser->id,
                            'error' => $broadcastResult['message']
                        ]);
                    }
                } catch (\Exception $e) {
                    \Log::error('WhatsApp broadcast exception: ' . $e->getMessage(), [
                        'user_id' => $sessionUser->id
                    ]);
                }

                // Redirect based on role (same as login flow)
                return $this->redirectByRole($sessionUser)->with('success', 'Registrasi berhasil! Selamat datang!');
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Gagal menyelesaikan registrasi. Silakan coba lagi.');
            }
        } else {
            return redirect()->back()->with('error', $otpResult['message']);
        }
    }

    /**
     * Resend OTP
     */
    public function resendOtp(Request $request): RedirectResponse
    {
        if (!session()->has('registration_data')) {
            return redirect('/login')->with('error', 'Sesi registrasi tidak ditemukan.');
        }

        $phone = session('registration_data.phone');
        $result = $this->otpService->resendOtp($phone, 'registration');

        if ($result['success']) {
            return redirect()->back()->with('success', $result['message']);
        } else {
            return redirect()->back()->with('error', $result['message']);
        }
    }

    public function doLogout(Request $request): RedirectResponse
    {
        $request->session()->forget('user');
        return redirect("/");
    }
}
