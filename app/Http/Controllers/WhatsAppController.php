<?php

namespace App\Http\Controllers;

use App\Services\WhatsApp\WhatsAppBlastService;
use App\Services\WhatsAppBroadcastService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Controller untuk endpoint WhatsApp testing/utility.
 * Semua HTTP call ke WhatsApp API di-delegate ke service — controller tidak tahu tentang auth atau headers.
 */
class WhatsAppController extends Controller
{
    public function __construct(
        private readonly WhatsAppBlastService    $blastService,
        private readonly WhatsAppBroadcastService $broadcastService,
    ) {}

    /**
     * Send a WhatsApp message directly (endpoint testing / internal use)
     */
    public function sendMessage(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'phone'            => 'required|string',
                'message'          => 'required|string',
                'reply_message_id' => 'nullable|string',
                'is_forwarded'     => 'boolean',
                'duration'         => 'integer|min:0',
                'mentions'         => 'nullable|array',
                'mentions.*'       => 'string',
            ]);

            $options = array_filter([
                'reply_message_id' => $validated['reply_message_id'] ?? null,
                'is_forwarded'     => $validated['is_forwarded'] ?? null,
                'duration'         => $validated['duration'] ?? null,
                'mentions'         => $validated['mentions'] ?? null,
            ]);

            $result = $this->blastService->sendToRawPhone(
                $validated['phone'],
                $validated['message'],
                $options
            );

            Log::info('[WhatsAppController] sendMessage', [
                'phone'  => $validated['phone'],
                'result' => $result,
            ]);

            return response()->json($result, $result['success'] ? 200 : 500);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('[WhatsAppController] sendMessage exception', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check device connection status
     */
    public function getDeviceStatus(): JsonResponse
    {
        $result = $this->blastService->checkDeviceStatus();

        return response()->json($result, $result['success'] ? 200 : 503);
    }

    /**
     * Check if a phone number is registered on WhatsApp
     */
    public function checkNumber(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'phone' => 'required|string',
            ]);

            $result = $this->blastService->checkWhatsAppNumber($validated['phone']);

            return response()->json($result, 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('[WhatsAppController] checkNumber exception', [
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
