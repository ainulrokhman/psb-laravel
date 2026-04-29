<?php

namespace App\Http\Controllers;

use App\Models\Tagihan;
use App\Models\User;
use App\Helpers\SettingsHelper;
use App\Services\PaymentNotificationService;
use App\Services\NomorPendaftaranService;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Notification;

class MidtransWebhookController extends Controller
{
    private NomorPendaftaranService $nomorPendaftaranService;

    private ReferralService $referralService;

    public function __construct(NomorPendaftaranService $nomorPendaftaranService, ReferralService $referralService)
    {
        $this->nomorPendaftaranService = $nomorPendaftaranService;
        $this->referralService = $referralService;
        
        // Initialize Midtrans configuration
        if (SettingsHelper::isMidtransEnabled()) {
            $config = SettingsHelper::getMidtransConfig();
            Config::$serverKey = $config['serverKey'];
            Config::$isProduction = $config['isProduction'];
            Config::$isSanitized = $config['isSanitized'];
            Config::$is3ds = $config['is3ds'];
        }
    }

    /**
     * Handle Midtrans webhook notifications
     */
    public function handleWebhook(Request $request)
    {
        try {
            // Log incoming webhook for debugging
            Log::info('Midtrans Webhook Received', [
                'headers' => $request->headers->all(),
                'body' => $request->all(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);

            // Verify webhook authenticity
            if (!$this->verifyWebhookSignature($request)) {
                Log::warning('Midtrans Webhook: Invalid signature', [
                    'ip' => $request->ip(),
                    'headers' => $request->headers->all()
                ]);
                return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 401);
            }

            // Parse notification
            $notification = new Notification();
            $orderId = $notification->order_id;
            $transactionStatus = $notification->transaction_status;
            $fraudStatus = $notification->fraud_status ?? null;
            $paymentType = $notification->payment_type ?? null;
            $grossAmount = $notification->gross_amount ?? null;

            Log::info('Midtrans Webhook: Processing notification', [
                'order_id' => $orderId,
                'transaction_status' => $transactionStatus,
                'fraud_status' => $fraudStatus,
                'payment_type' => $paymentType,
                'gross_amount' => $grossAmount
            ]);

            // Find the tagihan record
            $tagihan = Tagihan::where('order_id', $orderId)->first();

            if (!$tagihan) {
                // If payment is successful but data is missing, we still want to flag it as an error
                $isSuccess = ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus === 'accept'));
                
                if ($isSuccess) {
                    Log::error('Midtrans Webhook: Tagihan not found for successful payment', [
                        'order_id' => $orderId,
                        'transaction_status' => $transactionStatus
                    ]);
                    return response()->json(['status' => 'error', 'message' => 'Order not found for successful payment'], 404);
                }

                // If not successful status, return 200 OK to stop Midtrans from retrying
                Log::info('Midtrans Webhook: Ignored notification for missing tagihan', [
                    'order_id' => $orderId,
                    'transaction_status' => $transactionStatus
                ]);
                return response()->json(['status' => 'success', 'message' => 'Notification ignored for missing order']);
            }

            // R2 Guard: free tagihans are settled by the system, not Midtrans — skip processing
            if ($tagihan->is_free) {
                Log::info('Midtrans Webhook: Skipped free tagihan', ['order_id' => $orderId]);
                return response()->json(['status' => 'success', 'message' => 'Free tagihan skipped']);
            }

            // Process the payment status
            $result = $this->processPaymentStatus($tagihan, $transactionStatus, $fraudStatus, $notification);

            if ($result['success']) {
                Log::info('Midtrans Webhook: Payment processed successfully', [
                    'order_id' => $orderId,
                    'new_status' => $tagihan->fresh()->status
                ]);
                return response()->json(['status' => 'success', 'message' => 'Payment processed']);
            } else {
                Log::error('Midtrans Webhook: Payment processing failed', [
                    'order_id' => $orderId,
                    'error' => $result['error']
                ]);
                return response()->json(['status' => 'error', 'message' => $result['error']], 400);
            }
        } catch (\Exception $e) {
            Log::error('Midtrans Webhook: Exception occurred', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json(['status' => 'error', 'message' => 'Internal server error'], 500);
        }
    }

    /**
     * Process payment status based on Midtrans notification
     */
    private function processPaymentStatus($tagihan, $transactionStatus, $fraudStatus, $notification)
    {
        try {
            DB::beginTransaction();

            $oldStatus = $tagihan->status;
            $newStatus = $this->mapTransactionStatus($transactionStatus, $fraudStatus);

            // Update tagihan status
            $tagihan->status = $newStatus;
            $tagihan->payment_type = $notification->payment_type ?? null;
            $tagihan->transaction_id = $notification->transaction_id ?? null;
            $tagihan->settlement_time = $notification->settlement_time ?? null;
            $tagihan->last_webhook_at = now();
            $tagihan->webhook_data = [
                'transaction_status' => $transactionStatus,
                'fraud_status' => $fraudStatus,
                'payment_type' => $notification->payment_type ?? null,
                'gross_amount' => $notification->gross_amount ?? null,
                'transaction_id' => $notification->transaction_id ?? null,
                'settlement_time' => $notification->settlement_time ?? null,
                'webhook_received_at' => now()->toISOString()
            ];
            $tagihan->save();

            // Log status change
            Log::info('Midtrans Webhook: Status updated', [
                'order_id' => $tagihan->order_id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'transaction_status' => $transactionStatus,
                'fraud_status' => $fraudStatus
            ]);

            // Handle successful payment
            if ($newStatus === 'paid' || $newStatus === 'settlement') {
                $this->handleSuccessfulPayment($tagihan, $notification);
            }

            // Handle failed payment
            if ($newStatus === 'failed') {
                $this->handleFailedPayment($tagihan, $notification);
            }

            // Handle expired payment
            if ($newStatus === 'expired') {
                $this->handleExpiredPayment($tagihan, $notification);
            }

            DB::commit();
            return ['success' => true];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Midtrans Webhook: Database transaction failed', [
                'order_id' => $tagihan->order_id,
                'error' => $e->getMessage()
            ]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Map Midtrans transaction status to our internal status
     */
    private function mapTransactionStatus($transactionStatus, $fraudStatus)
    {
        switch ($transactionStatus) {
            case 'capture':
                if ($fraudStatus === 'challenge') {
                    return 'challenge';
                } elseif ($fraudStatus === 'accept') {
                    return 'paid';
                } else {
                    return 'failed';
                }
            case 'settlement':
                return 'settlement';
            case 'pending':
                return 'pending';
            case 'deny':
            case 'cancel':
            case 'expire':
                return 'failed';
            case 'failure':
                return 'failed';
            default:
                return 'pending';
        }
    }

    /**
     * Handle successful payment
     */
    private function handleSuccessfulPayment($tagihan, $notification)
    {
        try {
            // Update user progress if needed
            $user = $tagihan->user;
            if ($user) {
                // Generate nomor pendaftaran jika pembayaran untuk formulir
                if ($tagihan->item_type === 'formulir') {
                    $this->nomorPendaftaranService->generateNomorPendaftaran($user, $tagihan);
                }

                // Check for referral reward (service handles validation logic)
                $this->referralService->createRewardForValidStudent($tagihan->user_id);

                // You can add logic here to update user progress
                // For example, mark a step as completed
                Log::info('Midtrans Webhook: Successful payment processed', [
                    'user_id' => $user->id,
                    'order_id' => $tagihan->order_id,
                    'amount' => $tagihan->total_amount
                ]);
            }

            // Send notification to user (email, WhatsApp, etc.)
            $this->sendPaymentSuccessNotification($tagihan, $notification);
        } catch (\Exception $e) {
            Log::error('Midtrans Webhook: Error in successful payment handler', [
                'order_id' => $tagihan->order_id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle failed payment
     */
    private function handleFailedPayment($tagihan, $notification)
    {
        try {
            Log::info('Midtrans Webhook: Payment failed', [
                'order_id' => $tagihan->order_id,
                'user_id' => $tagihan->user_id
            ]);

            // Send notification to user about failed payment
            $this->sendPaymentFailedNotification($tagihan, $notification);

            // Delete the tagihan record for failed payments
            $this->deleteFailedTagihan($tagihan);
        } catch (\Exception $e) {
            Log::error('Midtrans Webhook: Error in failed payment handler', [
                'order_id' => $tagihan->order_id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Handle expired payment
     */
    private function handleExpiredPayment($tagihan, $notification)
    {
        try {
            Log::info('Midtrans Webhook: Payment expired', [
                'order_id' => $tagihan->order_id,
                'user_id' => $tagihan->user_id
            ]);

            // Send notification to user about expired payment
            $this->sendPaymentExpiredNotification($tagihan, $notification);

            // Delete the tagihan record for expired payments
            $this->deleteFailedTagihan($tagihan);
        } catch (\Exception $e) {
            Log::error('Midtrans Webhook: Error in expired payment handler', [
                'order_id' => $tagihan->order_id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send payment success notification
     */
    private function sendPaymentSuccessNotification($tagihan, $notification)
    {
        $notificationService = app(PaymentNotificationService::class);
        $notificationService->sendPaymentSuccessNotification($tagihan, $notification);
    }

    /**
     * Send payment failed notification
     */
    private function sendPaymentFailedNotification($tagihan, $notification)
    {
        $notificationService = app(PaymentNotificationService::class);
        $notificationService->sendPaymentFailedNotification($tagihan, $notification);
    }

    /**
     * Send payment expired notification
     */
    private function sendPaymentExpiredNotification($tagihan, $notification)
    {
        $notificationService = app(PaymentNotificationService::class);
        $notificationService->sendPaymentExpiredNotification($tagihan, $notification);
    }

    /**
     * Delete failed tagihan record
     */
    private function deleteFailedTagihan($tagihan)
    {
        try {
            $orderId = $tagihan->order_id;
            $userId = $tagihan->user_id;

            // Log before deletion
            Log::info('Midtrans Webhook: Deleting failed tagihan record', [
                'order_id' => $orderId,
                'user_id' => $userId,
                'tagihan_id' => $tagihan->id
            ]);

            // Delete the tagihan record
            $tagihan->delete();

            Log::info('Midtrans Webhook: Failed tagihan record deleted successfully', [
                'order_id' => $orderId,
                'user_id' => $userId
            ]);
        } catch (\Exception $e) {
            Log::error('Midtrans Webhook: Error deleting failed tagihan record', [
                'order_id' => $tagihan->order_id,
                'tagihan_id' => $tagihan->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Verify webhook signature for security
     */
    private function verifyWebhookSignature(Request $request)
    {
        // Get the signature from request body
        $signature = $request->input('signature_key');

        if (!$signature) {
            return false;
        }

        // Get server key from settings
        $serverKey = SettingsHelper::getMidtransSettings()['server_key'];

        if (empty($serverKey)) {
            Log::warning('Midtrans Webhook: Server key not configured');
            return false;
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
            return false;
        }

        // Create expected signature using Midtrans formula: SHA512(order_id + status_code + gross_amount + ServerKey)
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        // Compare signatures
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Test webhook endpoint for debugging
     */
    public function testWebhook(Request $request)
    {
        Log::info('Midtrans Webhook: Test endpoint called', [
            'request_data' => $request->all(),
            'headers' => $request->headers->all()
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Test webhook received',
            'timestamp' => now()->toISOString(),
            'data' => $request->all()
        ]);
    }

    /**
     * Get webhook status and configuration
     */
    public function getWebhookStatus()
    {
        $isEnabled = SettingsHelper::isMidtransEnabled();
        $settings = SettingsHelper::getMidtransSettings();

        return response()->json([
            'enabled' => $isEnabled,
            'webhook_url' => $settings['webhook_url'] ?? null,
            'server_key_configured' => !empty($settings['server_key']),
            'client_key_configured' => !empty($settings['client_key']),
            'is_production' => $settings['is_production'] ?? false
        ]);
    }
}
