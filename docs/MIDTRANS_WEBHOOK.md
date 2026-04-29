# Midtrans Webhook Implementation

## Overview

This document describes the implementation of Midtrans webhook functionality for payment verification in the PSB Laravel application.

## Features

-   ✅ Secure webhook signature verification
-   ✅ Automatic payment status updates
-   ✅ Comprehensive logging
-   ✅ Email and WhatsApp notifications
-   ✅ Database transaction safety
-   ✅ Error handling and recovery
-   ✅ Testing utilities

## Architecture

### Components

1. **MidtransWebhookController** - Main webhook handler
2. **VerifyMidtransWebhook** - Security middleware
3. **PaymentNotificationService** - Notification service
4. **TestMidtransWebhook** - Testing command
5. **Database Migration** - Additional fields for webhook data

### Database Schema

The `tagihans` table has been extended with the following fields:

```sql
- transaction_id (string, nullable)
- payment_type (string, nullable)
- settlement_time (timestamp, nullable)
- webhook_data (json, nullable)
- last_webhook_at (timestamp, nullable)
```

## API Endpoints

### Webhook Endpoints

| Endpoint                   | Method | Description           | Security               |
| -------------------------- | ------ | --------------------- | ---------------------- |
| `/webhook/midtrans`        | POST   | Main webhook handler  | Signature verification |
| `/webhook/midtrans/test`   | POST   | Test webhook endpoint | None                   |
| `/webhook/midtrans/status` | GET    | Webhook status check  | None                   |

### Usage Examples

#### Test Webhook

```bash
curl -X POST https://yourdomain.com/webhook/midtrans/test \
  -H "Content-Type: application/json" \
  -d '{
    "order_id": "FORM-1234567",
    "transaction_status": "settlement",
    "gross_amount": "50000"
  }'
```

#### Check Webhook Status

```bash
curl -X GET https://yourdomain.com/webhook/midtrans/status
```

## Configuration

### Environment Variables

Add these to your `.env` file:

```env
MIDTRANS_SERVER_KEY=your_server_key_here
MIDTRANS_CLIENT_KEY=your_client_key_here
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true
```

### Midtrans Dashboard Configuration

1. Login to your Midtrans dashboard
2. Go to Settings > Configuration
3. Set webhook URL to: `https://yourdomain.com/webhook/midtrans`
4. Enable payment notifications

## Security

### Signature Verification

The webhook uses HMAC-SHA512 signature verification:

```php
$expectedSignature = hash('sha512', $rawBody . $serverKey);
$isValid = hash_equals($expectedSignature, $receivedSignature);
```

### Security Features

-   ✅ Request signature verification
-   ✅ IP whitelisting (configurable)
-   ✅ Rate limiting (configurable)
-   ✅ Comprehensive logging
-   ✅ Error handling without data exposure

## Payment Status Mapping

| Midtrans Status         | Internal Status | Description          |
| ----------------------- | --------------- | -------------------- |
| `capture` + `accept`    | `paid`          | Payment successful   |
| `capture` + `challenge` | `challenge`     | Payment under review |
| `capture` + `deny`      | `failed`        | Payment denied       |
| `settlement`            | `paid`          | Payment settled      |
| `pending`               | `pending`       | Payment pending      |
| `deny`                  | `failed`        | Payment denied       |
| `cancel`                | `failed`        | Payment cancelled    |
| `expire`                | `failed`        | Payment expired      |
| `failure`               | `failed`        | Payment failed       |

## Notifications

### Email Notifications

The system sends email notifications for:

-   ✅ Payment success
-   ❌ Payment failure
-   ⏰ Payment expiration

### WhatsApp Notifications

WhatsApp notifications include:

-   Formatted messages with emojis
-   Payment details
-   Action instructions

### Notification Templates

#### Success Email

```
Subject: Pembayaran Berhasil - PSB Online

Halo [Name],

Pembayaran Anda telah berhasil diproses.

Detail Pembayaran:
• Order ID: [OrderID]
• Item: [ItemName]
• Jumlah: [Amount]
• Waktu: [DateTime]

Terima kasih telah melakukan pembayaran. Silakan lanjutkan proses pendaftaran Anda.

Salam,
Tim PSB Online
```

## Testing

### Manual Testing

Use the provided Artisan command:

```bash
# Test with random pending tagihan
php artisan midtrans:test-webhook

# Test with specific order ID
php artisan midtrans:test-webhook FORM-1234567

# Test different statuses
php artisan midtrans:test-webhook --status=settlement
php artisan midtrans:test-webhook --status=deny
php artisan midtrans:test-webhook --status=expire
```

### Automated Testing

```bash
# Run webhook tests
php artisan test --filter=MidtransWebhook

# Run notification tests
php artisan test --filter=PaymentNotification
```

## Monitoring

### Log Files

Webhook activities are logged in:

-   `storage/logs/laravel.log` - General application logs
-   `storage/logs/webhook.log` - Dedicated webhook logs (if configured)

### Log Levels

-   `INFO` - Successful webhook processing
-   `WARNING` - Security issues, missing data
-   `ERROR` - Processing failures, exceptions

### Key Metrics

Monitor these metrics:

-   Webhook success rate
-   Processing time
-   Error frequency
-   Notification delivery rate

## Troubleshooting

### Common Issues

#### 1. Signature Verification Failed

```
Error: Invalid signature
Solution: Check server key configuration
```

#### 2. Order Not Found

```
Error: Order not found
Solution: Verify order_id exists in database
```

#### 3. Database Transaction Failed

```
Error: Database transaction failed
Solution: Check database connection and constraints
```

### Debug Mode

Enable debug logging:

```php
// In config/logging.php
'channels' => [
    'webhook' => [
        'driver' => 'single',
        'path' => storage_path('logs/webhook.log'),
        'level' => 'debug',
    ],
],
```

## Deployment

### Production Checklist

-   [ ] Set `MIDTRANS_IS_PRODUCTION=true`
-   [ ] Configure webhook URL in Midtrans dashboard
-   [ ] Test webhook with real transactions
-   [ ] Monitor logs for errors
-   [ ] Set up notification delivery
-   [ ] Configure backup procedures

### Security Checklist

-   [ ] Verify signature validation is working
-   [ ] Test with invalid signatures
-   [ ] Configure IP whitelisting if needed
-   [ ] Set up rate limiting
-   [ ] Review log access permissions

## Maintenance

### Regular Tasks

1. **Monitor webhook logs** - Check for errors daily
2. **Verify signature keys** - Rotate keys periodically
3. **Test notifications** - Ensure delivery is working
4. **Update dependencies** - Keep Midtrans SDK updated
5. **Backup webhook data** - Regular database backups

### Performance Optimization

-   Use database indexing on `order_id`
-   Implement webhook caching if needed
-   Monitor memory usage during processing
-   Set up queue processing for high volume

## Support

For issues or questions:

1. Check the logs first
2. Test with the provided command
3. Verify Midtrans dashboard configuration
4. Contact development team

## Changelog

### Version 1.0.0

-   Initial webhook implementation
-   Signature verification
-   Payment status mapping
-   Email and WhatsApp notifications
-   Testing utilities
-   Comprehensive logging
