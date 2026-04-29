<?php

namespace App\Http\Controllers;

use App\Models\AgeGroupConfig;
use App\Models\BayaItem;
use App\Models\BayaJenis;
use App\Models\Jenjang;
use App\Models\Kategori;
use App\Models\Keuangan;
use App\Models\Note;
use App\Models\QnA;
use App\Models\Tagihan;
use App\Models\Term;
use App\Models\User;
use App\Services\BiayaService;
use App\Helpers\SettingsHelper;
use App\Helpers\UserHelper;
use App\Traits\UserTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class KeuanganController extends Controller
{
    use UserTrait;
    protected BiayaService $biayaService;

    public function __construct(BiayaService $biayaService)
    {
        $this->biayaService = $biayaService;

        // Initialize Midtrans configuration from database settings
        if (SettingsHelper::isMidtransEnabled()) {
            $config = SettingsHelper::getMidtransConfig();
            \Midtrans\Config::$serverKey    = $config['serverKey'];
            \Midtrans\Config::$isProduction = $config['isProduction'];
            \Midtrans\Config::$isSanitized  = $config['isSanitized'];
            \Midtrans\Config::$is3ds        = $config['is3ds'];
        } else {
            // Fallback to config file if database settings not available
            \Midtrans\Config::$serverKey    = config('services.midtrans.serverKey');
            \Midtrans\Config::$isProduction = config('services.midtrans.isProduction');
            \Midtrans\Config::$isSanitized  = config('services.midtrans.isSanitized');
            \Midtrans\Config::$is3ds        = config('services.midtrans.is3ds');
        }
    }

    function show(Request $request)
    {
        if ($request->isMethod('post')) {
            return $this->store($request);
        }

        $user = $this->getCurrentUserForFinance();

        // Ambil data keuangan yang sudah ada jika ada
        $keuangan = Keuangan::where('user_id', $user->id)->first();

        // Get user's kelompok data
        $userGender = $user->jenis_kelamin;
        $userKategori = $user->kategori->kategori ?? null;

        // Get surat pernyataan sesuai jenjang santri atau untuk semua jenjang
        $suratPernyataan = Note::where('category', '=', 'keuangan')
            ->where(function ($query) use ($user) {
                $query->where('jenjang_id', $user->jenjang_id)
                    ->orWhereNull('jenjang_id');
            })
            ->get();

        // Get QNA sesuai jenjang santri atau untuk semua jenjang
        $qna = QnA::where('category', '=', 'keuangan')
            ->where(function ($query) use ($user) {
                $query->where('jenjang_id', $user->jenjang_id)
                    ->orWhereNull('jenjang_id');
            })
            ->get();

        // Get user's age group config ID if exists
        $userAgeGroupConfigId = $user->userAgeGroup?->age_group_config_id ?? null;

        // Get costs for user using BiayaService
        $sppCosts = $this->biayaService->getCostsForUser($user, 'SPP', 'multiple');
        $duCosts = $this->biayaService->getCostsForUser($user, 'DU', 'single');

        $data = [
            'page_title' => 'Formulir Keuangan',
            'user' => $user,
            'keuangan' => $keuangan,
            'user_gender' => $userGender,
            'user_kategori' => $userKategori,
            'user_age_group_config_id' => $userAgeGroupConfigId,
            'surat_pernyataan' => $suratPernyataan,
            'qna' => $qna,
            'spp_options' => $sppCosts['breakdown'],
            'du_items' => $duCosts['breakdown'],
            'du_total' => $duCosts['total'],
        ];

        return view('keuangan', $data);
    }

    public function store(Request $request)
    {
        $user = $this->getCurrentUser();

        $request->validate([
            // 'spp' => 'required|integer|min:0',
            'infaq' => 'nullable|integer|min:0',
            'plan' => 'required|string',
            'check' => 'required|accepted'
        ]);

        // Cek apakah term sudah dibayar (lunas)
        $termTagihan = Tagihan::where('user_id', $user->id)
            ->where('item_type', 'term')
            ->whereIn('status', ['paid', 'settlement'])
            ->first();

        if ($termTagihan) {
            $errorMessage = 'Tidak dapat mengubah form keuangan. Pembayaran daftar ulang sudah lunas.';

            // Jika request AJAX, return JSON error
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $errorMessage
                ], 400);
            }

            // Jika bukan AJAX, redirect dengan error message
            return redirect()->back()->with('error', $errorMessage);
        }

        $data = [
            'user_id' => $user->id,
            'spp_amount' => $request->input('spp', 0),
            'infaq_amount' => $request->input('infaq', 0),
            'uang_pangkal_plan' => $request->input('plan'),
            'is_agreed' => $request->has('check'),
            'status' => 'submitted'
        ];

        // Update atau create data keuangan
        Keuangan::updateOrCreate(
            ['user_id' => $user->id],
            $data
        );

        // Hitung dan simpan rincian tagihan daftar ulang ke tabel terms
        $this->saveTermDetails($user);

        return redirect()->back()->with('success', 'Formulir keuangan berhasil disimpan!');
    }

    /**
     * Save term details to terms table.
     * Normalizes DU breakdown from Eloquent objects to plain arrays
     * to match the format displayed in keuangan.blade.php.
     */
    private function saveTermDetails(User $user)
    {
        $costs = $this->biayaService->getCostsForUser($user, 'DU', 'single');

        // Normalisasi ke plain array — sesuai format yang ditampilkan di view
        $breakdown = collect($costs['breakdown'])->map(function ($item) {
            return [
                'name'   => $item->biayaItem->name ?? '-',
                'amount' => (int) $item->nominal,
                'group'  => 'DU',
            ];
        })->values()->toArray();

        $total = (int) $costs['total'];

        // Tambahkan SPI (SPP) ke rincian jika ada pilihan
        $keuangan = Keuangan::where('user_id', $user->id)->first();
        if ($keuangan && $keuangan->spp_amount > 0) {
            $breakdown[] = [
                'name'   => 'Sumbangan Pengembangan Institusi (SPI)',
                'amount' => (int) $keuangan->spp_amount,
                'group'  => 'SPP',
            ];
            $total += (int) $keuangan->spp_amount;
        }

        // Update atau create data terms
        Term::updateOrCreate(
            ['user_id' => $user->id],
            [
                'rincian' => $breakdown,
                'total'   => $total,
            ]
        );
    }

    function biaya(Request $request, $id = null)
    {
        if ($id && $request->isMethod('get')) {
            return redirect('bills-item');
        }

        if ($id && $request->isMethod('post')) {
            $qna = BayaJenis::where('id', $id)->with(['biayaItem', 'jenjang.jenjangKategori', 'ageGroupConfig'])->first();
            echo json_encode($qna);
            return;
        }

        // Endpoint untuk load kelompok usia berdasarkan jenjang
        if ($request->has('get_age_groups') && $request->jenjang_id) {
            $jenjang = Jenjang::with(['ageGroupConfigs' => function ($query) {
                $query->active()->orderBy('order');
            }])->find($request->jenjang_id);

            if ($jenjang && $jenjang->age_grouping_active && $jenjang->ageGroupConfigs->isNotEmpty()) {
                $ageGroups = $jenjang->ageGroupConfigs->map(function ($config) {
                    return [
                        'id' => $config->id,
                        'name' => $config->group_name
                    ];
                });
                return response()->json([
                    'success' => true,
                    'age_groups' => $ageGroups
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Jenjang ini tidak memiliki konfigurasi kelompok usia aktif'
            ]);
        }

        if (request()->ajax()) {
            $form = BayaJenis::with(['biayaItem', 'jenjang.jenjangKategori', 'ageGroupConfig', 'studentKategori']);

            // Apply jenjang filter if provided
            if ($request->has('jenjang_filter') && !empty($request->jenjang_filter)) {
                $form->where('jenjang_id', $request->jenjang_filter);
            }

            // Apply age group filter if provided
            if ($request->has('age_group_filter') && !empty($request->age_group_filter)) {
                $form->where('age_group_config_id', $request->age_group_filter);
            }

            return DataTables::of($form->get())
                ->addIndexColumn()
                ->addColumn('group', function ($form) {
                    $details = [];
                    if ($form->gender) $details[] = $form->gender;
                    if ($form->studentKategori) $details[] = $form->studentKategori->kategori;

                    if (!empty($details)) {
                        return implode(' - ', $details);
                    }

                    // Fallback to legacy group column
                    return $form->group;
                })
                ->addColumn('nominal', function ($form) {
                    return number_format($form->nominal, 0, ',', '.');
                })
                ->addColumn('age_group', function ($form) {
                    return $form->ageGroupConfig ? $form->ageGroupConfig->group_name : 'Semua Kelompok Usia';
                })
                ->addColumn('action', function ($form) {
                    return
                        <<<EOD
                            <div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                <div class="badge text-light bg-primary btn-detail" role="button" data-id="$form->id" data-bs-toggle="modal" data-bs-target="#show-user">Ubah</div>
                                <div class="badge text-light bg-danger btn-delete" role="button" data-id="$form->id">Hapus</div>
                            </div>
                        EOD;
                })
                ->rawColumns(['action'])
                ->make();
        }
        $data['page_title'] = "Data Biaya";
        $data['user'] = $this->getCurrentUser();
        $data['item'] = BayaItem::all();
        $data['jenjang'] = Jenjang::with('jenjangKategori')->get();
        $data['kategori'] = Kategori::all();
        return view('admin.biaya', $data);
    }

    public function updateBiaya(Request $request)
    {
        $id         = $request->input('id');
        $item   = $request->input('item');
        $kategori   = $request->input('kategori');
        $kelompok   = $request->input('kelompok');
        $jenjang   = $request->input('jenjang');
        $age_group_config_id = $request->input('age_group_config_id');
        $nominal   = $request->input('nominal');
        
        // New combination fields
        $gender = $request->input('gender');
        $student_kategori_id = $request->input('student_kategori_id');

        $require_input = ['item', 'kategori', 'jenjang', 'nominal'];

        $error_msg = null;
        foreach ($require_input as $key) {
            if (!$request->input($key)) $error_msg[] = "$key wajib diisi";
        }

        if ($error_msg)
            return redirect()->back()->with('error', "Gagal, Form tidak lengkap: " . implode(', ', $error_msg));

        // Sync group field for backward compatibility
        $group_parts = [];
        if ($gender) $group_parts[] = $gender;
        if ($student_kategori_id) {
            $katName = Kategori::find($student_kategori_id)?->kategori;
            if ($katName) $group_parts[] = $katName;
        }

        $computed_group = !empty($group_parts) ? implode(' - ', $group_parts) : ($kelompok ?: 'Semua');

        $data = [
            'biaya_item_id' => $item,
            'category' => $kategori,
            'group' => $computed_group,
            'jenjang_id' => $jenjang,
            'age_group_config_id' => $age_group_config_id ?: null,
            'nominal' => $nominal,
            'gender' => $gender ?: null,
            'student_kategori_id' => $student_kategori_id ?: null,
        ];

        BayaJenis::updateOrCreate(['id' => $id], $data);
        return redirect()->back()->with('success', 'Berhasil disimpan!');
    }

    public function biayaDelete($id)
    {
        BayaJenis::destroy($id);
        return redirect()->back()->with('success', 'Data berhasil dihapus!');
    }

    function billsItem(Request $request, $id = null)
    {
        if ($id && $request->isMethod('get')) {
            return redirect('bills-item');
        }

        if ($id && $request->isMethod('post')) {
            $qna = BayaItem::where('id', $id)->first();
            echo json_encode($qna);
            return;
        }

        if (request()->ajax()) {
            $form = BayaItem::query();
            return DataTables::of($form)
                ->addIndexColumn()
                ->addColumn('action', function ($form) {
                    return
                        <<<EOD
                            <div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                <div class="badge text-light bg-primary btn-detail" role="button" data-id="$form->id" data-bs-toggle="modal" data-bs-target="#show-user">Ubah</div>
                                <div class="badge text-light bg-danger btn-delete" role="button" data-id="$form->id">Hapus</div>
                            </div>
                        EOD;
                })
                ->rawColumns(['action'])
                ->make();
        }
        $data['page_title'] = "Data Biaya";
        $data['user'] = $this->getCurrentUser();
        return view('admin.bills_item', $data);
    }

    public function updateItem(Request $request)
    {
        $id         = $request->input('id');
        $name   = $request->input('item');

        $require_input = ['item'];

        $error_msg = null;
        foreach ($require_input as $key) {
            if (!$request->input($key)) $error_msg[] = "$key wajib diisi";
        }

        if ($error_msg)
            return redirect()->back()->with('error', "Gagal, Form tidak lengkap");

        $data = [
            'name' => $name,
        ];

        BayaItem::updateOrCreate(['id' => $id], $data);
        return redirect()->back()->with('success', 'Berhasil disimpan!');
    }

    public function billsItemDelete($id)
    {
        BayaItem::destroy($id);
        return redirect()->back()->with('success', 'Data berhasil dihapus!');
    }

    public function pay(Request $request)
    {
        $item_type  = $request->input('item_type');
        $amount     = $request->input('amount');
        $item_name  = $request->input('item_name');
        $item_id    = $request->input('item_id');
        $payment_methods = $request->input('payment_methods', []);
        $payment_method_selected = $request->input('payment_method', 'midtrans'); // 'bsi' or 'midtrans'
        
        $errors = null;
        if (!$item_type) $errors[] = "item_type is required";
        if (!$amount) $errors[] = "amount is required";
        if (!$item_name) $errors[] = "item_name is required";

        if ($errors) return response()->json([
            'status'     => 'error',
            'msg' => $errors,
        ]);

        $user = $this->getCurrentUser();

        try {
            DB::beginTransaction();

            // Calculate base amount and admin fee based on payment method
            $adminFee = SettingsHelper::getAdminFee($payment_method_selected);
            
            // Note: Assuming 'amount' sent from frontend is the BASIC COST (e.g. formulir cost).
            // So Total = Amount + AdminFee.
            // If the frontend sends the total amount (cost + fee), we should subtract the fee.
            // Existing logic suggested: $baseAmount = $amount - $adminFee;
            // However, typically the frontend sends a fixed base amount for items like "Formulir".
            // Let's assume input 'amount' is the BASE amount (e.g. 200000) and we ADD fee on top for total.
            // BUT, looking at the code `Tagihan::create` uses `amount` as $baseAmount.
            // And previous logic was `$baseAmount = $amount - $adminFee`.
            // This implies the request `amount` includes the fee.
            // To be safe and consistent with previous hardcoded logic:
            $baseAmount = $amount - $adminFee;

            $data = Tagihan::create([
                'user_id'   => $user->id,
                'order_id'  => strtoupper($item_type) . '-' . str_pad(mt_rand(1, 9999999), 7, 0, STR_PAD_LEFT),
                'amount'    => $baseAmount,
                'admin_fee' => $adminFee,
                'item_type' => $item_type,
                'item_name' => $item_name,
                'item_id'   => $item_id,
                'provider'  => $payment_method_selected === 'bsi' ? 'bsi' : 'midtrans',
                'status'    => 'pending'
            ]);

            if ($payment_method_selected === 'bsi') {
                // Handle BSI Payment
                $bsiService = new \App\Services\BSIPaymentService();
                $response = $bsiService->createInvoice($data, $user);
                
                // Assuming success structure from BSI
                if (isset($response['data']['va'])) {
                   $data->va_number = $response['data']['va'];
                   $data->save();
                   
                   DB::commit();
                   return response()->json([
                       'status' => 'success',
                       'provider' => 'bsi',
                       'order_id' => $data->order_id,
                       'va_number' => $data->va_number,
                       'amount' => $data->total_amount, // Return total amount including fee
                       'expired_at' => now()->addDays(1)->format('d M Y H:i')
                   ]);
                } else {
                    throw new \Exception('Gagal mendapatkan nomor VA BSI.');
                }

            } else {
                // Handle Midtrans Payment
                if (!SettingsHelper::isMidtransEnabled()) {
                     throw new \Exception('Midtrans payment is not enabled.');
                }

                $payload = [
                    'transaction_details' => [
                        'order_id'     => $data->order_id,
                        'gross_amount' => $data->total_amount,
                    ],
                    'customer_details' => [
                        'first_name' => $user->full_name,
                        'email'      => $user->email ?: null,
                    ],
                    'item_details' => [
                        [
                            'id'            => $data->order_id . '-base',
                            'price'         => $data->amount,
                            'quantity'      => 1,
                            'name'          => $data->item_name,
                        ],
                        [
                            'id'            => $data->order_id . '-admin',
                            'price'         => $data->admin_fee,
                            'quantity'      => 1,
                            'name'          => 'Biaya Admin',
                        ],
                    ],
                ];

                // Add payment method restrictions if specified
                if (!empty($payment_methods) && is_array($payment_methods)) {
                    $payload['enabled_payments'] = $payment_methods;
                }

                $snapToken = \Midtrans\Snap::getSnapToken($payload);
                $data->snap_token = $snapToken;
                $data->save();

                DB::commit();

                return response()->json([
                    'status'     => 'success',
                    'provider'   => 'midtrans',
                    'order_id'   => $data->order_id,
                    'snap_token' => $snapToken,
                ]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'msg' => $e->getMessage()
            ]);
        }
    }

    public function status_pay(Request $request)
    {
        $order_id = $request->input('order_id');
        try {
            $tagihan = Tagihan::where('order_id', $order_id)->first();

            if (!$tagihan) {
                throw new \Exception("Tagihan tidak ditemukan");
            }

            if ($tagihan->provider === 'bsi') {
                // For BSI, we rely on Webhook or simple DB status check for now.
                // Or implement checkStatus in BSIPaymentService later.
                return response()->json([
                    'status' => 'success',
                    'transaction_status' => $tagihan->status
                ]);
            }

            $midtrans = (array) \Midtrans\Transaction::status($order_id);
            // $tagihan is already fetched
            $tagihan->status = $midtrans['transaction_status'];
            $tagihan->save();
            return response()->json([
                'status'     => 'success'
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status'     => 'error',
                'message' => $th,
            ]);
        }
    }

    /**
     * Check if Midtrans is properly configured
     */
    public function checkMidtransStatus()
    {
        $isEnabled = SettingsHelper::isMidtransEnabled();
        $settings = SettingsHelper::getMidtransSettings();

        return response()->json([
            'enabled' => $isEnabled,
            'settings' => $settings,
            'message' => $isEnabled ? 'Midtrans is properly configured' : 'Midtrans is not properly configured'
        ]);
    }

    /**
     * Change payment method by canceling old transaction only
     */
    public function changePaymentMethod(Request $request)
    {
        $old_order_id = $request->input('old_order_id');

        if (!$old_order_id) {
            return response()->json([
                'status' => 'error',
                'msg' => 'Order ID tidak ditemukan.',
            ]);
        }

        $user = $this->getCurrentUser();

        try {
            DB::transaction(function () use ($user, $old_order_id) {
                // Find old transaction
                $oldTagihan = Tagihan::where('order_id', $old_order_id)
                    ->where('user_id', $user->id)
                    ->whereIn('status', ['pending', ''])
                    ->first();

                if (!$oldTagihan) {
                    throw new \Exception('Transaksi tidak ditemukan atau sudah tidak dalam status pending.');
                }

                // Cancel old transaction logic
                if ($oldTagihan->provider === 'bsi') {
                    try {
                        $bsiService = new \App\Services\BSIPaymentService();
                        $bsiService->cancelInvoice($oldTagihan->va_number, $oldTagihan->order_id);
                    } catch (\Exception $e) {
                         // Log error but allow DB cancellation
                         \Log::warning('Failed to cancel transaction via BSI API: ' . $e->getMessage());
                    }
                } elseif ($oldTagihan->provider === 'midtrans' || is_null($oldTagihan->provider)) {
                    // Cancel old transaction via Midtrans API only if provider is midtrans
                    try {
                        \Midtrans\Transaction::cancel($old_order_id);
                    } catch (\Exception $e) {
                        // Log the error but continue with status update
                        \Log::warning('Failed to cancel transaction via Midtrans API: ' . $e->getMessage());
                    }
                }

                // Update status to cancel instead of deleting
                $oldTagihan->status = 'cancel';
                $oldTagihan->save();
            });

            return response()->json([
                'status' => 'success',
                'msg' => 'Transaksi lama berhasil dibatalkan. Silakan buat transaksi baru.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'msg' => $e->getMessage(),
            ]);
        }
    }
}
