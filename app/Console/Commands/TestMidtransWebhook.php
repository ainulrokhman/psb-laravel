<?php

namespace App\Console\Commands;

use App\Models\Tagihan;
use App\Models\User;
use App\Services\PaymentNotificationService;
use App\Http\Controllers\MidtransWebhookController;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TestMidtransWebhook extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'midtrans:test-webhook {order_id?} {--status=settlement}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Midtrans webhook functionality with sample data';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $orderId = $this->argument('order_id');
        $status = $this->option('status');

        if (!$orderId) {
            // Find a random tagihan for testing
            $tagihan = Tagihan::where('status', 'pending')->first();
            if (!$tagihan) {
                $this->error('No pending tagihan found. Please create a tagihan first.');
                return 1;
            }
            $orderId = $tagihan->order_id;
        } else {
            $tagihan = Tagihan::where('order_id', $orderId)->first();
            if (!$tagihan) {
                $this->error("Tagihan with order ID '{$orderId}' not found.");
                return 1;
            }
        }

        $this->info("Testing webhook for order ID: {$orderId}");
        $this->info("Current status: {$tagihan->status}");
        $this->info("Testing with status: {$status}");

        // Create sample webhook data
        $webhookData = $this->createSampleWebhookData($orderId, $status, $tagihan->amount);

        // Test webhook processing directly
        try {
            $controller = app(MidtransWebhookController::class);
            $request = Request::create('/webhook/midtrans', 'POST', $webhookData);

            // Simulate Midtrans notification object
            $notification = new \stdClass();
            $notification->order_id = $webhookData['order_id'];
            $notification->transaction_status = $webhookData['transaction_status'];
            $notification->fraud_status = $webhookData['fraud_status'] ?? null;
            $notification->payment_type = $webhookData['payment_type'] ?? null;
            $notification->gross_amount = $webhookData['gross_amount'] ?? null;
            $notification->transaction_id = $webhookData['transaction_id'] ?? null;
            $notification->settlement_time = $webhookData['settlement_time'] ?? null;

            // Process the webhook data directly
            $this->processWebhookData($tagihan, $notification);

            $this->info('✅ Webhook processing successful!');
            $this->info('Tagihan status updated to: ' . $tagihan->fresh()->status);
        } catch (\Exception $e) {
            $this->error('❌ Webhook processing failed!');
            $this->error('Error: ' . $e->getMessage());
        }

        // Test notification service
        $this->info("\nTesting notification service...");
        $notificationService = app(PaymentNotificationService::class);

        switch ($status) {
            case 'settlement':
                $result = $notificationService->sendPaymentSuccessNotification($tagihan);
                $this->info($result ? '✅ Success notification sent' : '❌ Success notification failed');
                break;
            case 'deny':
            case 'cancel':
                $result = $notificationService->sendPaymentFailedNotification($tagihan);
                $this->info($result ? '✅ Failed notification sent' : '❌ Failed notification failed');
                break;
            case 'expire':
                $result = $notificationService->sendPaymentExpiredNotification($tagihan);
                $this->info($result ? '✅ Expired notification sent' : '❌ Expired notification failed');
                break;
        }

        // Test webhook status endpoint
        $this->info("\nTesting webhook status endpoint...");
        try {
            $controller = app(MidtransWebhookController::class);
            $request = Request::create('/webhook/midtrans/status', 'GET');
            $response = $controller->getWebhookStatus();

            $this->info('✅ Webhook status test successful!');
            $this->info('Status Response: ' . $response->getContent());
        } catch (\Exception $e) {
            $this->error('❌ Webhook status test failed!');
            $this->error('Error: ' . $e->getMessage());
        }

        return 0;
    }

    /**
     * Create sample webhook data
     */
    private function createSampleWebhookData($orderId, $status, $amount)
    {
        $baseData = [
            'transaction_time' => now()->format('Y-m-d H:i:s'),
            'transaction_status' => $status,
            'transaction_id' => 'TEST-' . time(),
            'order_id' => $orderId,
            'gross_amount' => (string) $amount,
            'payment_type' => 'credit_card',
            'fraud_status' => $status === 'settlement' ? 'accept' : 'deny',
            'status_message' => 'midtrans payment notification',
            'merchant_id' => 'G123456789',
            'currency' => 'IDR',
            'settlement_time' => $status === 'settlement' ? now()->format('Y-m-d H:i:s') : null,
        ];

        // Add status-specific data
        switch ($status) {
            case 'settlement':
                $baseData['approval_code'] = '123456';
                break;
            case 'deny':
                $baseData['status_message'] = 'Payment denied by bank';
                break;
            case 'cancel':
                $baseData['status_message'] = 'Payment cancelled by user';
                break;
            case 'expire':
                $baseData['status_message'] = 'Payment expired';
                break;
        }

        return $baseData;
    }

    /**
     * Process webhook data and update tagihan
     */
    private function processWebhookData($tagihan, $notification)
    {
        try {
            \DB::beginTransaction();

            $oldStatus = $tagihan->status;
            $newStatus = $this->mapTransactionStatus($notification->transaction_status, $notification->fraud_status);

            // Update tagihan status
            $tagihan->status = $newStatus;
            $tagihan->payment_type = $notification->payment_type ?? null;
            $tagihan->transaction_id = $notification->transaction_id ?? null;
            $tagihan->settlement_time = $notification->settlement_time ?? null;
            $tagihan->last_webhook_at = now();
            $tagihan->webhook_data = [
                'transaction_status' => $notification->transaction_status,
                'fraud_status' => $notification->fraud_status,
                'payment_type' => $notification->payment_type ?? null,
                'gross_amount' => $notification->gross_amount ?? null,
                'transaction_id' => $notification->transaction_id ?? null,
                'settlement_time' => $notification->settlement_time ?? null,
                'webhook_received_at' => now()->toISOString()
            ];
            $tagihan->save();

            \DB::commit();

            $this->info("Status updated: {$oldStatus} → {$newStatus}");
            return true;
        } catch (\Exception $e) {
            \DB::rollBack();
            throw $e;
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
}
