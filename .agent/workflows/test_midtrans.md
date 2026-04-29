---
description: Test Midtrans Webhook Functionality Locally
---

# Workflow: Test Midtrans Webhook

Because the project handles payments via Midtrans, it's critical to simulate webhooks accurately during local testing.

## 1. Expose Local Server
You need a tunneling service (like Ngrok or Expose) to expose your local Laragon environment to the internet.
// turbo
1. Run: `ngrok http 8000` (assuming your local dev server is running on port 8000, e.g. via `php artisan serve`).
2. Copy the generated `https` forwarding URL (`https://xxxx-xxxx-xxxx.ngrok-free.app`).

## 2. Generate Notification Payload
You can test the webhook logic without actually hitting Midtrans by using the `/webhook/midtrans/test` route.

## 3. Run Fake Payload
1. Prepare a standard Midtrans JSON payload (e.g., `transaction_status: "settlement"`, `order_id: "TAGIHAN-XXXX"`).
2. Either POST it directly to `https://<YOUR-NGROK-URL>/webhook/midtrans` using Postman/cURL, OR
3. If checking standard payment completion, trigger a dummy controller request that calls `\App\Http\Controllers\MidtransWebhookController::class, 'handleWebhook'`.

## 4. Verify Side-Effects
Check the database:
1. `tagihans` table -> `status` should be 'paid'.
2. `terms` table -> `paid_amount` and `outstanding_amount` should perfectly recalculate based on standard or partial payments. 
