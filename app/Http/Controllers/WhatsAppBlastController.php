<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\Tagihan;
use App\Models\Jenjang;
use App\Models\MessageTemplate;
use App\Services\WhatsApp\WhatsAppBlastService;
use App\Services\WhatsAppBroadcastService;
use App\Services\SpintaxService;
use App\Jobs\WhatsAppBlastBatchJob;
use App\Jobs\WhatsAppBlastSimpleJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Yajra\DataTables\DataTables;

class WhatsAppBlastController extends Controller
{
    protected $whatsappService;
    protected $blastService;
    protected $spintaxService;

    public function __construct(
        WhatsAppBroadcastService $whatsappService,
        WhatsAppBlastService     $blastService,
        SpintaxService           $spintaxService
    ) {
        $this->whatsappService = $whatsappService;
        $this->blastService    = $blastService;
        $this->spintaxService  = $spintaxService;
    }

    /**
     * Show the WhatsApp blast management page
     */
    public function index()
    {
        $data['page_title'] = "WhatsApp Blast Management";
        $data['user'] = Session::get('user');

        // Get all roles for selection
        $roles = Role::all();
        $data['roles'] = $roles;

        // Get users count by role
        $roleStats = [];
        foreach ($roles as $role) {
            $count = User::where('role_id', $role->id)->count();
            $withPhone = User::where('role_id', $role->id)->whereNotNull('phone')->count();
            $roleStats[$role->id] = [
                'name' => $role->name,
                'total' => $count,
                'with_phone' => $withPhone,
                'without_phone' => $count - $withPhone
            ];
        }
        $data['role_stats'] = $roleStats;

        // Default to santri count for backward compatibility
        $santriCount = User::where('role_id', 2)->count();
        $data['santri_count'] = $santriCount;

        // Jenjang options for filtering
        $data['jenjang_options'] = Jenjang::select('id', 'jenjang')->orderBy('jenjang')->get();

        return view('admin.whatsapp-blast', $data);
    }

    /**
     * Send blast message to selected role users
     */
    public function sendBlast(Request $request)
    {
        try {
            $request->validate([
                'role_ids' => 'required|array|min:1',
                'role_ids.*' => 'required|integer|exists:roles,id',
                'user_ids' => 'nullable|array',
                'user_ids.*' => 'nullable|integer|exists:users,id',
                'min_delay_seconds' => 'required|integer|min:1|max:300', // Max 5 minutes delay
                'max_delay_seconds' => 'required|integer|min:1|max:600', // Max 10 minutes delay
                'template_id' => 'nullable|integer|exists:message_templates,id',
                'jenjang_id' => 'nullable|integer|exists:jenjangs,id',
                'payment_status' => 'nullable|string|in:paid,unpaid,pending,failed,expired,settlement',
                'confirm' => 'required|accepted'
            ]);

            $minDelaySeconds = $request->input('min_delay_seconds', 5);
            $maxDelaySeconds = $request->input('max_delay_seconds', 15);
            $roleIds = $request->input('role_ids');
            $userIds = $request->input('user_ids', []);
            $templateId = $request->input('template_id');
            $jenjangId = $request->input('jenjang_id');
            $paymentStatus = $request->input('payment_status');

            // Ensure max is greater than min
            if ($maxDelaySeconds <= $minDelaySeconds) {
                $maxDelaySeconds = $minDelaySeconds + 5;
            }

            // If user_ids are provided, use only those users
            if (!empty($userIds) && is_array($userIds)) {
                // Filter out empty values and convert to integers
                $userIds = array_filter(array_map('intval', $userIds));
                
                if (empty($userIds)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tidak ada user yang dipilih'
                    ], 400);
                }

                // Get users by selected IDs and ensure they have phone numbers
                $users = User::whereIn('id', $userIds)
                    ->withPhone()
                    ->get();

                if ($users->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tidak ada pengguna yang ditemukan dengan nomor telepon dari user yang dipilih'
                    ], 400);
                }

                // Verify all selected users belong to selected roles (optional validation)
                $invalidUsers = $users->whereNotIn('role_id', $roleIds);
                if ($invalidUsers->isNotEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Beberapa user yang dipilih tidak sesuai dengan role yang dipilih'
                    ], 400);
                }
            } else {
                // Get users by selected roles + optional filters (backward compatibility)
                $usersQuery = User::whereIn('role_id', $roleIds)
                    ->withPhone();

                if (!empty($jenjangId)) {
                    $usersQuery->where('jenjang_id', intval($jenjangId));
                }

                if (!empty($paymentStatus)) {
                    $status = strtolower($paymentStatus);
                    if ($status === 'paid') {
                        $usersQuery->whereHas('tagihans', function ($q) {
                            $q->where('item_type', 'formulir')->whereIn('status', ['paid', 'settlement']);
                        });
                    } elseif ($status === 'unpaid') {
                        $usersQuery->where(function ($q) {
                            $q->whereDoesntHave('tagihans', function ($tq) {
                                $tq->where('item_type', 'formulir');
                            })->orWhereHas('tagihans', function ($tq) {
                                $tq->where('item_type', 'formulir')->whereNotIn('status', ['paid', 'settlement']);
                            });
                        });
                    } elseif (in_array($status, ['pending', 'failed', 'expired', 'settlement'])) {
                        $usersQuery->whereHas('tagihans', function ($q) use ($status) {
                            $q->where('item_type', 'formulir')->where('status', $status);
                        });
                    }
                }

                $users = $usersQuery->get();

                if ($users->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tidak ada pengguna yang ditemukan dengan nomor telepon untuk role yang dipilih'
                    ], 400);
                }
            }

            $totalUsers = $users->count();

            // Get role names for logging
            $roleNames = Role::whereIn('id', $roleIds)->pluck('name')->toArray();

            Log::info('Starting WhatsApp blast batch', [
                'role_ids' => $roleIds,
                'role_names' => $roleNames,
                'user_ids' => !empty($userIds) ? $userIds : 'all',
                'total_users' => $totalUsers,
                'min_delay_seconds' => $minDelaySeconds,
                'max_delay_seconds' => $maxDelaySeconds
            ]);

            // Create batch id and dispatch simple job (more memory efficient)
            $batchId = 'whatsapp_blast_' . uniqid();
            $simpleJob = new WhatsAppBlastSimpleJob(
                $minDelaySeconds,
                $maxDelaySeconds,
                $roleIds,
                $templateId,
                $batchId,
                $jenjangId,
                $paymentStatus,
                !empty($userIds) ? $userIds : null // Pass selected user IDs if provided
            );
            dispatch($simpleJob)->onQueue('whatsapp-blast');

            $message = !empty($userIds) 
                ? "Blast telah dimulai dalam background. {$totalUsers} user yang dipilih akan diproses secara bertahap."
                : "Blast telah dimulai dalam background. {$totalUsers} pengguna dari role " . implode(', ', $roleNames) . " akan diproses secara bertahap.";

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'total_users' => $totalUsers,
                    'role_names' => $roleNames,
                    'status' => 'queued',
                    'batch_id' => $batchId,
                    'message' => 'Proses blast sedang berjalan di background. Anda dapat memantau status melalui halaman monitoring.'
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('WhatsApp blast failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim blast: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get blast status
     */
    public function getBlastStatus(Request $request)
    {
        try {
            $batchId = $request->input('batch_id');

            if (!$batchId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Batch ID tidak ditemukan'
                ], 400);
            }

            $cacheKey = "whatsapp_blast_batch_{$batchId}";
            $batchData = Cache::get($cacheKey);

            if (!$batchData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data batch tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $batchData
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get blast status: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mendapatkan status blast: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all blast jobs
     */
    public function getAllBlastJobs()
    {
        try {
            $jobs = [];

            // Get all cache keys for blast batches
            $cacheKeys = Cache::get('whatsapp_blast_batch_keys', []);

            foreach ($cacheKeys as $batchId) {
                $cacheKey = "whatsapp_blast_batch_{$batchId}";
                $batchData = Cache::get($cacheKey);

                if ($batchData) {
                    $jobs[] = $batchData;
                }
            }

            return response()->json([
                'success' => true,
                'data' => $jobs
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get all blast jobs: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mendapatkan daftar blast jobs: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel a running blast by batch_id
     */
    public function cancelBlast(Request $request)
    {
        try {
            $batchId = $request->input('batch_id');
            if (!$batchId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Batch ID tidak ditemukan'
                ], 400);
            }

            $cacheKey = "whatsapp_blast_batch_{$batchId}";
            $batchData = Cache::get($cacheKey);
            if (!$batchData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data batch tidak ditemukan'
                ], 404);
            }

            // Set cancellation flag
            Cache::put("whatsapp_blast_cancel_{$batchId}", true, 7200);

            // Update status to cancelled (UI immediate feedback; job will respect flag soon)
            $batchData['status'] = 'cancelled';
            $batchData['completed_at'] = now()->toISOString();
            $batchData['results'][] = [
                'status' => 'cancelled',
                'reason' => 'Cancelled by user',
                'timestamp' => now()->toISOString()
            ];
            Cache::put($cacheKey, $batchData, 7200);

            return response()->json([
                'success' => true,
                'message' => 'Blast berhasil dibatalkan',
                'data' => ['batch_id' => $batchId]
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to cancel blast: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan blast: ' . $e->getMessage()
            ], 500);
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
     * Create the blast message with user-specific content
     */
    private function createBlastMessage(User $user, int $templateId = null): string
    {
        // Check if template is selected
        if ($templateId) {
            $template = MessageTemplate::find($templateId);
            if ($template && $template->is_active) {
                // Use selected template
                $content = $template->content;

                // Replace all variables
                $content = $this->replaceTemplateVariables($content, $user);

                // Generate spintax if template contains spintax syntax
                if (strpos($content, '{') !== false && strpos($content, '}') !== false) {
                    return $this->spintaxService->generate($content);
                }

                return $content;
            }
        }

        // Use default template if no template selected or template not found
        $spintaxTemplate = $this->createSpintaxTemplate($user);
        return $this->spintaxService->generate($spintaxTemplate);
    }

    /**
     * Generate multiple spintax variations for preview
     */
    public function generateVariations(Request $request)
    {
        try {
            $request->validate([
                'count' => 'integer|min:1|max:10',
                'template_id' => 'nullable|integer|exists:message_templates,id',
                'role_ids' => 'nullable|array',
                'role_ids.*' => 'integer|exists:roles,id'
            ]);

            $count = $request->input('count', 5);
            $templateId = $request->input('template_id');
            $roleIds = $request->input('role_ids', [2]); // Default to Santri

            // Get a sample user for template
            $sampleUser = User::whereIn('role_id', $roleIds)->withPhone()->first();
            if (!$sampleUser) {
                // Create a mock user for preview
                $sampleUser = (object) [
                    'full_name' => 'Nama Santri (Preview)',
                    'phone' => '081234567890',
                    'pin' => '123456'
                ];
            }

            // Create spintax template based on selected template
            if ($templateId) {
                $template = MessageTemplate::find($templateId);
                if ($template && $template->is_active) {
                    $content = $template->content;

                    // Replace all variables
                    $content = $this->replaceTemplateVariables($content, $sampleUser);

                    $spintaxTemplate = $content;
                } else {
                    $spintaxTemplate = $this->createSpintaxTemplate($sampleUser);
                }
            } else {
                $spintaxTemplate = $this->createSpintaxTemplate($sampleUser);
            }

            // Generate variations
            $variations = $this->spintaxService->generateMultiple($spintaxTemplate, $count);

            return response()->json([
                'success' => true,
                'data' => [
                    'variations' => $variations,
                    'total_possible' => $this->spintaxService->countVariations($spintaxTemplate),
                    'sample_user' => $sampleUser->full_name
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Spintax variations generation failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat variasi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create spintax template (extracted for reuse)
     */
    private function createSpintaxTemplate($user): string
    {
        // Use actual phone number from database without modification
        $userPhone = $user->phone ?? '081234567890';

        $spintaxTemplate = "📢 *SISTEM PENERIMAAN MURID BARU SMP ISTIQOMAH SAMBAS PURBALINGGA BOARDING SCHOOL* 📢\n\n";
        $spintaxTemplate .= "{Assalamu'alaikum Wr. Wb.|Assalamu'alaikum|Selamat pagi|Selamat siang|Selamat sore|Selamat malam}\n\n";
        $spintaxTemplate .= "Bapak/Ibu Wali Murid *{$user->full_name}*\n\n";
        $spintaxTemplate .= "{Dengan ini kami informasikan|Kami ingin menginformasikan|Kami memberitahukan|Kami mengabarkan|Kami sampaikan|Kami beritahukan|Kami informasikan|Kami kabarkan} bahwa sistem Penerimaan Murid Baru (SPMB) SMP Istiqomah Sambas Purbalingga Boarding School sudah dapat diakses mulai hari Senin, 13 Oktober 2025 melalui website resmi sekolah yaitu :\n";
        $spintaxTemplate .= "✨ *spmb.yisambas.sch.id* ✨\n\n";
        $spintaxTemplate .= "🔑 *Akun & Password untuk login ke website pendaftaran:*\n\n";
        $spintaxTemplate .= "📱 *Nomor HP :* {$userPhone}\n";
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

        return $spintaxTemplate;
    }


    /**
     * Get blast statistics
     */
    public function getStats()
    {
        try {
            $totalSantri = User::santri()->count();
            $santriWithPhone = User::santri()->withPhone()->count();
            $santriWithoutPhone = $totalSantri - $santriWithPhone;

            return response()->json([
                'success' => true,
                'data' => [
                    'total_santri' => $totalSantri,
                    'santri_with_phone' => $santriWithPhone,
                    'santri_without_phone' => $santriWithoutPhone
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil statistik: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get statistics by role
     */
    public function getStatsByRole(Request $request)
    {
        try {
            $roleIds = $request->input('role_ids', []);

            // Handle both array and string formats
            if (is_string($roleIds)) {
                $roleIds = explode(',', $roleIds);
                $roleIds = array_filter(array_map('trim', $roleIds)); // Remove empty values and trim
            }

            if (empty($roleIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Role IDs tidak boleh kosong'
                ], 400);
            }

            $stats = [];
            foreach ($roleIds as $roleId) {
                $role = Role::find($roleId);
                if ($role) {
                    $total = User::where('role_id', $roleId)->count();
                    $withPhone = User::where('role_id', $roleId)->whereNotNull('phone')->count();
                    $withoutPhone = $total - $withPhone;

                    $stats[] = [
                        'role_id' => $roleId,
                        'role_name' => $role->name,
                        'total' => $total,
                        'with_phone' => $withPhone,
                        'without_phone' => $withoutPhone
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil statistik role: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get list of users for test selection based on selected roles
     */
    public function getUserList(Request $request)
    {
        try {
            $roleIds = $request->input('role_ids', [2]); // Default to Santri if no role specified

            // Handle both array and string formats
            if (is_string($roleIds)) {
                $roleIds = explode(',', $roleIds);
                $roleIds = array_filter(array_map('trim', $roleIds)); // Remove empty values and trim
            }

            // Convert to integers
            $roleIds = array_map('intval', $roleIds);

            $userList = User::whereIn('role_id', $roleIds)
                ->whereNotNull('phone')
                ->select('id', 'full_name', 'phone', 'role_id')
                ->with('role:id,name')
                ->orderBy('full_name')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $userList
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil daftar user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get list of santri for test selection (backward compatibility)
     */
    public function getSantriList()
    {
        try {
            $santriList = User::santri()
                ->withPhone()
                ->select('id', 'full_name', 'phone')
                ->orderBy('full_name')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $santriList
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil daftar santri: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * DataTables server-side: users listing with optional payment status filter
     */
    public function getUsersDataTable(Request $request)
    {
        try {
            $roleIds = $request->input('role_ids', [2]);

            if (is_string($roleIds)) {
                $roleIds = explode(',', $roleIds);
                $roleIds = array_filter(array_map('trim', $roleIds));
            }
            $roleIds = array_map('intval', $roleIds);

            $paymentStatus = $request->input('payment_status'); // null|paid|unpaid|pending|failed|expired|settlement
            $jenjangId = $request->input('jenjang_id');

            $query = User::query()
                ->whereIn('role_id', $roleIds)
                ->withPhone()
                ->select(['id', 'full_name', 'phone', 'email', 'role_id', 'jenjang_id', 'created_at'])
                ->with(['role:id,name'])
                ->with(['tagihans' => function ($q) {
                    $q->select('id', 'user_id', 'item_type', 'status')
                        ->where('item_type', 'formulir');
                }]);

            if (!empty($jenjangId)) {
                $query->where('jenjang_id', intval($jenjangId));
            }

            if ($paymentStatus) {
                $status = strtolower($paymentStatus);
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

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('role_name', function ($user) {
                    return $user->role ? $user->role->name : '-';
                })
                ->addColumn('payment_status', function ($user) {
                    // Determine payment status from related tagihans
                    $status = 'unpaid';
                    if ($user->tagihans && $user->tagihans->count() > 0) {
                        $formulir = $user->tagihans->firstWhere('item_type', 'formulir');
                        if ($formulir) {
                            $status = in_array($formulir->status, ['paid', 'settlement']) ? 'paid' : $formulir->status;
                        }
                    }
                    return $status;
                })
                ->editColumn('created_at', function ($user) {
                    return $user->created_at ? $user->created_at->format('Y-m-d H:i') : '';
                })
                ->rawColumns(['id'])
                ->make(true);
        } catch (\Exception $e) {
            Log::error('Failed to get users datatable for wa-blast: ' . $e->getMessage());
            return response()->json([
                'draw' => intval($request->input('draw')),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => 'Gagal memuat data pengguna'
            ]);
        }
    }

    /**
     * Send test message to selected santri (alias for sendTestMessage)
     */
    public function sendTest(Request $request)
    {
        return $this->sendTestMessage($request);
    }

    /**
     * Send test message to selected santri
     */
    public function sendTestMessage(Request $request)
    {
        try {
            $request->validate([
                'santri_id' => 'required|exists:users,id',
                'template_id' => 'nullable|integer|exists:message_templates,id'
            ]);

            $santri = User::where('id', $request->santri_id)->first();

            if (!$santri) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak ditemukan'
                ], 404);
            }

            // Create message based on template
            $message = $this->createBlastMessage($santri, $request->template_id);
            $result = $this->whatsappService->sendBlastMessage($santri, $message);

            if ($result['success']) {
                Log::info('Test message sent successfully', [
                    'santri_id' => $santri->id,
                    'santri_name' => $santri->full_name,
                    'phone' => $santri->phone,
                    'template_id' => $request->template_id
                ]);

                return response()->json([
                    'success' => true,
                    'message' => "Test message berhasil dikirim ke {$santri->full_name}",
                    'data' => [
                        'santri_name' => $santri->full_name,
                        'phone' => $santri->phone,
                        'result' => $result
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => "Gagal mengirim test message: " . ($result['message'] ?? 'Unknown error')
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error('Test message failed: ' . $e->getMessage(), [
                'santri_id' => $request->santri_id ?? null,
                'template_id' => $request->template_id ?? null,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim test message: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Preview the blast message
     */
    public function previewMessage(Request $request)
    {
        try {
            // Get parameters from request
            $templateId = $request->input('template_id');
            $roleIds = $request->input('role_ids', [2]); // Default to Santri
            $userName = $request->input('user_name', 'Nama Santri (Preview)');
            $userPhone = $request->input('user_phone', '081234567890');
            $userPin = $request->input('user_pin', '123456');

            // Get a sample user for preview
            $sampleUser = User::whereIn('role_id', $roleIds)->first();

            if (!$sampleUser) {
                // Create a mock user for preview
                $sampleUser = (object) [
                    'full_name' => $userName,
                    'phone' => $userPhone,
                    'pin' => $userPin
                ];
            }

            // Create message based on template
            if ($templateId) {
                $template = MessageTemplate::find($templateId);
                if ($template && $template->is_active) {
                    $content = $template->content;

                    // Replace all variables
                    $content = $this->replaceTemplateVariables($content, $sampleUser);

                    // Generate spintax if template contains spintax syntax
                    if (strpos($content, '{') !== false && strpos($content, '}') !== false) {
                        $message = $this->spintaxService->generate($content);
                    } else {
                        $message = $content;
                    }
                } else {
                    $message = $this->createBlastMessage($sampleUser);
                }
            } else {
                $message = $this->createBlastMessage($sampleUser);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'message' => $message,
                    'sample_user' => $sampleUser->full_name
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('WhatsApp blast preview failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat preview: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available message templates
     */
    public function getTemplates()
    {
        try {
            $templates = MessageTemplate::where('is_active', true)
                ->select('id', 'name', 'type', 'subject', 'content')
                ->get();

            // If no templates found, create a default template
            if ($templates->isEmpty()) {
                $defaultTemplate = MessageTemplate::create([
                    'name' => 'Template Default Blast',
                    'type' => 'general',
                    'subject' => 'Pesan Blast WhatsApp',
                    'content' => "📢 *SISTEM PENERIMAAN MURID BARU SMP ISTIQOMAH SAMBAS PURBALINGGA BOARDING SCHOOL* 📢\n\n{Assalamu'alaikum Wr. Wb.|Assalamu'alaikum|Selamat pagi|Selamat siang|Selamat sore|Selamat malam}\n\nBapak/Ibu Wali Murid *{user_name}*\n\n{Dengan ini kami informasikan|Kami ingin menginformasikan|Kami memberitahukan|Kami mengabarkan|Kami sampaikan|Kami beritahukan|Kami informasikan|Kami kabarkan} bahwa sistem Penerimaan Murid Baru (SPMB) SMP Istiqomah Sambas Purbalingga Boarding School sudah dapat diakses mulai hari Senin, 13 Oktober 2025 melalui website resmi sekolah yaitu :\n✨ *spmb.yisambas.sch.id* ✨\n\n🔑 *Akun & Password untuk login ke website pendaftaran:*\n\n📱 *Nomor HP :* {user_phone}\n🔐 *PIN :* {user_pin}\n\n✨ *Keistimewaan Jalur khusus Pesdik MI Istiqomah Sambas Purbalingga :*\n\n1️⃣ Calon murid yang mendaftar melalui website akan *{OTOMATIS DITERIMA|LANGSUNG DITERIMA|PASTI DITERIMA}*.\n\n2️⃣ Mendapatkan potongan *Rp850.000,-* pada Biaya Sumbangan Pengembangan Institusi (SPI).\n\n📍 *{Segera|Cepat|Langsung} manfaatkan kesempatan istimewa ini dengan melakukan pendaftaran melalui website kami ditanggal 13 Oktober - 28 Oktober 2025*\n\n📞 *Jika ada yang ditanyakan terkait informasi SPMB kami silahkan bisa menghubungi humas SPMB :*\n📱 085236444401\n📱 089620319336\n\n{Terima kasih atas perhatian dan kerja samanya|Terima kasih banyak|Terima kasih atas perhatiannya|Mohon maaf jika ada kesalahan|Wassalamu'alaikum Wr. Wb.|Wassalamu'alaikum|Salam hormat|Hormat kami}.\n\n{Wassalamu'alaikum Wr. Wb.|Wassalamu'alaikum|Salam hormat|Hormat kami}\n\n🙏 *Humas SPMB SMPISBS PBG*",
                    'variables' => ['user_name', 'user_phone', 'user_pin'],
                    'is_active' => true,
                    'created_by' => 1,
                    'updated_by' => 1
                ]);

                $templates = collect([$defaultTemplate]);
            }

            return response()->json([
                'success' => true,
                'data' => $templates
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get templates: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil template: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get template details for editing
     */
    public function getTemplateDetails(Request $request)
    {
        try {
            $templateId = $request->input('template_id');

            if (!$templateId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Template ID tidak ditemukan'
                ], 400);
            }

            $template = MessageTemplate::find($templateId);

            if (!$template) {
                return response()->json([
                    'success' => false,
                    'message' => 'Template tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $template
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to get template details: ' . $e->getMessage(), [
                'template_id' => $request->input('template_id'),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil detail template: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update template
     */
    public function updateTemplate(Request $request)
    {
        try {
            $request->validate([
                'template_id' => 'required|integer|exists:message_templates,id',
                'name' => 'required|string|max:255',
                'type' => 'required|string|in:general,blast,notification,reminder',
                'subject' => 'nullable|string|max:255',
                'content' => 'required|string',
                'is_active' => 'nullable|in:on,1,true,false,0,off'
            ]);

            $template = MessageTemplate::find($request->template_id);

            if (!$template) {
                return response()->json([
                    'success' => false,
                    'message' => 'Template tidak ditemukan'
                ], 404);
            }

            // Handle is_active field properly
            $isActive = false;
            if ($request->has('is_active')) {
                $isActiveValue = $request->input('is_active');
                $isActive = in_array($isActiveValue, ['on', '1', 'true', 1, true]);
            }

            // Update template
            $template->update([
                'name' => $request->name,
                'type' => $request->type,
                'subject' => $request->subject,
                'content' => $request->content,
                'is_active' => $isActive,
                'updated_by' => Session::get('user.id', 1)
            ]);

            Log::info('Template updated successfully', [
                'template_id' => $template->id,
                'template_name' => $template->name,
                'updated_by' => Session::get('user.id', 1)
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Template berhasil diperbarui',
                'data' => $template
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to update template: ' . $e->getMessage(), [
                'template_id' => $request->input('template_id'),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui template: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Preview template with sample data
     */
    public function previewTemplate(Request $request)
    {
        try {
            $request->validate([
                'content' => 'required|string',
                'template_id' => 'nullable|integer|exists:message_templates,id'
            ]);

            $content = $request->content;

            // Create sample user data
            $sampleUser = (object) [
                'full_name' => 'Nama User (Preview)',
                'phone' => '081234567890',
                'pin' => '123456',
                'email' => 'user@example.com',
                'role' => 'Santri'
            ];

            // Replace all variables
            $content = $this->replaceTemplateVariables($content, $sampleUser);

            // Generate spintax if content contains spintax syntax
            if (strpos($content, '{') !== false && strpos($content, '}') !== false) {
                $previewContent = $this->spintaxService->generate($content);
            } else {
                $previewContent = $content;
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'preview_content' => $previewContent,
                    'sample_user' => $sampleUser->full_name
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to preview template: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat preview template: ' . $e->getMessage()
            ], 500);
        }
    }
}
