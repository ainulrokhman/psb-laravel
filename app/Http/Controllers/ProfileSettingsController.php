<?php

namespace App\Http\Controllers;

use App\Helpers\UserHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileSettingsController extends Controller
{
    /**
     * Show profile page with user information and update PIN form
     */
    public function showProfile()
    {
        $user = UserHelper::getCurrentUser();

        if (!$user) {
            return redirect('/')->with('error', 'Session telah berakhir. Silakan login kembali.');
        }

        // Load relationships if not loaded
        if (!$user->relationLoaded('role')) {
            $user->load('role');
        }
        if (!$user->relationLoaded('jenjang')) {
            $user->load('jenjang.jenjangKategori');
        }
        if (!$user->relationLoaded('kategori')) {
            $user->load('kategori');
        }
        if (!$user->relationLoaded('assignedJenjang')) {
            $user->load('assignedJenjang');
        }

        $data = [
            'page_title' => 'Profil Saya',
            'user' => $user
        ];

        return view('profile-settings', $data);
    }

    /**
     * Show update PIN form (legacy, untuk backward compatibility)
     */
    public function showUpdatePin()
    {
        return $this->showProfile();
    }

    /**
     * Process update PIN
     */
    public function updatePin(Request $request)
    {
        $user = UserHelper::getCurrentUser();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Session telah berakhir. Silakan login kembali.'
            ], 401);
        }

        $request->validate([
            'current_pin' => 'required|string|min:6',
            'new_pin' => 'required|string|min:6|different:current_pin',
            'new_pin_confirmation' => 'required|string|same:new_pin'
        ], [
            'current_pin.required' => 'PIN saat ini harus diisi',
            'current_pin.min' => 'PIN saat ini minimal 6 karakter',
            'new_pin.required' => 'PIN baru harus diisi',
            'new_pin.min' => 'PIN baru minimal 6 karakter',
            'new_pin.different' => 'PIN baru harus berbeda dengan PIN saat ini',
            'new_pin_confirmation.required' => 'Konfirmasi PIN baru harus diisi',
            'new_pin_confirmation.same' => 'Konfirmasi PIN tidak cocok dengan PIN baru'
        ]);

        // Verify current PIN (support both plain text and hashed)
        $isPinValid = false;

        // Check if PIN is hashed (bcrypt hashes start with $2y$)
        if (str_starts_with($user->pin, '$2y$')) {
            // PIN is hashed, use Hash::check()
            $isPinValid = Hash::check($request->current_pin, $user->pin);
        } else {
            // PIN is plain text (backward compatibility)
            $isPinValid = ($user->pin === $request->current_pin);
        }

        if (!$isPinValid) {
            return response()->json([
                'success' => false,
                'message' => 'PIN saat ini tidak sesuai'
            ], 400);
        }

        // Update PIN with hash
        try {
            $user->pin = Hash::make($request->new_pin);
            $user->save();

            // Reload user to update session
            $updatedUser = \App\Models\User::with(['role', 'jenjang.jenjangKategori', 'kategori', 'assignedJenjang'])
                ->find($user->id);
            session()->put('user', $updatedUser);

            return response()->json([
                'success' => true,
                'message' => 'PIN berhasil diperbarui'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui PIN. Silakan coba lagi.'
            ], 500);
        }
    }
}
