<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PaymentApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    private PaymentApiService $service;

    public function __construct(PaymentApiService $service)
    {
        $this->service = $service;
    }

    /**
     * Get payment history.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function history(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'user_id', 
                'status', 
                'item_type', 
                'start_date', 
                'end_date', 
                'settlement_start_date', 
                'settlement_end_date',
                'updated_start',
                'updated_end',
                'search',
                'per_page'
            ]);

            $data = $this->service->getPaymentHistory($filters);

            return response()->json([
                'success' => true,
                'message' => 'History pembayaran berhasil diambil',
                'data' => $data->items(),
                'meta' => [
                    'current_page' => $data->currentPage(),
                    'last_page' => $data->lastPage(),
                    'per_page' => $data->perPage(),
                    'total' => $data->total(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil history pembayaran: ' . $e->getMessage()
            ], 500);
        }
    }
}
