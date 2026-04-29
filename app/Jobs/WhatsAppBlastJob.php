<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\WhatsAppBroadcastService;
use App\Services\SpintaxService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class WhatsAppBlastJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userId;
    protected $minDelaySeconds;
    protected $maxDelaySeconds;
    protected $jobId;
    protected $spintaxService;
    protected $whatsappService;

    /**
     * Create a new job instance.
     */
    public function __construct(int $userId, int $minDelaySeconds, int $maxDelaySeconds, string $jobId)
    {
        $this->userId = $userId;
        $this->minDelaySeconds = $minDelaySeconds;
        $this->maxDelaySeconds = $maxDelaySeconds;
        $this->jobId = $jobId;
        $this->spintaxService = app(SpintaxService::class);
        $this->whatsappService = app(WhatsAppBroadcastService::class);
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Load user from database
            $user = User::find($this->userId);
            if (!$user) {
                Log::error('User not found for WhatsApp blast job', [
                    'user_id' => $this->userId,
                    'job_id' => $this->jobId
                ]);
                return;
            }

            // Update job status to processing
            $this->updateJobStatus('processing', [
                'user_id' => $user->id,
                'user_name' => $user->full_name,
                'phone' => $user->phone
            ]);

            // Check if WhatsApp number is valid before sending
            $phone = $user->phone;
            if (!str_starts_with($phone, '62')) {
                if (str_starts_with($phone, '0')) {
                    $phone = '62' . substr($phone, 1);
                } else {
                    $phone = '62' . $phone;
                }
            }

            // Validate WhatsApp number
            $validationResult = $this->whatsappService->checkWhatsAppNumber($phone);

            if (!$validationResult['is_valid'] || !$validationResult['is_whatsapp']) {
                $this->updateJobStatus('failed', [
                    'user_id' => $user->id,
                    'user_name' => $user->full_name,
                    'phone' => $user->phone,
                    'reason' => 'Nomor WhatsApp tidak valid: ' . $validationResult['message']
                ]);

                Log::info('WhatsApp number validation failed, skipping user', [
                    'job_id' => $this->jobId,
                    'user_id' => $user->id,
                    'phone' => $user->phone,
                    'validation_result' => $validationResult
                ]);

                return; // Skip this user
            }

            // Calculate random delay
            $userDelay = rand($this->minDelaySeconds, $this->maxDelaySeconds);

            // Apply delay
            if ($userDelay > 0) {
                sleep($userDelay);
            }

            // Create spintax message
            $message = $this->createBlastMessage($user);

            // Send message
            $result = $this->whatsappService->sendBlastMessage($user, $message);

            if ($result['success']) {
                $this->updateJobStatus('completed', [
                    'user_id' => $user->id,
                    'user_name' => $user->full_name,
                    'phone' => $user->phone,
                    'message' => 'Berhasil dikirim'
                ]);

                Log::info('WhatsApp blast message sent successfully', [
                    'job_id' => $this->jobId,
                    'user_id' => $user->id,
                    'phone' => $user->phone
                ]);
            } else {
                $this->updateJobStatus('failed', [
                    'user_id' => $user->id,
                    'user_name' => $user->full_name,
                    'phone' => $user->phone,
                    'reason' => $result['message'] ?? 'Gagal mengirim pesan'
                ]);

                Log::error('WhatsApp blast message failed', [
                    'job_id' => $this->jobId,
                    'user_id' => $user->id,
                    'phone' => $user->phone,
                    'error' => $result['message'] ?? 'Unknown error'
                ]);
            }
        } catch (\Exception $e) {
            // Load user for error reporting
            $user = User::find($this->userId);

            $this->updateJobStatus('failed', [
                'user_id' => $user ? $user->id : $this->userId,
                'user_name' => $user ? $user->full_name : 'Unknown',
                'phone' => $user ? $user->phone : 'Unknown',
                'reason' => 'Error: ' . $e->getMessage()
            ]);

            Log::error('WhatsApp blast job failed', [
                'job_id' => $this->jobId,
                'user_id' => $this->userId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e; // Re-throw to mark job as failed
        }
    }

    /**
     * Create blast message using spintax
     */
    private function createBlastMessage(User $user): string
    {
        // Format phone number for display (remove country code if present)
        $displayPhone = $user->phone;
        if (str_starts_with($displayPhone, '62')) {
            $displayPhone = '0' . substr($displayPhone, 2);
        }

        $spintaxTemplate = "📢 *SISTEM PENERIMAAN MURID BARU SMP ISTIQOMAH SAMBAS PURBALINGGA BOARDING SCHOOL* 📢\n\n";
        $spintaxTemplate .= "{Assalamu'alaikum Wr. Wb.|Assalamu'alaikum|Selamat pagi|Selamat siang|Selamat sore|Selamat malam}\n\n";
        $spintaxTemplate .= "Bapak/Ibu Wali Murid *{$user->full_name}*\n\n";
        $spintaxTemplate .= "{Dengan ini kami informasikan|Kami ingin menginformasikan|Kami memberitahukan|Kami mengabarkan|Kami sampaikan|Kami beritahukan|Kami informasikan|Kami kabarkan} bahwa sistem Penerimaan Murid Baru (SPMB) SMP Istiqomah Sambas Purbalingga Boarding School sudah dapat diakses mulai hari Senin, 13 Oktober 2025 melalui website resmi sekolah yaitu :\n";
        $spintaxTemplate .= "✨ *spmb.yisambas.sch.id* ✨\n\n";
        $spintaxTemplate .= "🔑 *Akun & Password untuk login ke website pendaftaran:*\n\n";
        $spintaxTemplate .= "📱 *Nomor HP :* {$displayPhone}\n";
        $spintaxTemplate .= "🔐 *PIN :* {$user->pin}\n\n";
        $spintaxTemplate .= "✨ *Keistimewaan Jalur khusus Pesdik MI Istiqomah Sambas Purbalingga :*\n\n";
        $spintaxTemplate .= "1️⃣ Calon murid yang mendaftar melalui website akan *{OTOMATIS DITERIMA|LANGSUNG DITERIMA|PASTI DITERIMA}*.\n\n";
        $spintaxTemplate .= "2️⃣ Mendapatkan potongan *Rp850.000,-* pada Biaya Sumbangan Pengembangan Institusi (SPI).\n\n";
        $spintaxTemplate .= "📍 *{Segera|Cepat|Langsung} manfaatkan kesempatan istimewa ini dengan melakukan pendaftaran melalui website kami ditanggal 13 Oktober - 28 Oktober 2025*\n\n";
        $spintaxTemplate .= "📞 *Jika ada yang ditanyakan terkait informasi SPMB kami silahkan bisa menghubungi humas SPMB :*\n";
        $spintaxTemplate .= "📱 085236444401\n";
        $spintaxTemplate .= "📱 089620319336\n\n";
        $spintaxTemplate .= "{Terima kasih atas perhatian dan kerja samanya|Terima kasih banyak|Terima kasih atas perhatiannya|Mohon maaf jika ada kesalahan|Wassalamu'alaikum Wr. Wb.|Wassalamu'alaikum|Salam hormat|Hormat kami}.\n\n";
        $spintaxTemplate .= "{Wassalamu'alaikum Wr. Wb.|Wassalamu'alaikum|Salam hormat|Hormat kami}\n\n";
        $spintaxTemplate .= "🙏 *Humas SPMB SMPISBS PBG*";

        return $this->spintaxService->generate($spintaxTemplate);
    }

    /**
     * Update job status in cache
     */
    private function updateJobStatus(string $status, array $data = []): void
    {
        $cacheKey = "whatsapp_blast_job_{$this->jobId}";
        $jobData = Cache::get($cacheKey, [
            'job_id' => $this->jobId,
            'status' => 'pending',
            'total_users' => 0,
            'completed' => 0,
            'failed' => 0,
            'results' => []
        ]);

        $jobData['status'] = $status;
        $jobData['results'][] = array_merge($data, [
            'status' => $status,
            'timestamp' => now()->toISOString()
        ]);

        if ($status === 'completed') {
            $jobData['completed']++;
        } elseif ($status === 'failed') {
            $jobData['failed']++;
        }

        Cache::put($cacheKey, $jobData, 3600); // Store for 1 hour
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        // Load user for error reporting
        $user = User::find($this->userId);

        $this->updateJobStatus('failed', [
            'user_id' => $user ? $user->id : $this->userId,
            'user_name' => $user ? $user->full_name : 'Unknown',
            'phone' => $user ? $user->phone : 'Unknown',
            'reason' => 'Job failed: ' . $exception->getMessage()
        ]);

        Log::error('WhatsApp blast job failed permanently', [
            'job_id' => $this->jobId,
            'user_id' => $this->userId,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);
    }
}
