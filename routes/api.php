<?php

use App\Http\Controllers\WhatsAppController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// WhatsApp API Routes (go-whatsapp-web-multidevice v8+)
Route::prefix('whatsapp')->group(function () {
    Route::post('/send-message', [WhatsAppController::class, 'sendMessage']);
    Route::get('/check-number', [WhatsAppController::class, 'checkNumber']);
    Route::get('/device-status', [WhatsAppController::class, 'getDeviceStatus']);
});

// Payment Webhooks
Route::post('callback/midtrans', [\App\Http\Controllers\MidtransWebhookController::class, 'handle']);
Route::post('callback/bsi', [\App\Http\Controllers\BSIWebhookController::class, 'handle']);

// Guardian and Student Data
Route::get('/wali-santri', [\App\Http\Controllers\Api\WaliSantriController::class, 'index']);

// Payment History
Route::get('/payment-history', [\App\Http\Controllers\Api\PaymentController::class, 'history']);

