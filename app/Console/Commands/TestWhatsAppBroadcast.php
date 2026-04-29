<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\WhatsAppBroadcastService;
use Illuminate\Console\Command;

class TestWhatsAppBroadcast extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:test-broadcast {phone} {--user-id=} {--type=registration}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test WhatsApp broadcast functionality (registration or survey)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $phone = $this->argument('phone');
        $userId = $this->option('user-id');
        $type = $this->option('type');

        try {
            // Get user by ID or create a test user
            if ($userId) {
                $user = User::with(['jenjang', 'kategori'])->findOrFail($userId);
            } else {
                // Create a test user for demonstration
                $user = new User([
                    'id' => 999,
                    'full_name' => 'Test User',
                    'phone' => $phone,
                    'jenjang_id' => 1,
                    'kategori_id' => 1,
                ]);

                // Mock relationships
                $user->setRelation('jenjang', (object)['name' => 'SMP']);
                $user->setRelation('kategori', (object)['name' => 'Reguler']);
            }

            $this->info("Testing WhatsApp broadcast for user: {$user->full_name}");
            $this->info("Phone: {$user->phone}");
            $this->info("Type: {$type}");

            $broadcastService = new WhatsAppBroadcastService();

            if ($type === 'survey') {
                $result = $broadcastService->sendSurveyCompletion($user);
                $this->info("Testing survey completion broadcast...");
            } else {
                $result = $broadcastService->sendRegistrationSuccess($user);
                $this->info("Testing registration success broadcast...");
            }

            if ($result['success']) {
                $this->info("✅ WhatsApp broadcast sent successfully!");
                $this->line("Response: " . json_encode($result['data'] ?? []));
            } else {
                $this->error("❌ WhatsApp broadcast failed!");
                $this->error("Error: " . $result['message']);
            }
        } catch (\Exception $e) {
            $this->error("Exception occurred: " . $e->getMessage());
            $this->error("Trace: " . $e->getTraceAsString());
        }
    }
}
