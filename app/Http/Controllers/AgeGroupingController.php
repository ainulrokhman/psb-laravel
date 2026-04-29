<?php

namespace App\Http\Controllers;

use App\Services\AgeGroupingService;
use App\Models\Jenjang;
use App\Models\User;
use Illuminate\Http\Request;

class AgeGroupingController extends Controller
{
    /**
     * Generate age group for all users in a jenjang
     */
    public function generateForJenjang(Request $request, $jenjangId)
    {
        try {
            $jenjang = Jenjang::findOrFail($jenjangId);
            
            $result = AgeGroupingService::bulkAssignAgeGroup($jenjangId);
            
            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'data' => $result
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate age group for a single user
     */
    public function generateForUser(Request $request, $userId)
    {
        try {
            $user = User::findOrFail($userId);
            
            $success = AgeGroupingService::assignAgeGroup($user);
            
            if ($success) {
                return response()->json([
                    'success' => true,
                    'message' => 'Kelompok usia berhasil di-update',
                    'age_group' => $user->age_group
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Pengelompokan usia tidak aktif untuk jenjang ini atau tanggal lahir tidak tersedia'
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
}
