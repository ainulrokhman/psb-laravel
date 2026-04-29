<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\MessageTemplate;
use App\Services\WhatsApp\WhatsAppBlastService;
use App\Services\WhatsAppBroadcastService;
use App\Services\SpintaxService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class WhatsAppBlastSimpleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $minDelaySeconds;
    protected $maxDelaySeconds;
    protected $roleIds;
    protected $templateId;
    protected $batchId;
    protected $jenjangId;
    protected $paymentStatus;
    protected $userIds;
    protected $spintaxService;
    protected $whatsappService;  // backward compat (broadcast/notifications)
    protected $blastService;     // cek nomor + kirim blast

    /**
     * Create a new job instance.
     */
    public function __construct(int $minDelaySeconds, int $maxDelaySeconds, array $roleIds = null, int $templateId = null, string $batchId = null, int $jenjangId = null, string $paymentStatus = null, array $userIds = null)
    {
        $this->minDelaySeconds = $minDelaySeconds;
        $this->maxDelaySeconds = $maxDelaySeconds;
        $this->roleIds         = $roleIds;
        $this->templateId      = $templateId;
        $this->batchId         = $batchId ?: ('whatsapp_blast_' . uniqid());
        $this->jenjangId       = $jenjangId;
        $this->paymentStatus   = $paymentStatus ? strtolower($paymentStatus) : null;
        $this->userIds         = $userIds;
        $this->spintaxService  = app(SpintaxService::class);
        $this->whatsappService = app(WhatsAppBroadcastService::class);
        $this->blastService    = app(WhatsAppBlastService::class);
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Get users based on user_ids (if provided) or role selection and filters
            $query = User::whereNotNull('phone');

            // If user_ids are provided, use only those users
            if (!empty($this->userIds) && is_array($this->userIds)) {
                $userIds = array_filter(array_map('intval', $this->userIds));
                if (!empty($userIds)) {
                    $query->whereIn('id', $userIds);
                }
            } else {
                // Get users based on role selection and filters (backward compatibility)
                if ($this->roleIds && !empty($this->roleIds)) {
                    $query->whereIn('role_id', $this->roleIds);
                } else {
                    // Default to santri users for backward compatibility
                    $query->where('role_id', 2); // Santri role
                }

                // Apply optional jenjang filter
                if (!empty($this->jenjangId)) {
                    $query->where('jenjang_id', intval($this->jenjangId));
                }

                // Apply optional payment status filter (formulir)
                if (!empty($this->paymentStatus)) {
                    $status = $this->paymentStatus;
                    if ($status === 'paid') {
                        $query->whereHas('tagihans', function ($q) {
                            $q->where('item_type', 'formulir')->whereIn('status', ['paid', 'settlement']);
                        });
                    } elseif ($status === 'unpaid') {
                        $query->where(function ($q) {
                            $q->whereDoesntHave('tagihans', function ($tq) {
                                $tq->where('item_type', 'formulir');
                            })->orWhereHas('tagihans', function ($tq) {
                                $tq->where('item_type', 'formulir')->whereNotIn('status', ['paid', 'settlement']);
                            });
                        });
                    } elseif (in_array($status, ['pending', 'failed', 'expired', 'settlement'])) {
                        $query->whereHas('tagihans', function ($q) use ($status) {
                            $q->where('item_type', 'formulir')->where('status', $status);
                        });
                    }
                }
            }

            $totalUsers = $query->count();

            if ($totalUsers === 0) {
                Log::warning('No users found for WhatsApp blast', [
                    'role_ids' => $this->roleIds
                ]);
                return;
            }

            // Initialize batch status
            $this->initializeBatchStatus($totalUsers);

            Log::info('Starting WhatsApp blast simple job', [
                'batch_id' => $this->batchId,
                'role_ids' => $this->roleIds,
                'user_ids' => !empty($this->userIds) ? $this->userIds : 'all',
                'total_users' => $totalUsers,
                'min_delay' => $this->minDelaySeconds,
                'max_delay' => $this->maxDelaySeconds,
                'jenjang_id' => $this->jenjangId,
                'payment_status' => $this->paymentStatus
            ]);

            $successCount = 0;
            $failedCount = 0;

            // Process users in chunks to avoid memory issues
            $query->chunk(10, function ($users) use (&$successCount, &$failedCount) {
                foreach ($users as $user) {
                    // Check cancellation flag before processing each user
                    if ($this->isCancelled()) {
                        $this->markCancelled();
                        return false; // Stop further chunk processing
                    }
                    try {
                        // Validate WhatsApp number — blastService handles phone normalization internally
                        $validationResult = $this->blastService->checkWhatsAppNumber($user->phone);

                        if (!$validationResult['is_valid'] || !$validationResult['is_whatsapp']) {
                            $failedCount++;
                            $this->updateJobStatus('failed', [
                                'user_id' => $user->id,
                                'user_name' => $user->full_name,
                                'phone' => $user->phone,
                                'reason' => 'Nomor WhatsApp tidak valid: ' . $validationResult['message']
                            ]);

                            Log::info('WhatsApp number validation failed, skipping user', [
                                'batch_id' => $this->batchId,
                                'user_id' => $user->id,
                                'phone' => $user->phone,
                                'validation_result' => $validationResult
                            ]);

                            continue; // Skip this user
                        }

                        // Calculate random delay
                        $userDelay = rand($this->minDelaySeconds, $this->maxDelaySeconds);

                        // Apply delay
                        if ($userDelay > 0) {
                            // During delay, also check for cancellation quickly in smaller steps
                            $slept = 0;
                            while ($slept < $userDelay) {
                                if ($this->isCancelled()) {
                                    $this->markCancelled();
                                    return false;
                                }
                                sleep(1);
                                $slept++;
                            }
                        }

                        // Create spintax message
                        $message = $this->createBlastMessage($user);

                        // Send message via blastService
                        $result = $this->blastService->sendBlastMessage($user, $message);

                        if ($result['success']) {
                            $successCount++;
                            $this->updateJobStatus('progress_completed', [
                                'user_id' => $user->id,
                                'user_name' => $user->full_name,
                                'phone' => $user->phone,
                                'message' => 'Berhasil dikirim'
                            ]);

                            Log::info('WhatsApp blast message sent successfully', [
                                'batch_id' => $this->batchId,
                                'user_id' => $user->id,
                                'phone' => $user->phone
                            ]);
                        } else {
                            $failedCount++;
                            $this->updateJobStatus('progress_failed', [
                                'user_id' => $user->id,
                                'user_name' => $user->full_name,
                                'phone' => $user->phone,
                                'reason' => $result['message'] ?? 'Gagal mengirim pesan'
                            ]);

                            Log::error('WhatsApp blast message failed', [
                                'batch_id' => $this->batchId,
                                'user_id' => $user->id,
                                'phone' => $user->phone,
                                'error' => $result['message'] ?? 'Unknown error'
                            ]);
                        }
                    } catch (\Exception $e) {
                        $failedCount++;
                        $this->updateJobStatus('progress_failed', [
                            'user_id' => $user->id,
                            'user_name' => $user->full_name,
                            'phone' => $user->phone,
                            'reason' => 'Error: ' . $e->getMessage()
                        ]);

                        Log::error('WhatsApp blast job failed for user', [
                            'batch_id' => $this->batchId,
                            'user_id' => $user->id,
                            'phone' => $user->phone,
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString()
                        ]);
                    }
                }
            });

            // If cancelled, don't override with finished
            if ($this->isCancelled()) {
                return;
            }

            // Update final status
            $this->updateJobStatus('finished', [
                'total_users' => $totalUsers,
                'success_count' => $successCount,
                'failed_count' => $failedCount,
                'completed_at' => now()->toISOString()
            ]);

            Log::info('WhatsApp blast simple job completed', [
                'batch_id' => $this->batchId,
                'total_users' => $totalUsers,
                'success_count' => $successCount,
                'failed_count' => $failedCount
            ]);
        } catch (\Exception $e) {
            Log::error('WhatsApp blast simple job encountered an error', [
                'batch_id' => $this->batchId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Record failure event without changing overall status
            $this->updateJobStatus('job_failed', [
                'reason' => 'Job error: ' . $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Replace template variables with user data
     */
    private function replaceTemplateVariables(string $content, $user): string
    {
        // Replace basic user variables
        $content = str_replace('{user_name}', $user->full_name ?? 'Nama User', $content);

        // Use actual phone number from database without modification
        $userPhone = $user->phone ?? '081234567890';
        $content = str_replace('{user_phone}', $userPhone, $content);
        $content = str_replace('{phone}', $userPhone, $content); // Support both {user_phone} and {phone}

        $content = str_replace('{user_pin}', $user->pin ?? '123456', $content);
        $content = str_replace('{user_email}', $user->email ?? 'user@example.com', $content);

        // Handle role safely
        $userRole = 'User';
        if (is_object($user) && isset($user->role) && is_object($user->role)) {
            $userRole = $user->role->name ?? 'User';
        } elseif (is_object($user) && isset($user->role_id)) {
            // If role is not loaded, try to get role name
            $role = \App\Models\Role::find($user->role_id);
            $userRole = $role ? $role->name : 'User';
        }
        $content = str_replace('{user_role}', $userRole, $content);

        // Replace referral code - get from relationship
        $referralCode = 'Tidak ada kode referral';
        if (method_exists($user, 'getActiveReferralCode')) {
            $activeCode = $user->getActiveReferralCode();
            if ($activeCode) {
                $referralCode = $activeCode;
            }
        }
        $content = str_replace('{user_referral_code}', $referralCode, $content);

        // Replace additional variables if they exist
        $content = str_replace('{total_referrals}', $user->total_referrals ?? '0', $content);
        $content = str_replace('{successful_referrals}', $user->successful_referrals ?? '0', $content);
        $content = str_replace('{total_reward}', $user->total_reward ?? '0', $content);
        $content = str_replace('{monthly_reward}', $user->monthly_reward ?? '0', $content);
        $content = str_replace('{ranking}', $user->ranking ?? 'N/A', $content);

        return $content;
    }

    /**
     * Create blast message using spintax
     */
    private function createBlastMessage(User $user): string
    {
        // Check if template is selected
        if ($this->templateId) {
            $template = MessageTemplate::find($this->templateId);
            if ($template && $template->is_active) {
                // Use selected template
                $content = $template->content;

                // Replace all variables using centralized method
                $content = $this->replaceTemplateVariables($content, $user);

                // Generate spintax if template contains spintax syntax
                if (strpos($content, '{') !== false && strpos($content, '}') !== false) {
                    return $this->spintaxService->generate($content);
                }

                return $content;
            }
        }

        // Use default template if no template selected or template not found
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
     * Initialize batch status in cache
     */
    private function initializeBatchStatus(int $totalUsers): void
    {
        $cacheKey = "whatsapp_blast_batch_{$this->batchId}";
        $batchData = [
            'batch_id' => $this->batchId,
            'status' => 'processing',
            'total_users' => $totalUsers,
            'completed' => 0,
            'failed' => 0,
            'pending' => $totalUsers,
            'started_at' => now()->toISOString(),
            'completed_at' => null,
            'results' => []
        ];

        Cache::put($cacheKey, $batchData, 7200); // Store for 2 hours

        // Store batch ID in cache keys list
        $cacheKeys = Cache::get('whatsapp_blast_batch_keys', []);
        if (!in_array($this->batchId, $cacheKeys)) {
            $cacheKeys[] = $this->batchId;
            Cache::put('whatsapp_blast_batch_keys', $cacheKeys, 7200);
        }
    }

    /**
     * Update job status in cache
     */
    private function updateJobStatus(string $status, array $data = []): void
    {
        $cacheKey = "whatsapp_blast_batch_{$this->batchId}";
        $batchData = Cache::get($cacheKey, [
            'batch_id' => $this->batchId,
            'status' => 'processing',
            'total_users' => 0,
            'completed' => 0,
            'failed' => 0,
            'results' => []
        ]);

        // Only change overall status for lifecycle states; keep 'processing' during per-user progress
        $lifecycleStates = ['processing', 'finished', 'cancelled', 'failed'];
        if (in_array($status, $lifecycleStates, true)) {
            $batchData['status'] = $status;
        }
        $batchData['results'][] = array_merge($data, [
            'status' => $status,
            'timestamp' => now()->toISOString()
        ]);

        if ($status === 'progress_completed') {
            $batchData['completed']++;
            if (isset($batchData['pending']) && $batchData['pending'] > 0) {
                $batchData['pending']--;
            }
        } elseif ($status === 'progress_failed') {
            $batchData['failed']++;
            if (isset($batchData['pending']) && $batchData['pending'] > 0) {
                $batchData['pending']--;
            }
        } elseif ($status === 'cancelled') {
            // mark cancelled time
            $batchData['completed_at'] = now()->toISOString();
        }

        Cache::put($cacheKey, $batchData, 7200); // Store for 2 hours
    }

    private function isCancelled(): bool
    {
        return Cache::get("whatsapp_blast_cancel_{$this->batchId}", false) === true;
    }

    private function markCancelled(): void
    {
        $this->updateJobStatus('cancelled', [ 'reason' => 'Cancelled by user' ]);
        Log::info('WhatsApp blast job cancelled', [ 'batch_id' => $this->batchId ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('WhatsApp blast simple job failed permanently', [
            'batch_id' => $this->batchId,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);

        // Mark a failure event without flipping overall status to failed mid-progress
        $this->updateJobStatus('job_failed', [
            'reason' => 'Job failed: ' . $exception->getMessage()
        ]);
    }
}
