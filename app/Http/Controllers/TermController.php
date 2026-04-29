<?php

namespace App\Http\Controllers;

use App\Models\BayaJenis;
use App\Models\Keuangan;
use App\Models\ParentReadinessForm;
use App\Models\Tagihan;
use App\Models\Term;
use App\Models\User;
use App\Helpers\SettingsHelper;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class TermController extends Controller
{
    use JenjangFilterable;
    private $response;

    public function __construct()
    {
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

    /**
     * Display admin listing page for terms (Daftar Ulang)
     */
    public function adminIndex()
    {
        $adminJenjangId = $this->getAdminJenjangId();

        // Filter jenjangs for admin jenjang
        $jenjangsQuery = \App\Models\Jenjang::query();
        if ($adminJenjangId) {
            $jenjangsQuery->where('id', $adminJenjangId);
        }

        $data = [
            'page_title' => 'Daftar Ulang',
            'jenjangs' => $jenjangsQuery->get(),
            'adminJenjangId' => $adminJenjangId,
        ];
        return view('admin.term', $data);
    }

    /**
     * Get term data for DataTables
     */
    public function getData()
    {
        $adminJenjangId = $this->getAdminJenjangId();

        $terms = Term::with(['user.jenjang', 'user.tagihans' => function($query) {
            $query->where('item_type', 'term')->where('status', '!=', 'cancel');
        }])->select('terms.*');

        return DataTables::of($terms)
            ->filter(function ($query) use ($adminJenjangId) {
                // Filter by jenjang for admin jenjang
                if ($adminJenjangId) {
                    $query->whereHas('user', function ($userQuery) use ($adminJenjangId) {
                        $userQuery->where('jenjang_id', $adminJenjangId);
                    });
                }

                // Jenjang filter (only for super admin)
                if (!$adminJenjangId && request()->has('jenjang_filter') && !empty(request('jenjang_filter'))) {
                    $jenjangFilter = request('jenjang_filter');
                    $query->whereHas('user', function ($userQuery) use ($jenjangFilter) {
                        $userQuery->where('jenjang_id', $jenjangFilter);
                    });
                }

                // Default DataTables search functionality
                if (request()->has('search') && !empty(request('search')['value'])) {
                    $searchValue = request('search')['value'];
                    $query->where(function ($q) use ($searchValue) {
                        $q->whereRaw('(total + COALESCE(outstanding_amount, 0)) like ?', ["%{$searchValue}%"])
                            ->orWhereHas('user', function ($userQuery) use ($searchValue) {
                                $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                    ->orWhere('phone', 'like', "%{$searchValue}%")
                                    ->orWhere('email', 'like', "%{$searchValue}%");
                            });
                    });
                }
            })
            ->addIndexColumn()
            ->addColumn('user_name', function ($term) {
                return $term->user ? $term->user->full_name : 'N/A';
            })
            ->addColumn('user_phone', function ($term) {
                return $term->user ? $term->user->phone : 'N/A';
            })
            ->addColumn('user_jenjang', function ($term) {
                return $term->user && $term->user->jenjang ? $term->user->jenjang->jenjang : 'N/A';
            })
            ->addColumn('total_formatted', function ($term) {
                $tagihans = $term->user && $term->user->tagihans ? $term->user->tagihans : collect();
                $sumTagihans = $tagihans->sum('amount');
                $billed = max($term->total, $sumTagihans);
                $grandTotal = $billed + ($term->outstanding_amount ?? 0);
                return 'Rp ' . number_format($grandTotal, 0, ',', '.');
            })
            ->addColumn('rincian_count', function ($term) {
                $rincian = $term->rincian ?? [];
                return count($rincian) . ' item';
            })
            ->addColumn('created_at_formatted', function ($term) {
                return $term->created_at ? $term->created_at->format('d/m/Y H:i') : '-';
            })
            ->addColumn('action', function ($term) {
                // Check if user has tagihan term and its status
                $tagihan = Tagihan::where('user_id', $term->user_id)
                    ->where('item_type', 'term')
                    ->first();

                $hasTagihan = $tagihan !== null;
                $isPaid = $hasTagihan && in_array($tagihan->status, ['paid', 'settlement']);

                $deleteButton = '';
                // Show delete button if: no tagihan OR tagihan exists but not paid
                // Hide delete button if: tagihan exists and is paid
                // Delete button will delete both tagihan (if exists) and term data
                if (!$hasTagihan || ($hasTagihan && !$isPaid)) {
                    $tagihanId = $hasTagihan ? $tagihan->id : null;
                    $deleteButton = <<<EOD
                                <button class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm me-1 delete-term-tagihan" data-id="$tagihanId" data-term-id="$term->id" title="Hapus Data Keuangan, Tagihan dan Data Daftar Ulang">
                                    <i class="ki-duotone ki-trash fs-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                        <span class="path4"></span>
                                        <span class="path5"></span>
                                    </i>
                                </button>
                    EOD;
                }

                return <<<EOD
                            <div class="d-flex justify-content-end flex-shrink-0">
                                <button class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm preview-term" data-id="$term->id" data-is-paid="$isPaid" title="Preview">
                                    <i class="ki-duotone ki-eye fs-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                    </i>
                                </button>
                                $deleteButton
                            </div>
                        EOD;
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    /**
     * Display the specified term resource
     */
    public function show($id)
    {
        try {
            $term = Term::with(['user.jenjang'])->findOrFail($id);

            // Check access for admin jenjang
            $adminJenjangId = $this->getAdminJenjangId();
            if ($adminJenjangId && $term->user->jenjang_id != $adminJenjangId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Anda tidak memiliki akses ke data ini.'
                ], 403);
            }

            // Add formatted dates for better display
            $term->formatted_created_at = $term->created_at ? $term->created_at->format('d/m/Y H:i:s') : null;
            $term->formatted_updated_at = $term->updated_at ? $term->updated_at->format('d/m/Y H:i:s') : null;

            // Get all tagihan history
            $tagihanHistory = Tagihan::where('user_id', $term->user_id)
                ->where('item_type', 'term')
                ->orderBy('created_at', 'asc')
                ->get();

            // Check tagihan status from the latest one
            $tagihan = $tagihanHistory->last();

            $term->tagihan_status = $tagihan ? $tagihan->status : null;
            $term->is_tagihan_paid = $tagihan && in_array($tagihan->status, ['paid', 'settlement']);

            // Calculate paid_amount dynamically to ensure accuracy
            $paidAmount = $tagihanHistory->whereIn('status', ['paid', 'settlement'])->sum('amount');
            
            $term->paid_amount = (int) $paidAmount;
            $term->tagihans = $tagihanHistory;

            // Hitung Grand Total
            $sumTagihans = $tagihanHistory->where('status', '!=', 'cancel')->sum('amount');
            $billed = max((int)$term->total, $sumTagihans);
            $term->grand_total = $billed + (int)($term->outstanding_amount ?? 0);

            // Ambil nominal SPP dan Infaq dari keuangan
            $keuangan = \App\Models\Keuangan::where('user_id', $term->user_id)->first();
            if ($keuangan) {
                $term->spp_amount = (int) $keuangan->spp_amount;
                $term->infaq_amount = (int) $keuangan->infaq_amount;
            } else {
                $term->spp_amount = 0;
                $term->infaq_amount = 0;
            }

            return response()->json([
                'status' => 'success',
                'data' => $term
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data tidak ditemukan: ' . $e->getMessage()
            ], 404);
        }
    }

    /**
     * Update rincian item nominal
     */
    public function updateRincian(Request $request, $id)
    {
        $request->validate([
            'item_index'       => 'required|integer|min:0',
            'nominal'          => 'required|integer|min:0',
            'original_amount'  => 'nullable|integer|min:0',
            'charge_remaining' => 'nullable|boolean',
        ]);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        $term = Term::with('user')->findOrFail($id);

        if ($adminJenjangId && $term->user->jenjang_id != $adminJenjangId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki akses untuk mengedit data ini.'
            ], 403);
        }

        try {
            DB::beginTransaction();

            $tagihan = Tagihan::where('user_id', $term->user_id)
                ->where('item_type', 'term')
                ->latest()
                ->first();

            $rincian    = $term->rincian ?? [];
            $itemIndex  = $request->input('item_index');

            if (!isset($rincian[$itemIndex])) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Item rincian tidak ditemukan'
                ], 404);
            }

            if ($tagihan) {
                if ($tagihan->status === 'pending') {
                    // Auto-delete pending (batal otomatis) untuk mempermudah diedit kembali
                    $tagihan->delete();
                    $tagihan = null;
                }
            }

            $currentAmount = (int) ($rincian[$itemIndex]['amount'] ?? 0);
            $newNominal = (int) $request->input('nominal');
            $isPaid = false;

            if ($tagihan && in_array($tagihan->status, ['paid', 'settlement'])) {
                $isPaid = true;
                // Jika lunas, nominal ditagihkan (amount) TIDAK boleh berubah
                if ($currentAmount !== $newNominal) {
                    return response()->json([
                        'status'  => 'error',
                        'message' => 'Tidak dapat mengubah Nominal Ditagihkan karena tagihan sudah dibayar (lunas). Anda hanya bisa mengubah Nominal Asli.'
                    ], 400);
                }
            }

            // Tentukan Nominal Asli yang baru
            $currentOriginalAmount = (int) ($rincian[$itemIndex]['original_amount'] ?? $currentAmount);
            $newOriginalAmount = $request->has('original_amount') && $request->input('original_amount') !== null 
                ? (int) $request->input('original_amount') 
                : $currentOriginalAmount;

            // Guard: nominal ditagihkan baru tidak boleh melebihi nominal asli
            if ($newNominal > $newOriginalAmount) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Nominal Ditagihkan tidak boleh melebihi Nominal Asli (Rp ' . number_format($newOriginalAmount, 0, ',', '.') . ')'
                ], 422);
            }

            // Tentukan charge_remaining
            // Relevan jika ada sisa (nominal ditagihkan < nominal asli).
            $chargeRemaining = null;
            if ($newNominal < $newOriginalAmount) {
                if ($isPaid) {
                    // Jika lunas dan original amount ditambah sehingga ada sisa, sisa itu OTOMATIS jadi cicilan kedepan
                    $chargeRemaining = true;
                } else {
                    $chargeRemaining = filter_var($request->input('charge_remaining'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                }
            }

            // Simpan perubahan pada item
            $rincian[$itemIndex]['amount']           = $newNominal;
            $rincian[$itemIndex]['original_amount']  = $newOriginalAmount;
            $rincian[$itemIndex]['charge_remaining'] = $chargeRemaining;

            // Hitung ulang total & outstanding
            $total       = 0;
            $outstanding = 0;
            foreach ($rincian as $item) {
                $amt  = (int) ($item['amount'] ?? 0);
                $orig = (int) ($item['original_amount'] ?? $amt);
                $total += $amt;
                if (($item['charge_remaining'] ?? false) === true) {
                    $outstanding += max(0, $orig - $amt);
                }
            }

            $term->rincian            = array_values($rincian);
            $term->total              = $total;
            $term->outstanding_amount = $outstanding;
            $term->save();

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Nominal berhasil diperbarui',
                'data'    => [
                    'total'              => $total,
                    'outstanding_amount' => $outstanding,
                    'rincian'            => $term->rincian
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Sync SPP & Infaq dari data keuangan ke rincian term
     */
    public function syncSppInfaq($id)
    {
        $adminJenjangId = $this->getAdminJenjangId();
        $term = Term::with('user')->findOrFail($id);

        if ($adminJenjangId && $term->user->jenjang_id != $adminJenjangId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki akses untuk mengedit data ini.'
            ], 403);
        }

        $tagihan = Tagihan::where('user_id', $term->user_id)
            ->where('item_type', 'term')
            ->first();

        // Flag untuk menentukan apakah tagihan sudah dibayar. Jika ya, SPP/Infaq baru dimasukkan ke sisa cicilan (outstanding)
        $isTagihanPaid = $tagihan && in_array($tagihan->status, ['paid', 'settlement']);

        $keuangan = Keuangan::where('user_id', $term->user_id)->first();
        if (!$keuangan) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Data keuangan siswa tidak ditemukan.'
            ], 404);
        }

        try {
            DB::beginTransaction();

            $rincian = $term->rincian ?? [];
            $added   = [];

            // Cek apakah SPP sudah ada
            $hasSpp = collect($rincian)->contains(fn($i) => ($i['group'] ?? '') === 'SPP');
            if (!$hasSpp && $keuangan->spp_amount > 0) {
                $rincian[] = [
                    'name'            => 'Sumbangan Pengembangan Institusi (SPP)',
                    'amount'          => $isTagihanPaid ? 0 : $keuangan->spp_amount,
                    'original_amount' => $keuangan->spp_amount,
                    'group'           => 'SPP',
                    'charge_remaining'=> $isTagihanPaid ? true : null
                ];
                $added[] = 'SPP';
            }

            // Cek apakah Infaq sudah ada
            $hasInfaq = collect($rincian)->contains(fn($i) => ($i['group'] ?? '') === 'INFAQ');
            if (!$hasInfaq && $keuangan->infaq_amount > 0) {
                $rincian[] = [
                    'name'            => 'Infaq',
                    'amount'          => $isTagihanPaid ? 0 : $keuangan->infaq_amount,
                    'original_amount' => $keuangan->infaq_amount,
                    'group'           => 'INFAQ',
                    'charge_remaining'=> $isTagihanPaid ? true : null
                ];
                $added[] = 'Infaq';
            }

            if (empty($added)) {
                DB::rollBack();
                return response()->json([
                    'status'  => 'info',
                    'message' => 'SPP dan Infaq sudah ada di rincian, atau data keuangan tidak memiliki nilai SPP/Infaq.'
                ]);
            }

            // Recalculate total & outstanding
            $total = 0; $outstanding = 0;
            foreach ($rincian as $item) {
                $amt  = (int) ($item['amount'] ?? 0);
                $orig = (int) ($item['original_amount'] ?? $amt);
                $total += $amt;
                if (($item['charge_remaining'] ?? false) === true) {
                    $outstanding += max(0, $orig - $amt);
                }
            }

            $term->rincian            = array_values($rincian);
            $term->total              = $total;
            $term->outstanding_amount = $outstanding;
            $term->save();

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Berhasil menambahkan: ' . implode(', ', $added),
                'data'    => [
                    'total'   => $total,
                    'rincian' => $term->rincian
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate tagihan baru untuk sisa outstanding cicilan
     */
    public function generateOutstandingTagihan($id)
    {
        $adminJenjangId = $this->getAdminJenjangId();
        $term = Term::with('user')->findOrFail($id);

        if ($adminJenjangId && $term->user->jenjang_id != $adminJenjangId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki akses.'
            ], 403);
        }

        $outstanding = (int) ($term->outstanding_amount ?? 0);
        if ($outstanding <= 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak ada sisa cicilan yang perlu ditagihkan.'
            ], 400);
        }

        // Guard: tidak boleh ada tagihan term yang masih pending
        $pendingTagihan = Tagihan::where('user_id', $term->user_id)
            ->where('item_type', 'term')
            ->where('status', 'pending')
            ->first();

        if ($pendingTagihan) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Ada tagihan daftar ulang yang masih pending (Order ID: ' . $pendingTagihan->order_id . '). Selesaikan dulu sebelum generate tagihan baru.'
            ], 400);
        }

        // Guard: Harus sudah ada pembayaran sebelumnya (tidak boleh generate sisa jika belum pernah bayar)
        $hasPaidTagihan = Tagihan::where('user_id', $term->user_id)
            ->where('item_type', 'term')
            ->whereIn('status', ['paid', 'settlement'])
            ->exists();

        if (!$hasPaidTagihan) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Generate tagihan sisa tidak diperbolehkan karena tagihan/cicilan pertama belum dibayar lunas.'
            ], 400);
        }

        try {
            DB::beginTransaction();

            $adminFee = SettingsHelper::getAdminFee('midtrans'); // Dari pengaturan, bisa di-override saat santri pay()

            // Generate order ID unik
            $maxAttempts = 10;
            $attempts = 0;
            do {
                $orderId = 'TERM-' . str_pad(mt_rand(1, 9999999), 7, 0, STR_PAD_LEFT);
                $exists  = Tagihan::where('order_id', $orderId)->exists();
                $attempts++;
                if ($attempts >= $maxAttempts) throw new \Exception('Gagal generate order ID unik');
            } while ($exists);

            // Buat tagihan baru sebesar outstanding
            Tagihan::create([
                'user_id'     => $term->user_id,
                'order_id'    => $orderId,
                'amount'      => $outstanding,
                'admin_fee'   => $adminFee,
                'item_type'   => 'term',
                'item_name'   => 'Cicilan Biaya Daftar Ulang',
                'item_id'     => null,
                'status'      => 'pending',
                'snap_url'    => 'manual-verifycation',
                'snap_token'  => 'manual-verifycation',
            ]);

            // Kita TIDAK mengembalikan amount ke original_amount sesuai request.
            // Biarkan rincian seperti apa adanya saat ini, tapi kita set charge_remaining = null 
            // agar menandakan tidak ada sisa cicilan aktif lagi yang perlu digenerate.
            // Namun, untuk total term, apakah kita perlu update? 
            // Jika rincian tidak diubah, maka term->total tetap menggunakan nominal cicilan awal.
            // Agar total mencerminkan keseluruhan (termasuk tagihan sisa), kita harus pastikan totalnya benar.
            // Sesuai request: "nominal ditagihkan jangan diubah".
            
            $rincian = $term->rincian ?? [];
            foreach ($rincian as &$item) {
                if (($item['charge_remaining'] ?? false) === true) {
                    $item['charge_remaining'] = null; // Tandai cicilan sudah digenerate
                }
            }
            unset($item);

            // Recalculate total (tetap sama dengan nominal yang sudah disesuaikan sebelumnya)
            $newTotal = 0;
            foreach ($rincian as $item) {
                // Untuk tagihan awal (term->total), kita SET total = total dari rincian saat ini.
                // Outstanding amount tetap ada di sistem (meski kita set 0 di term karena sudah dikonversi ke tagihan baru?)
                // Tunggu, jika outstanding dibuat 0, berarti sudah "ditagihkan". Tapi rinciannya tidak ditambahkan.
                // Sesuai permintaan: "nominal ditagihkan jangan diubah".
                $newTotal += (int) ($item['amount'] ?? 0);
            }

            // Update paid_amount
            $paidBefore = (int) ($term->paid_amount ?? 0);
            // Cari tagihan term yang lunas untuk update paid_amount
            $paidTagihans = Tagihan::where('user_id', $term->user_id)
                ->where('item_type', 'term')
                ->whereIn('status', ['paid', 'settlement'])
                ->sum('amount');

            $term->rincian            = array_values($rincian);
            $term->total              = $newTotal;
            $term->outstanding_amount = 0;
            $term->paid_amount        = (int) $paidTagihans;
            $term->save();

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Tagihan cicilan sisa sebesar Rp ' . number_format($outstanding, 0, ',', '.') . ' berhasil dibuat.',
                'data'    => ['order_id' => $orderId, 'amount' => $outstanding]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Set outstanding_amount secara manual untuk term yang sudah lunas.
     * Digunakan admin jika ada sisa cicilan yang belum tercatat sebelumnya.
     */
    public function setOutstandingAmount(Request $request, $id)
    {
        $request->validate([
            'outstanding_amount' => 'required|integer|min:1',
        ]);

        $adminJenjangId = $this->getAdminJenjangId();
        $term = Term::with('user')->findOrFail($id);

        if ($adminJenjangId && $term->user->jenjang_id != $adminJenjangId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki akses.'
            ], 403);
        }

        // Hanya boleh jika tagihan sudah lunas
        $tagihan = Tagihan::where('user_id', $term->user_id)
            ->where('item_type', 'term')
            ->orderByDesc('created_at')
            ->first();

        if (!$tagihan || !in_array($tagihan->status, ['paid', 'settlement'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Fitur ini hanya untuk term yang tagihannya sudah lunas. Gunakan Edit Nominal untuk term yang belum dibayar.'
            ], 400);
        }

        try {
            DB::beginTransaction();

            $newOutstanding = (int) $request->input('outstanding_amount');

            // Update paid_amount dari data aktual tagihan yang lunas
            $paidTagihans = Tagihan::where('user_id', $term->user_id)
                ->where('item_type', 'term')
                ->whereIn('status', ['paid', 'settlement'])
                ->sum('amount');

            $term->outstanding_amount = $newOutstanding;
            $term->paid_amount        = (int) $paidTagihans;
            $term->save();

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Sisa cicilan Rp ' . number_format($newOutstanding, 0, ',', '.') . ' berhasil dicatat.',
                'data'    => [
                    'outstanding_amount' => $newOutstanding,
                    'paid_amount'        => (int) $paidTagihans,
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete rincian item
     */
    public function deleteRincianItem(Request $request, $id)
    {
        $request->validate([
            'item_index' => 'required|integer|min:0'
        ]);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        $term = Term::with('user')->findOrFail($id);

        if ($adminJenjangId && $term->user->jenjang_id != $adminJenjangId) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses untuk menghapus item ini.'
            ], 403);
        }

        try {
            DB::beginTransaction();
            $rincian = $term->rincian ?? [];
            $itemIndex = $request->input('item_index');

            // Validate item index
            if (!isset($rincian[$itemIndex])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Item rincian tidak ditemukan'
                ], 404);
            }

            // Validate jika hanya ada 1 item, tidak bisa dihapus
            if (count($rincian) <= 1) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tidak dapat menghapus item. Minimal harus ada 1 item dalam rincian'
                ], 400);
            }

            // Hapus item dari array
            unset($rincian[$itemIndex]);
            // Re-index array untuk menghindari gap
            $rincian = array_values($rincian);

            // Recalculate total
            $total = 0;
            foreach ($rincian as $item) {
                $total += $item['amount'] ?? 0;
            }

            // Update term
            $term->rincian = $rincian;
            $term->total = $total;
            $term->save();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Item berhasil dihapus',
                'data' => [
                    'total' => $total,
                    'rincian' => $rincian
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete tagihan dan term daftar ulang siswa
     */
    public function deleteTagihan(Request $request, $id)
    {
        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        $term = Term::with('user')->findOrFail($id);

        if ($adminJenjangId && $term->user->jenjang_id != $adminJenjangId) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki akses untuk menghapus data ini.'
            ], 403);
        }

        try {
            DB::beginTransaction();

            // Find tagihan with item_type = 'term' for this user
            $tagihan = Tagihan::where('user_id', $term->user_id)
                ->where('item_type', 'term')
                ->first();

            // Check if tagihan exists and is paid (lunas)
            if ($tagihan && in_array($tagihan->status, ['paid', 'settlement'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tidak dapat menghapus tagihan yang sudah lunas'
                ], 400);
            }

            // Delete tagihan if exists
            if ($tagihan) {
                $tagihan->delete();
            }

            // Delete term data
            $term->delete();

            // Delete keuangan data
            Keuangan::where('user_id', $term->user_id)->delete();

            DB::commit();

            $message = 'Data keuangan, tagihan dan daftar ulang berhasil dihapus';
            if (!$tagihan) {
                $message = 'Data keuangan dan daftar ulang berhasil dihapus';
            }

            return response()->json([
                'status' => 'success',
                'message' => $message
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate tagihan untuk siswa yang sudah submit form keuangan dan belum memiliki tagihan daftar ulang
     */
    public function generateTagihan(Request $request)
    {
        $adminJenjangId = $this->getAdminJenjangId();

        try {
            DB::beginTransaction();

            // Cari siswa yang:
            // 1. Sudah submit form keuangan (status = 'submitted')
            // 2. Punya data di tabel terms (atau generate jika belum ada)
            // 3. Belum punya tagihan dengan item_type = 'term'

            // Query untuk mendapatkan user_id yang sudah submit keuangan
            $submittedKeuanganQuery = Keuangan::where('status', 'submitted');

            // Filter by jenjang for admin jenjang
            if ($adminJenjangId) {
                $submittedKeuanganQuery->whereHas('user', function ($q) use ($adminJenjangId) {
                    $q->where('jenjang_id', $adminJenjangId);
                });
            }

            $submittedKeuanganUserIds = $submittedKeuanganQuery
                ->pluck('user_id')
                ->unique()
                ->toArray();

            // Query untuk mendapatkan user_id yang sudah punya tagihan term
            $hasTermTagihanQuery = Tagihan::where('item_type', 'term');

            // Filter by jenjang for admin jenjang
            if ($adminJenjangId) {
                $hasTermTagihanQuery->whereHas('user', function ($q) use ($adminJenjangId) {
                    $q->where('jenjang_id', $adminJenjangId);
                });
            }

            $hasTermTagihanUserIds = $hasTermTagihanQuery
                ->pluck('user_id')
                ->unique()
                ->toArray();

            // Query untuk mendapatkan user_id yang punya terms
            $hasTermsQuery = Term::query();

            // Filter by jenjang for admin jenjang
            if ($adminJenjangId) {
                $hasTermsQuery->whereHas('user', function ($q) use ($adminJenjangId) {
                    $q->where('jenjang_id', $adminJenjangId);
                });
            }

            $hasTermsUserIds = $hasTermsQuery
                ->pluck('user_id')
                ->unique()
                ->toArray();

            // Untuk siswa yang sudah submit keuangan tapi belum punya terms, generate terms dulu
            $usersWithoutTerms = array_diff($submittedKeuanganUserIds, $hasTermsUserIds);
            $termsGenerated = 0;

            foreach ($usersWithoutTerms as $userId) {
                $user = User::with(['jenjang', 'kategori'])->find($userId);
                if ($user) {
                    try {
                        $costBreakdown = $this->calculateTermCostBreakdown($user);
                        if (!empty($costBreakdown['breakdown']) && $costBreakdown['total'] > 0) {
                            Term::updateOrCreate(
                                ['user_id' => $user->id],
                                [
                                    'rincian' => $costBreakdown['breakdown'],
                                    'total' => $costBreakdown['total']
                                ]
                            );
                            $termsGenerated++;
                        }
                    } catch (\Exception $e) {
                        \Log::warning('Failed to generate terms for user ' . $userId . ': ' . $e->getMessage());
                        continue;
                    }
                }
            }

            // Refresh list terms setelah generate
            $hasTermsRefreshQuery = Term::query();

            // Filter by jenjang for admin jenjang
            if ($adminJenjangId) {
                $hasTermsRefreshQuery->whereHas('user', function ($q) use ($adminJenjangId) {
                    $q->where('jenjang_id', $adminJenjangId);
                });
            }

            $hasTermsUserIds = $hasTermsRefreshQuery
                ->pluck('user_id')
                ->unique()
                ->toArray();

            // Filter user yang memenuhi semua kriteria
            $eligibleUserIds = array_intersect(
                $submittedKeuanganUserIds,
                $hasTermsUserIds
            );

            // Hapus user yang sudah punya tagihan term
            $eligibleUserIds = array_diff($eligibleUserIds, $hasTermTagihanUserIds);

            if (empty($eligibleUserIds)) {
                DB::commit();
                $message = 'Tidak ada siswa yang memenuhi kriteria untuk generate tagihan';
                if ($termsGenerated > 0) {
                    $message .= ". {$termsGenerated} terms berhasil dibuat, tapi semua siswa sudah memiliki tagihan.";
                }
                return response()->json([
                    'status' => 'info',
                    'message' => $message,
                    'data' => [
                        'generated_count' => 0,
                        'skipped_count' => 0,
                        'total_users' => 0,
                        'terms_generated' => $termsGenerated
                    ]
                ]);
            }

            // Ambil users dengan terms
            $usersQuery = User::whereIn('id', $eligibleUserIds)
                ->with(['terms']);

            // Filter by jenjang for admin jenjang (additional safety check)
            if ($adminJenjangId) {
                $usersQuery->where('jenjang_id', $adminJenjangId);
            }

            $users = $usersQuery->get();

            $generatedCount = 0;
            $skippedCount = 0;
            $adminFee = SettingsHelper::getAdminFee('midtrans'); // Dari pengaturan, di-override saat santri pay()

            if ($users->isEmpty()) {
                DB::commit();
                return response()->json([
                    'status' => 'info',
                    'message' => 'Tidak ada siswa yang memenuhi kriteria untuk generate tagihan',
                    'data' => [
                        'generated_count' => 0,
                        'skipped_count' => 0,
                        'total_users' => 0
                    ]
                ]);
            }

            foreach ($users as $user) {
                try {
                    $term = $user->terms;
                    if (!$term) {
                        $skippedCount++;
                        continue;
                    }

                    if (!$term->rincian || empty($term->rincian)) {
                        $skippedCount++;
                        continue;
                    }

                    $baseAmount = $term->total ?? 0;
                    if ($baseAmount <= 0) {
                        $skippedCount++;
                        continue;
                    }

                    // Generate order ID (cek unik)
                    $maxAttempts = 10;
                    $attempts = 0;
                    do {
                        $orderId = 'TERM-' . str_pad(mt_rand(1, 9999999), 7, 0, STR_PAD_LEFT);
                        $exists = Tagihan::where('order_id', $orderId)->exists();
                        $attempts++;
                        if ($attempts >= $maxAttempts) {
                            throw new \Exception('Gagal generate order ID yang unik');
                        }
                    } while ($exists);

                    // Create tagihan
                    Tagihan::create([
                        'user_id'   => $user->id,
                        'order_id'  => $orderId,
                        'amount'    => $baseAmount,
                        'admin_fee' => $adminFee,
                        'item_type' => 'term',
                        'item_name' => 'Biaya Daftar Ulang',
                        'item_id'   => null,
                        'status'    => 'pending',
                        'snap_url'  => 'manual-verifycation',
                        'snap_token' => 'manual-verifycation',
                    ]);

                    $generatedCount++;
                } catch (\Exception $e) {
                    // Log error untuk user ini tapi lanjutkan ke user berikutnya
                    \Log::error('Error generating tagihan for user ' . $user->id . ': ' . $e->getMessage());
                    $skippedCount++;
                    continue;
                }
            }

            DB::commit();

            $message = "Berhasil generate {$generatedCount} tagihan daftar ulang";
            if ($termsGenerated > 0) {
                $message .= ". {$termsGenerated} terms berhasil dibuat";
            }
            if ($skippedCount > 0) {
                $message .= ". {$skippedCount} siswa dilewati (tidak memiliki rincian atau total = 0)";
            }

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => [
                    'generated_count' => $generatedCount,
                    'skipped_count' => $skippedCount,
                    'total_users' => $users->count(),
                    'terms_generated' => $termsGenerated
                ]
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error in generateTagihan: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                'trace' => config('app.debug') ? $e->getTraceAsString() : null
            ], 500);
        }
    }

    public function index()
    {
        $user = Session::get('user');

        // Get term data from database if exists, otherwise calculate from BayaJenis
        $term = Term::where('user_id', $user->id)->first();

        if ($term && $term->rincian && !empty($term->rincian)) {
            // Use data from terms table
            $costBreakdown = [
                'total' => $term->total ?? 0,
                'breakdown' => $term->rincian ?? []
            ];
        } else {
            // Calculate term cost breakdown directly from financial form data
            $costBreakdown = $this->calculateTermCostBreakdown($user);

            // Save to terms table if not exists
            if (!$term) {
                Term::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'rincian' => $costBreakdown['breakdown'],
                        'total' => $costBreakdown['total']
                    ]
                );
            }
        }

        // Ambil semua tagihan term (untuk riwayat), urutkan dari terlama
        $allTagihans = Tagihan::where('user_id', $user->id)
            ->where('item_type', 'term')
            ->orderBy('created_at', 'asc')
            ->get();

        // Tagihan yang sudah lunas
        $paidTagihans = $allTagihans->whereIn('status', ['paid', 'settlement']);
        $paidAmount   = (int) $paidTagihans->sum('amount');

        // Tagihan pending aktif (belum dibayar)
        $pendingInvoice = $allTagihans->firstWhere('status', 'pending');

        // Cek apakah tagihan pending adalah cicilan sisa
        $isCicilan = $pendingInvoice && $pendingInvoice->item_name === 'Cicilan Biaya Daftar Ulang';

        // ====================================================================
        // DETEKSI TIPE CICILAN
        // 'edit_nominal'  → admin edit nominal rincian + charge_remaining
        // 'input_manual'  → admin input outstanding_amount langsung
        // ====================================================================
        $cicilanType         = null;
        $rincianCicilanItems = []; // item rincian yang nominalnya diubah (hanya edit_nominal)

        if ($isCicilan && $term) {
            $rincianCicilanItems = collect($costBreakdown['breakdown'] ?? [])
                ->filter(function($i) {
                    // Hanya ambil item yang nominalnya diubah
                    if (!isset($i['original_amount']) || (int)$i['original_amount'] === (int)$i['amount']) {
                        return false;
                    }
                    // Kecualikan keringanan murni (charge_remaining === false)
                    if (array_key_exists('charge_remaining', $i) && $i['charge_remaining'] === false) {
                        return false;
                    }
                    return true;
                })
                ->values()
                ->toArray();

            if (count($rincianCicilanItems) > 0) {
                $cicilanType = 'edit_nominal';
            } else {
                $cicilanType = 'input_manual';
            }
        }

        // Amount yang harus dibayar sekarang:
        // - Jika cicilan: pakai amount dari tagihan cicilan (bukan terms->total)
        // - Jika tagihan awal atau belum ada: pakai terms->total
        $amountToBePaid = $isCicilan
            ? (int) $pendingInvoice->amount
            : (int) ($costBreakdown['total'] ?? 0);

        // term_invoice: gunakan pending invoice jika ada, fallback ke tagihan non-cancel terakhir
        $termInvoice = $pendingInvoice
            ?? $allTagihans->whereNotIn('status', ['cancel'])->last();

        // Grand total keseluruhan (semua yang pernah dibayar + sisa cicilan aktif)
        // Jika sudah lunas, total tidak perlu ditambah amountToBePaid lagi
        $isLunas = $termInvoice && in_array($termInvoice->status, ['paid', 'settlement']) && !$pendingInvoice;
        $grandTotal = $isLunas ? $paidAmount : ($paidAmount + $amountToBePaid);

        // Parent readiness form: only show/query when enabled for user's jenjang (default on)
        $parentReadinessFormEnabled = $user->jenjang
            ? (bool) ($user->jenjang->parent_readiness_form_active ?? true)
            : true;
        $parentReadinessForm = $parentReadinessFormEnabled
            ? ParentReadinessForm::where('user_id', $user->id)
            ->where('form_type', ParentReadinessForm::FORM_TYPE_PARENT_READINESS)
            ->first()
            : null;

        $data = [
            'user'                          => $user,
            'page_title'                    => 'Daftar Ulang',
            'cost_breakdown'                => $costBreakdown,
            'term'                          => $term,
            'term_invoice'                  => $termInvoice,
            'all_tagihans'                  => $allTagihans,
            'paid_tagihans'                 => $paidTagihans,
            'paid_amount'                   => $paidAmount,
            'pending_invoice'               => $pendingInvoice,
            'is_cicilan'                    => $isCicilan,
            'cicilan_type'                  => $cicilanType,
            'rincian_cicilan_items'         => $rincianCicilanItems,
            'amount_to_be_paid'             => $amountToBePaid,
            'grand_total'                   => $grandTotal,
            'parent_readiness_form_enabled' => $parentReadinessFormEnabled,
            'parent_readiness_form'         => $parentReadinessForm,
            'midtrans_admin_fee'            => SettingsHelper::getAdminFee('midtrans'),
            'bsi_admin_fee'                 => SettingsHelper::getAdminFee('bsi'),
        ];

        return view('term', $data);
    }

    /**
     * Calculate term cost breakdown for user
     */
    private function calculateTermCostBreakdown(User $user)
    {
        $userJenjang = $user->jenjang_id;
        $userGender = $user->jenis_kelamin;
        $userKategori = $user->kategori->kategori ?? null;
        $userAgeGroupConfigId = $user->userAgeGroup?->age_group_config_id ?? null;

        // Get DU (Daftar Ulang) costs
        $duItems = BayaJenis::with(['biayaItem', 'jenjang', 'ageGroupConfig'])
            ->where('category', 'DU')
            ->get()
            ->groupBy('biayaItem.id');

        $breakdown = [];
        $total = 0;

        foreach ($duItems as $biayaItemId => $itemGroup) {
            $bestItem = $this->findBestItem($itemGroup, $userJenjang, $userGender, $userKategori, $userAgeGroupConfigId);

            if ($bestItem) {
                $breakdown[] = [
                    'name'            => $bestItem->biayaItem->name,
                    'amount'          => $bestItem->nominal,
                    'original_amount' => $bestItem->nominal,
                    'group'           => $bestItem->group
                ];
                $total += $bestItem->nominal;
            }
        }

        // Tambahkan SPP ke rincian jika ada pilihan SPP
        $keuangan = Keuangan::where('user_id', $user->id)->first();
        if ($keuangan && $keuangan->spp_amount > 0) {
            $breakdown[] = [
                'name'            => 'Sumbangan Pengembangan Institusi (SPP)',
                'amount'          => $keuangan->spp_amount,
                'original_amount' => $keuangan->spp_amount,
                'group'           => 'SPP'
            ];
            $total += $keuangan->spp_amount;
        }

        // Tambahkan Infaq ke rincian jika ada
        if ($keuangan && $keuangan->infaq_amount > 0) {
            $breakdown[] = [
                'name'            => 'Infaq',
                'amount'          => $keuangan->infaq_amount,
                'original_amount' => $keuangan->infaq_amount,
                'group'           => 'INFAQ'
            ];
            $total += $keuangan->infaq_amount;
        }

        return [
            'total'    => $total,
            'breakdown' => $breakdown
        ];
    }

    /**
     * Find best matching item based on user criteria
     */
    private function findBestItem($itemGroup, $userJenjang, $userGender, $userKategori, $userAgeGroupConfigId = null)
    {
        $bestItem = null;

        // Priority 1: Find items matching user's jenjang
        $jenjangMatchedItems = [];
        foreach ($itemGroup as $item) {
            if ($item->jenjang_id == $userJenjang || $item->jenjang_id === null) {
                $jenjangMatchedItems[] = $item;
            }
        }

        // If user has age group, FILTER FIRST to only include items with matching age group or no age group
        if ($userAgeGroupConfigId && !empty($jenjangMatchedItems)) {
            $filteredByAgeGroup = [];
            foreach ($jenjangMatchedItems as $item) {
                // Only include items with matching age group OR no age group
                if ($item->age_group_config_id == $userAgeGroupConfigId || $item->age_group_config_id === null) {
                    $filteredByAgeGroup[] = $item;
                }
            }
            $jenjangMatchedItems = $filteredByAgeGroup;
        }

        if (!empty($jenjangMatchedItems)) {
            // Priority 2: Find matching gender (from items already filtered by age group)
            foreach ($jenjangMatchedItems as $item) {
                if ($item->group == $userGender) {
                    $bestItem = $item;
                    break;
                }
            }

            // Priority 3: Find matching kategori
            if (!$bestItem) {
                foreach ($jenjangMatchedItems as $item) {
                    if ($item->group == $userKategori) {
                        $bestItem = $item;
                        break;
                    }
                }
            }

            // Priority 4: Find "Semua Gender"
            if (!$bestItem) {
                foreach ($jenjangMatchedItems as $item) {
                    if ($item->group == 'Semua Gender') {
                        $bestItem = $item;
                        break;
                    }
                }
            }

            // Priority 5: Take first jenjang-matched item (already filtered by age group if user has one)
            if (!$bestItem) {
                $bestItem = $jenjangMatchedItems[0];
            }
        }

        return $bestItem;
    }

    /**
     * Generate Midtrans payment for term registration
     */
    /**
     * Generate Midtrans/BSI payment for term registration
     */
    public function pay(Request $request)
    {
        // Check if Midtrans is enabled and properly configured
        // Note: For BSI we might not need Midtrans check, but let's keep it safe or move it inside midtrans block if we want to allow BSI without Midtrans
        // For now, assuming payment system generally requires this check or we can skip it for BSI.
        // Let's modify: Check if specific provider is enabled? 
        // Or just proceed. The SettingsHelper::isMidtransEnabled() check is mainly for Midtrans. 
        // If BSI is standalone, we shouldn't block it if Midtrans is disabled.
        // However, the existing code blocks everything. Let's keep it for now or relax it?
        // Let's relax it inside the logic if needed, but for now assuming user has Midtrans enabled as base.
        // Actually, let's remove the block at the top and check per provider.

        $user = Session::get('user');
        $payment_method_selected = $request->input('payment_method', 'midtrans');

        // Get term data from database if exists, otherwise calculate from BayaJenis
        $term = Term::where('user_id', $user->id)->first();

        if ($term && $term->rincian && !empty($term->rincian)) {
            // Use data from terms table (may have been edited by admin)
            $costBreakdown = [
                'total' => $term->total ?? 0,
                'breakdown' => $term->rincian ?? []
            ];
        } else {
            // Calculate term cost breakdown directly from financial form data
            $costBreakdown = $this->calculateTermCostBreakdown($user);

            // Save to terms table if not exists
            if (!$term) {
                Term::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'rincian' => $costBreakdown['breakdown'],
                        'total' => $costBreakdown['total']
                    ]
                );
            }
        }

        // Hanya ambil tagihan yang benar-benar pending (bukan settlement/cancel)
        $existingInvoice = Tagihan::where('user_id', $user->id)
            ->where('item_type', 'term')
            ->where('status', 'pending')
            ->first();

        // -----------------------------------------------------------------------
        // FIX: Deteksi skenario "Ganti Metode Pembayaran"
        // Saat user ganti metode, changePaymentMethod() men-cancel tagihan lama,
        // lalu langsung memanggil pay() tanpa reload halaman.
        // Akibatnya existingInvoice = null → amount jatuh ke costBreakdown['total'].
        //
        // Solusi: frontend mengirim cancelled_order_id (order_id tagihan yang baru
        // saja di-cancel). Backend lookup tagihan cancel berdasarkan order_id PERSIS,
        // bukan nebak dengan ->latest() yang bisa ambil cancel lama.
        // Jika cancelled_order_id tidak ada, fallback ke ->latest() untuk kompatibilitas.
        // -----------------------------------------------------------------------
        $cancelledReferenceInvoice = null;
        if (!$existingInvoice) {
            $cancelledOrderId = $request->input('cancelled_order_id');

            if ($cancelledOrderId) {
                // Lookup spesifik — paling aman, tidak ada ambiguitas
                $cancelledReferenceInvoice = Tagihan::where('user_id', $user->id)
                    ->where('item_type', 'term')
                    ->where('order_id', $cancelledOrderId)
                    ->where('status', 'cancel')
                    ->first();
            }

            if (!$cancelledReferenceInvoice) {
                // Fallback: ambil cancel terbaru (kompatibilitas jika cancelled_order_id tidak dikirim)
                $cancelledReferenceInvoice = Tagihan::where('user_id', $user->id)
                    ->where('item_type', 'term')
                    ->where('status', 'cancel')
                    ->latest()
                    ->first();
            }
        }

        // Tentukan referensi utama (pending saat ini atau cancel terbaru)
        $referenceInvoice = $existingInvoice ?? $cancelledReferenceInvoice;

        // Simpan konteks tagihan asli (item_name) sebelum diproses
        $originalItemName = $referenceInvoice?->item_name;

        // Deteksi tagihan manual (di-generate admin, belum pernah dikirim ke payment gateway)
        $isManualVerification = $referenceInvoice
            && ($referenceInvoice->snap_token === 'manual-verifycation'
                || $referenceInvoice->snap_url === 'manual-verifycation');

        // Tagihan cicilan aktif: hanya tagihan NON-manual dengan nama cicilan
        $isCicilan = $referenceInvoice
            && !$isManualVerification
            && $originalItemName === 'Cicilan Biaya Daftar Ulang';

        if ($cancelledReferenceInvoice) {
            \Log::info("TermController::pay() - Menggunakan referensi tagihan cancel [{$cancelledReferenceInvoice->order_id}] untuk ganti metode. isCicilan={$isCicilan}, isManual={$isManualVerification}");
        }

        // Tentukan nominal yang harus dibayar:
        // - Cicilan aktif (non-manual)         → pakai amount dari tagihan cicilan referensi
        // - Tagihan manual (admin-generated)   → pakai amount dari tagihan manual referensi
        // - Tidak ada konteks sama sekali      → pakai total dari data rincian term
        $amount = ($referenceInvoice && ($isCicilan || $isManualVerification))
            ? (int) $referenceInvoice->amount
            : (int) $costBreakdown['total'];

        if ($amount <= 0) {
            return response()->json([
                'status' => 'error',
                'msg' => 'Invalid amount. Tidak ada tagihan aktif atau nominal tidak valid.',
            ]);
        }

        // Handle Payment Methods
        $payment_methods = $request->input('payment_methods', []);

        try {
            $result = DB::transaction(function () use ($user, $amount, $costBreakdown, $payment_methods, $existingInvoice, $payment_method_selected, $isCicilan, $isManualVerification, $originalItemName, $cancelledReferenceInvoice) {
                // Calculate admin fee
                $adminFee = SettingsHelper::getAdminFee($payment_method_selected);
                $baseAmount = $amount;
                $totalAmount = $baseAmount + $adminFee;

                // Opsi A: Jika tagihan manual-verifycation, batalkan dan buat tagihan baru
                if ($isManualVerification && $existingInvoice) {
                    $existingInvoice->status = 'cancel';
                    $existingInvoice->save();
                    \Log::info("TermController::pay() - Cancelled manual-verifycation tagihan [{$existingInvoice->order_id}], creating new payment via {$payment_method_selected}.");
                    $existingInvoice = null; // Buat tagihan baru
                }

                // Konteks cicilan: tagihan cicilan aktif ATAU tagihan manual cicilan yang di-recreate
                // ATAU ganti metode dari tagihan cicilan (cancelledReferenceInvoice adalah cicilan)
                $isCicilanContext = $isCicilan
                    || ($isManualVerification && $originalItemName === 'Cicilan Biaya Daftar Ulang')
                    || ($cancelledReferenceInvoice && $originalItemName === 'Cicilan Biaya Daftar Ulang');

                // Build item details from breakdown
                $itemDetails = [];
                if ($isCicilanContext) {
                    $itemDetails[] = [
                        'id'       => 'TERM-CICILAN',
                        'price'    => $baseAmount,
                        'quantity' => 1,
                        'name'     => 'Cicilan Biaya Daftar Ulang',
                    ];
                } else {
                    foreach ($costBreakdown['breakdown'] as $index => $item) {
                        $itemDetails[] = [
                            'id'       => 'TERM-' . ($index + 1),
                            'price'    => $item['amount'],
                            'quantity' => 1,
                            'name'     => $item['name'],
                        ];
                    }
                }

                // Add admin fee item
                $itemDetails[] = [
                    'id'       => 'TERM-ADMIN',
                    'price'    => $adminFee,
                    'quantity' => 1,
                    'name'     => 'Biaya Admin',
                ];

                // Create or update invoice
                if ($existingInvoice) {
                    $tagihan = $existingInvoice;
                    $tagihan->amount = $baseAmount;
                    $tagihan->admin_fee = $adminFee;
                    $tagihan->provider = $payment_method_selected === 'bsi' ? 'bsi' : 'midtrans';
                } else {
                    // Generate unique order ID dengan loop check
                    $maxAttempts = 10;
                    $attempts = 0;
                    do {
                        $newOrderId = 'TERM-' . str_pad(mt_rand(1, 9999999), 7, 0, STR_PAD_LEFT);
                        $orderExists = Tagihan::where('order_id', $newOrderId)->exists();
                        $attempts++;
                        if ($attempts >= $maxAttempts) {
                            throw new \Exception('Gagal generate order ID unik setelah ' . $maxAttempts . ' percobaan.');
                        }
                    } while ($orderExists);

                    $tagihan = Tagihan::create([
                        'user_id'   => $user->id,
                        'order_id'  => $newOrderId,
                        'amount'    => $baseAmount,
                        'admin_fee' => $adminFee,
                        'item_type' => 'term',
                        'item_name' => $isCicilanContext ? 'Cicilan Biaya Daftar Ulang' : 'Biaya Daftar Ulang',
                        'item_id'   => null,
                        'status'    => 'pending',
                        'provider'  => $payment_method_selected === 'bsi' ? 'bsi' : 'midtrans',
                    ]);
                }

                // If BSI
                if ($payment_method_selected === 'bsi') {
                    // Check if SettingsHelper allows BSI (optional check)
                    // $bsiEnabled = SettingsHelper::isBSIEnabled(); // If needed

                    $bsiService = new \App\Services\BSIPaymentService();

                    // If existing invoice already has VA, maybe return it? 
                    // But assume we want to refresh or ensure it exists.
                    // BSIPaymentService::createInvoice usually handles creating new VA if not exists or updating
                    // Note: Check what createInvoice does. In KeuanganController it calls it.

                    // If we are reusing existing invoice, check if va_number exists
                    if ($existingInvoice && $existingInvoice->va_number && $existingInvoice->provider === 'bsi') {
                        // Already has VA
                        $tagihan->save(); // Save any updates
                        return [
                            'status' => 'success',
                            'provider' => 'bsi',
                            'order_id' => $tagihan->order_id,
                            'va_number' => $tagihan->va_number,
                            'amount' => $totalAmount,
                            'expired_at' => $tagihan->expired_at ? $tagihan->expired_at->format('d M Y H:i') : now()->addDays(1)->format('d M Y H:i')
                        ];
                    }

                    $response = $bsiService->createInvoice($tagihan, $user);

                    if (isset($response['data']['va'])) {
                        $tagihan->va_number = $response['data']['va'];
                        $tagihan->save();

                        return [
                            'status' => 'success',
                            'provider' => 'bsi',
                            'order_id' => $tagihan->order_id,
                            'va_number' => $tagihan->va_number,
                            'amount' => $totalAmount,
                            'expired_at' => now()->addDays(1)->format('d M Y H:i')
                        ];
                    } else {
                        throw new \Exception('Gagal mendapatkan nomor VA BSI.');
                    }
                }

                // If Midtrans
                // Check if Midtrans is enabled
                if (!SettingsHelper::isMidtransEnabled()) {
                    throw new \Exception('Midtrans payment is not enabled.');
                }

                // If existing invoice has valid snap token and amount hasn't changed drastically (already handled by creating new if needed?)
                // Actually we just updated amount. So regenerate token.

                $payload = [
                    'transaction_details' => [
                        'order_id'     => $tagihan->order_id,
                        'gross_amount' => $totalAmount,
                    ],
                    'customer_details' => [
                        'first_name' => $user->full_name,
                        'email'      => $user->email ?: null,
                    ],
                    'item_details' => $itemDetails,
                ];

                // Add payment method restrictions if specified
                if (!empty($payment_methods) && is_array($payment_methods)) {
                    $payload['enabled_payments'] = $payment_methods;
                }

                $snapToken = \Midtrans\Snap::getSnapToken($payload);
                $tagihan->snap_token = $snapToken;
                $tagihan->status = 'pending';
                $tagihan->save();

                return [
                    'status'     => 'success',
                    'provider'   => 'midtrans',
                    'snap_token' => $snapToken,
                    'order_id'   => $tagihan->order_id
                ];
            });

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'msg' => $e->getMessage()
            ]);
        }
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

        $user = Session::get('user');

        try {
            DB::transaction(function () use ($user, $old_order_id) {
                // Find old transaction
                $oldTagihan = Tagihan::where('order_id', $old_order_id)
                    ->where('user_id', $user->id)
                    ->where('item_type', 'term')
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
                    // Skip Midtrans API call untuk tagihan yang belum pernah dikirim ke Midtrans (manual-verifycation)
                    $isManualTagihan = $oldTagihan->snap_token === 'manual-verifycation'
                        || $oldTagihan->snap_url === 'manual-verifycation';
                    if (!$isManualTagihan) {
                        try {
                            \Midtrans\Transaction::cancel($old_order_id);
                        } catch (\Exception $e) {
                            \Log::warning('Failed to cancel transaction via Midtrans API: ' . $e->getMessage());
                        }
                    } else {
                        \Log::info("Skipping Midtrans API cancel for manual-verifycation tagihan: {$old_order_id}");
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
