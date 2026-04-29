---
name: whatsapp_blast_skill
description: Guidelines for managing and debugging WhatsApp API and Blast features
---

# WhatsApp Blast Skill

This project utilizes a WhatsApp integration to send OTPs, notifications, and Broadcast/Blast messages to parents/guardians (`Wali`) and prospective students (`Santri`).

## Key Components
- `App\Http\Controllers\WhatsAppBlastController.php`: Manages the blast campaigns.
- `App\Http\Controllers\WhatsAppController.php`: Core API interactions with the WA provider.
- `App\Services\OtpService.php`: Manages PIN/OTP sending.
- `message_templates` table: Stores reusable text templates with dynamic variables like `{name}`, `{pin}`, `{link_pembayaran}`, etc.

## Guidelines
1. **Testing Environment:** 
   When the user asks you to implement a WA test flow or test blast, always ensure you use testing endpoints or dry-run checks. Verify that `phone` format begins correctly (usually replacing `0` with `62` or `+62`).
2. **Dynamic Variables:**
   If you add a new template variable (e.g., `{spp_amount}`), ensure you replace it in the string prior to pushing the notification to the Queue or the WA API. You typically use standard `str_replace` against a mapped array of user properties.
3. **Queue Configuration:**
   WhatsApp Blasts process thousands of rows. They must be queued heavily. Avoid synchronous loops parsing 1000+ numbers directly in the controller to prevent `504 Gateway Timeout` errors.
4. **Handling Opt-outs/Errors:**
   Gracefully handle cases where the receiving number is invalid, not on WA, or API tokens are currently invalid.
