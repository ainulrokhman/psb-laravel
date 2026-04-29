<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WaliSantriApiService;
use Illuminate\Http\JsonResponse;

class WaliSantriController extends Controller
{
    private WaliSantriApiService $service;

    public function __construct(WaliSantriApiService $service)
    {
        $this->service = $service;
    }

    /**
     * Get all guardians and students data.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            $data = $this->service->getMergedWaliWithSantri();
            
            return response()->json([
                'success' => true,
                'message' => 'Data wali dan santri berhasil diambil',
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data: ' . $e->getMessage()
            ], 500);
        }
    }
}
