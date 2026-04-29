<?php

namespace App\Console\Commands;

use App\Services\OtpService;
use App\Services\WhatsAppBroadcastService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;

class TestWhatsAppApi extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:test {phone} {--message=Test message from Laravel}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test WhatsApp API with a phone number (go-whatsapp-web-multidevice v8+)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $phone   = $this->argument('phone');
        $message = $this->option('message');

        $this->info("Testing WhatsApp API (multi-device v8+)...");
        $this->info("Phone: {$phone}");
        $this->info("Message: {$message}");

        // Test 1: Check configuration
        $this->info("\n=== Configuration ===");
        $apiUrl   = Config::get('whatsapp.api_url');
        $timeout  = Config::get('whatsapp.timeout');
        $authType = Config::get('whatsapp.auth_type');
        $deviceId = Config::get('whatsapp.device_id');

        $this->info("API URL:   {$apiUrl}");
        $this->info("Timeout:   {$timeout}");
        $this->info("Auth Type: {$authType}");
        $this->info("Device ID: " . (empty($deviceId) ? '⚠️  KOSONG (tidak wajib jika single device)' : $deviceId));

        if (!$apiUrl) {
            $this->error("WhatsApp API URL not configured!");
            return Command::FAILURE;
        }

        // Test 2: Device status check via WhatsAppBroadcastService
        $this->info("\n=== Device Status Check ===");
        try {
            /** @var WhatsAppBroadcastService $waService */
            $waService = app(WhatsAppBroadcastService::class);

            $status = $waService->checkDeviceStatus();
            $this->info("Success:      " . ($status['success'] ? 'Yes' : 'No'));
            $this->info("Is Connected: " . ($status['is_connected'] ? 'Yes' : 'No'));
            $this->info("Is Logged In: " . ($status['is_logged_in'] ? 'Yes' : 'No'));
            $this->info("Message:      " . ($status['message'] ?? '-'));

            if (!$status['success']) {
                $this->warn("⚠️  Device mungkin tidak terhubung. Pesan mungkin gagal dikirim.");
            }
        } catch (\Exception $e) {
            $this->error("Device status exception: " . $e->getMessage());
        }

        // Test 3: Check WhatsApp number validity
        $this->info("\n=== Number Validity Check (/user/check) ===");
        try {
            $checkResult = $waService->checkWhatsAppNumber($phone);
            $this->info("Is Valid:    " . ($checkResult['is_valid'] ? 'Yes' : 'No'));
            $this->info("Is WhatsApp: " . ($checkResult['is_whatsapp'] ? 'Yes' : 'No'));
            $this->info("Message:     " . ($checkResult['message'] ?? '-'));
        } catch (\Exception $e) {
            $this->error("Number check exception: " . $e->getMessage());
        }

        // Test 4: Send direct message via WhatsAppBroadcastService
        $this->info("\n=== Direct Send Test (/send/message) ===");
        try {
            $result = $waService->sendOtpMessage($phone, $message);
            $this->info("Success: " . ($result['success'] ? 'Yes' : 'No'));
            $this->info("Response: " . json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } catch (\Exception $e) {
            $this->error("Send exception: " . $e->getMessage());
        }

        // Test 5: OTP Service full flow
        $this->info("\n=== OTP Service Full Flow ===");
        try {
            /** @var OtpService $otpService */
            $otpService = app(OtpService::class);
            $result = $otpService->sendOtp($phone, 'registration');
            $this->info("OTP Result: " . json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } catch (\Exception $e) {
            $this->error("OTP Service exception: " . $e->getMessage());
        }

        return Command::SUCCESS;
    }
}
