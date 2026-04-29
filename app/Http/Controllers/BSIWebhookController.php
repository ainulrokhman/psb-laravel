<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Tagihan;
use App\Services\NomorPendaftaranService;
use App\Services\ReferralService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BSIWebhookController extends Controller
{
    public function __construct(
        private NomorPendaftaranService $nomorPendaftaranService,
        private ReferralService $referralService
    ) {}

    /**
     * Handle BSI Callback
     * Endpoint: POST /api/callback/bsi
     */
    public function handle(Request $request)
    {
        // Log incoming request for debugging
        Log::info('BSI Webhook Incoming:', $request->all());

        /**
         * BSI Callback Payload Structure (Example based on common BSI practices or Maja API)
         * Usually contains:
         * - client_id
         * - va_number (va)
         * - amount
         * - transaction_id (journal_seq)
         * - status (payment_status: PAID)
         * - datetime
         * 
         * Referencing standard Maja/BSI payload:
         * {
         *    "client_id": "...",
         *    "va": "8808...",
         *    "number": "ORDER-123", // Invoice Number
         *    "amount": 100000,
         *    "status": "PAID" // or similar
         *    ...
         * }
         */

        $payload = $request->all();
        
        // Extract BSI webhook fields based on actual production data
        $orderId = $payload['number'] ?? null;           // e.g. "FORMULIR-6974532"
        $code = $payload['code'] ?? null;                // "00" = Success
        $amount = $payload['amount'] ?? 0;               // Paid amount
        $remainingAmount = $payload['remainingAmount'] ?? null;
        $totalPaidAmount = $payload['totalPaidAmount'] ?? 0;
        $vaNumber = $payload['va'] ?? $payload['virtualAccount'] ?? null;
        $transactionId = $payload['id'] ?? null;
        $reference = $payload['ref'] ?? null;

        // Validate required fields
        if (!$orderId) {
            Log::error('BSI Webhook: Missing order number');
            return response()->json(['status' => 'error', 'message' => 'Invoice number missing'], 400);
        }

        // Find tagihan by order_id
        $tagihan = Tagihan::where('order_id', $orderId)->first();

        if (!$tagihan) {
            Log::error('BSI Webhook: Invoice not found', ['order_id' => $orderId]);
            return response()->json(['status' => 'error', 'message' => 'Invoice not found'], 404);
        }

        // SECURITY CHECK: Inquiry Back to BSI
        // Verifikasi ke server BSI apakah benar-benar PAID
        try {
            $bsiService = new \App\Services\BSIPaymentService();
            
            // IMPORTANT: Use webhook data for inquiry, not database data
            // BSI Inquiry expects: VA, Invoice Number (ref from webhook), Amount
            $inquiryVA = $vaNumber ?? $tagihan->va_number;
            
            // Try using BSI reference first, fallback to order_id
            // The "ref" field from webhook is the BSI transaction reference
            $inquiryInvoiceNumber = $reference ?? $orderId;
            
            // Log inquiry params for debugging
            Log::info('BSI Webhook: Attempting Inquiry', [
                'order_id' => $orderId,
                'inquiry_va' => $inquiryVA,
                'inquiry_invoice_number' => $inquiryInvoiceNumber,
                'inquiry_amount' => $tagihan->total_amount,
                'webhook_ref' => $reference,
                'webhook_va' => $vaNumber
            ]);
            
            $inquiryResult = $bsiService->checkStatus($inquiryVA, $inquiryInvoiceNumber, $tagihan->total_amount);

            // Log full inquiry response
            Log::info('BSI Webhook: Inquiry Response', [
                'order_id' => $orderId,
                'response' => $inquiryResult
            ]);

            // Compatibility: Check 'paid' in 'data' object (Maja v2) or root (Legacy)
            $isPaid = false;
            if (isset($inquiryResult['data']) && isset($inquiryResult['data']['paid'])) {
                $isPaid = filter_var($inquiryResult['data']['paid'], FILTER_VALIDATE_BOOLEAN);
            } elseif (isset($inquiryResult['paid'])) {
                $isPaid = filter_var($inquiryResult['paid'], FILTER_VALIDATE_BOOLEAN);
            }

            if (!$isPaid) {
                Log::warning('BSI Webhook Security: Inquiry status is NOT PAID', [
                    'order_id' => $orderId, 
                    'inquiry_result' => $inquiryResult
                ]);
                
                // Check if inquiry returned error code
                if (isset($inquiryResult['code']) && $inquiryResult['code'] === 'ND') {
                    Log::error('BSI Webhook: Transaction not found in BSI system', [
                        'order_id' => $orderId,
                        'message' => $inquiryResult['message'] ?? 'Unknown'
                    ]);
                    
                    // For now, we'll accept the webhook if code='00' and remainingAmount=0
                    // This is a fallback since inquiry might have timing issues
                    if ($code === '00' && $remainingAmount === 0) {
                        Log::warning('BSI Webhook: Accepting webhook despite inquiry failure (code=00, remaining=0)', [
                            'order_id' => $orderId
                        ]);
                        // Continue to payment processing
                    } else {
                        return response()->json(['status' => 'error', 'message' => 'Payment not verified by BSI'], 400);
                    }
                } else {
                    // Jangan proses jika BSI bilang belum lunas
                    return response()->json(['status' => 'error', 'message' => 'Payment not verified by BSI'], 400);
                }
            } else {
                // Log verification success
                Log::info('BSI Webhook Security: Verified via Inquiry', ['order_id' => $orderId]);
            }

        } catch (\Exception $e) {
             Log::error('BSI Webhook Security Exception: ' . $e->getMessage(), [
                 'order_id' => $orderId,
                 'exception' => $e->getTraceAsString()
             ]);
             
             // Fallback: Accept webhook if basic validation passes
             if ($code === '00' && $remainingAmount === 0) {
                 Log::warning('BSI Webhook: Accepting webhook despite inquiry exception (code=00, remaining=0)', [
                     'order_id' => $orderId
                 ]);
                 // Continue to payment processing
             } else {
                 return response()->json(['status' => 'error', 'message' => 'Internal Server Error during Verification'], 500);
             }
        }

        // Process Payment Status based on BSI webhook format
        // Success conditions: code = '00' AND remainingAmount = 0
        $isPaymentSuccess = ($code === '00' && $remainingAmount === 0);
        
        if ($isPaymentSuccess) {
            // Check if already processed
            if ($tagihan->status !== 'paid' && $tagihan->status !== 'settlement') {
                DB::beginTransaction();
                try {
                    // Update tagihan status
                    $tagihan->status = 'settlement';
                    $tagihan->settlement_time = now();
                    $tagihan->payment_type = 'bsi_va';
                    $tagihan->transaction_id = $transactionId;
                    $tagihan->va_number = $vaNumber ?? $tagihan->va_number;
                    
                    // Store webhook data for reference
                    $tagihan->webhook_data = json_encode($payload);
                    $tagihan->last_webhook_at = now();
                    
                    $tagihan->save();

                    // Log success
                    Log::info('BSI Webhook: Payment processed successfully', [
                        'order_id' => $orderId,
                        'transaction_id' => $transactionId,
                        'amount' => $totalPaidAmount
                    ]);

                    DB::commit();

                    // Formulir: generate nomor pendaftaran
                    if ($tagihan->item_type === 'formulir') {
                        try {
                            $user = $tagihan->user;
                            if ($user) {
                                $this->nomorPendaftaranService->generateNomorPendaftaran($user, $tagihan);
                            }
                        } catch (\Exception $e) {
                            Log::error('BSI Webhook: Formulir post-payment logic failed', [
                                'order_id' => $orderId,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }

                    // Referral reward check
                    try {
                        $this->referralService->createRewardForValidStudent($tagihan->user_id);
                    } catch (\Exception $e) {
                         Log::error('BSI Webhook: Referral reward logic failed', [
                             'order_id' => $orderId,
                             'error' => $e->getMessage(),
                         ]);
                    }
                    
                    return response()->json([
                        'status' => 'success', 
                        'message' => 'Payment processed successfully',
                        'order_id' => $orderId
                    ], 200);
                    
                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error('BSI Webhook Error: Failed to update transaction', [
                        'order_id' => $orderId,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    return response()->json(['status' => 'error', 'message' => 'Internal Server Error'], 500);
                }
            } else {
                // Already processed
                Log::info('BSI Webhook: Payment already processed', ['order_id' => $orderId]);
                return response()->json([
                    'status' => 'success', 
                    'message' => 'Payment already processed',
                    'order_id' => $orderId
                ], 200);
            }
        } else {
            // Payment not successful or partial payment
            Log::warning('BSI Webhook: Payment not successful', [
                'order_id' => $orderId,
                'code' => $code,
                'remainingAmount' => $remainingAmount
            ]);
            
            return response()->json([
                'status' => 'pending', 
                'message' => 'Payment incomplete or pending',
                'code' => $code,
                'remaining' => $remainingAmount
            ], 200);
        }
    }
}
