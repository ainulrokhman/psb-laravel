<?php

namespace App\Http\Middleware;

use App\Helpers\SettingsHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyMidtransWebhook
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip verification in testing environment
        if (app()->environment('testing')) {
            return $next($request);
        }

        // Get the signature from request body
        $signature = $request->input('signature_key');

        if (!$signature) {
            Log::warning('Midtrans Webhook: Missing signature in request body', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'headers' => $request->headers->all(),
                'body' => $request->all()
            ]);
            return response()->json(['status' => 'error', 'message' => 'Missing signature'], 401);
        }

        // Get server key from settings
        $serverKey = SettingsHelper::getMidtransSettings()['server_key'];

        if (empty($serverKey)) {
            Log::error('Midtrans Webhook: Server key not configured');
            return response()->json(['status' => 'error', 'message' => 'Server key not configured'], 500);
        }

        // Get required fields for signature calculation
        $orderId = $request->input('order_id');
        $statusCode = $request->input('status_code');
        $grossAmount = $request->input('gross_amount');

        // Validate required fields
        if (empty($orderId) || empty($statusCode) || empty($grossAmount)) {
            Log::warning('Midtrans Webhook: Missing required fields for signature calculation', [
                'order_id' => $orderId,
                'status_code' => $statusCode,
                'gross_amount' => $grossAmount
            ]);
            return response()->json(['status' => 'error', 'message' => 'Missing required fields'], 400);
        }

        // Create expected signature using Midtrans formula: SHA512(order_id + status_code + gross_amount + ServerKey)
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        // Compare signatures
        if (!hash_equals($expectedSignature, $signature)) {
            Log::warning('Midtrans Webhook: Invalid signature', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'expected' => $expectedSignature,
                'received' => $signature
            ]);
            return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 401);
        }

        // Log successful verification
        Log::info('Midtrans Webhook: Signature verified successfully', [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        return $next($request);
    }
}
