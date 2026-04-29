<?php

namespace App\Services\Impl;

use App\Services\UserService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\Wali;

class UserServiceImpl implements UserService
{
    function login(string $phone, string $pin): array
    {
        $users = User::where('phone', $phone)->get();

        if ($users->count() == 0) {
            return ['success' => false, 'users' => collect([]), 'message' => 'User not found'];
        }

        // Filter users with valid PIN (support both hashed and plain text)
        $validUsers = $users->filter(function ($user) use ($pin) {
            // Check if PIN is hashed (bcrypt hashes start with $2y$)
            if (str_starts_with($user->pin, '$2y$')) {
                // PIN is hashed, use Hash::check()
                return Hash::check($pin, $user->pin);
            } else {
                // PIN is plain text (backward compatibility)
                return $user->pin == $pin;
            }
        });

        if ($validUsers->count() == 0) {
            return ['success' => false, 'users' => collect([]), 'message' => 'Invalid PIN'];
        }

        if ($validUsers->count() == 1) {
            return ['success' => true, 'users' => $validUsers, 'user' => $validUsers->first()];
        }

        return ['success' => true, 'users' => $validUsers, 'user' => null]; // Multiple users
    }

    function register(array $data): User
    {
        $sessionUser = DB::transaction(function () use ($data) {
            // Handle akte kelahiran file if exists
            $akteKelahiranPath = null;
            if (isset($data['akte_path']) && Storage::exists($data['akte_path'])) {
                try {
                    // Move file from temp to final location
                    $tempPath = $data['akte_path'];
                    $filename = basename($tempPath);
                    $finalPath = 'akte-kelahiran/' . $filename;

                    // Create directory if it doesn't exist
                    if (!Storage::exists('public/akte-kelahiran')) {
                        Storage::makeDirectory('public/akte-kelahiran');
                    }

                    // Move file from temp to final location
                    Storage::move($tempPath, 'public/' . $finalPath);
                    $akteKelahiranPath = 'akte-kelahiran/' . $filename;
                } catch (\Exception $e) {
                    // Log error but don't fail registration
                    \Log::error('Failed to move akte kelahiran file: ' . $e->getMessage(), [
                        'temp_path' => $data['akte_path'] ?? null
                    ]);
                }
            }

            $userData = [
                'phone' => $data['phone'],
                'full_name' => $data['name'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'jenjang_id' => $data['jenjang'],
                'kategori_id' => $data['kategori'],
                'pin' => Hash::make($data['pin'] ?? '123456'),
            ];

            if ($akteKelahiranPath) {
                $userData['akte_kelahiran_path'] = $akteKelahiranPath;
            }

            $createdUser = User::create($userData);

            if (!$createdUser || !$createdUser->id) {
                throw new \RuntimeException('Gagal membuat user.');
            }

            $wali = Wali::create([
                'user_id' => $createdUser->id,
                'type' => Wali::TYPE_AYAH,
                'nama' => $data['wali_name'],
                'status' => Wali::STATUS_ADA,
                'no_hp' => $data['phone'],
            ]);

            if (!$wali || !$wali->id) {
                throw new \RuntimeException('Gagal membuat data wali.');
            }

            // Load user yang baru dibuat dengan role relationship
            $session = User::select(['id', 'full_name', 'phone', 'role_id', 'photo', 'email'])
                ->where('id', $createdUser->id)
                ->with(['role' => function ($q) {
                    $q->select(['id', 'name']);
                }])
                ->first();

            if ($session === null) {
                throw new \RuntimeException('Registrasi berhasil, tetapi gagal memuat data user.');
            }
            return $session;
        });

        return $sessionUser;
    }

    function getSessionUserByPhone(string $phone): ?User
    {
        return User::select(['id', 'full_name', 'phone', 'role_id', 'photo', 'email'])
            ->where('phone', $phone)
            ->with(['role' => function ($q) {
                $q->select(['id', 'name']);
            }])
            ->first();
    }
}
