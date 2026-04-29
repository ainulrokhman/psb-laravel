<?php

namespace App\Http\Controllers;

use App\Models\Tagihan;
use App\Models\Term;
use App\Models\User;
use App\Models\BayaItem;
use App\Models\BayaJenis;
use App\Models\Kategori;
use App\Traits\JenjangFilterable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;

class TagihanController extends Controller
{
    use JenjangFilterable;
    public function __construct()
    {
        $this->middleware(['web', 'check.session']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $adminJenjangId = $this->getAdminJenjangId();

        // Filter jenjangs for admin jenjang
        $jenjangsQuery = \App\Models\Jenjang::query();
        if ($adminJenjangId) {
            $jenjangsQuery->where('id', $adminJenjangId);
        }

        $data = [
            'page_title' => 'Manajemen Tagihan',
            'baya_jenis' => BayaJenis::with('biayaItem')->get(),
            'baya_items' => BayaItem::orderBy('name')->get(['id', 'name']),
            'jenjangs' => $jenjangsQuery->get(),
            'kategoris' => Kategori::where('enabled', true)->orderBy('kategori')->get(),
            'adminJenjangId' => $adminJenjangId,
        ];
        return view('admin.tagihan', $data);
    }

    /**
     * Get tagihan data for DataTables
     */
    public function getData()
    {
        $adminJenjangId = $this->getAdminJenjangId();

        $tagihans = Tagihan::with(['user.jenjang'])->select('tagihans.*');

        return DataTables::of($tagihans)
            ->filter(function ($query) use ($adminJenjangId) {
                // Filter by jenjang for admin jenjang
                if ($adminJenjangId) {
                    $query->whereHas('user', function ($userQuery) use ($adminJenjangId) {
                        $userQuery->where('jenjang_id', $adminJenjangId);
                    });
                }

                // Item type filter
                if (request()->has('item_type_filter') && !empty(request('item_type_filter'))) {
                    $itemTypeFilter = request('item_type_filter');
                    $query->where('item_type', $itemTypeFilter);
                }

                // Status filter
                if (request()->has('status_filter') && !empty(request('status_filter'))) {
                    $statusFilter = request('status_filter');
                    $query->where('status', $statusFilter);
                }

                // Jenjang filter (only for super admin)
                if (!$adminJenjangId && request()->has('jenjang_filter') && !empty(request('jenjang_filter'))) {
                    $jenjangFilter = request('jenjang_filter');
                    $query->whereHas('user', function ($userQuery) use ($jenjangFilter) {
                        $userQuery->where('jenjang_id', $jenjangFilter);
                    });
                }

                // Kategori filter
                if (request()->has('kategori_filter') && !empty(request('kategori_filter'))) {
                    $kategoriFilter = request('kategori_filter');
                    $query->whereHas('user', function ($userQuery) use ($kategoriFilter) {
                        $userQuery->where('kategori_id', $kategoriFilter);
                    });
                }

                // Date range filter for settlement_time
                if (request()->has('start_date') && !empty(request('start_date'))) {
                    $query->whereDate('settlement_time', '>=', request('start_date'));
                }

                if (request()->has('end_date') && !empty(request('end_date'))) {
                    $query->whereDate('settlement_time', '<=', request('end_date'));
                }

                // Default DataTables search functionality
                if (request()->has('search') && !empty(request('search')['value'])) {
                    $searchValue = request('search')['value'];
                    $query->where(function ($q) use ($searchValue) {
                        $q->where('order_id', 'like', "%{$searchValue}%")
                            ->orWhere('item_name', 'like', "%{$searchValue}%")
                            ->orWhere('item_type', 'like', "%{$searchValue}%")
                            ->orWhere('status', 'like', "%{$searchValue}%")
                            ->orWhere('amount', 'like', "%{$searchValue}%")
                            ->orWhereHas('user', function ($userQuery) use ($searchValue) {
                                $userQuery->where('full_name', 'like', "%{$searchValue}%")
                                    ->orWhere('phone', 'like', "%{$searchValue}%")
                                    ->orWhere('email', 'like', "%{$searchValue}%");
                            });
                    });
                }
            })
            ->addIndexColumn()
            ->addColumn('user_name', function ($tagihan) {
                return $tagihan->user ? $tagihan->user->full_name : 'N/A';
            })
            ->addColumn('user_phone', function ($tagihan) {
                return $tagihan->user ? $tagihan->user->phone : 'N/A';
            })
            ->addColumn('user_jenjang', function ($tagihan) {
                return $tagihan->user && $tagihan->user->jenjang ? $tagihan->user->jenjang->jenjang : 'N/A';
            })
            ->addColumn('amount_formatted', function ($tagihan) {
                return 'Rp ' . number_format($tagihan->total_amount, 0, ',', '.');
            })
            ->addColumn('created_at_formatted', function ($tagihan) {
                return $tagihan->created_at ? $tagihan->created_at->format('d/m/Y H:i') : '-';
            })
            ->addColumn('settlement_time_formatted', function ($tagihan) {
                return $tagihan->settlement_time ? $tagihan->settlement_time->format('d/m/Y H:i') : '-';
            })
            ->editColumn('settlement_time', function ($tagihan) {
                return $tagihan->settlement_time ? $tagihan->settlement_time->format('Y-m-d H:i:s') : null;
            })
            ->editColumn('updated_at', function ($tagihan) {
                return $tagihan->updated_at ? $tagihan->updated_at->format('Y-m-d H:i:s') : null;
            })
            ->addColumn('status_badge', function ($tagihan) {
                $badgeClass = '';
                switch ($tagihan->status) {
                    case 'pending':
                        $badgeClass = 'badge-warning';
                        break;
                    case 'paid':
                        $badgeClass = 'badge-success';
                        break;
                    case 'settlement':
                        $badgeClass = 'badge-success';
                        break;
                    case 'failed':
                        $badgeClass = 'badge-danger';
                        break;
                    case 'expired':
                        $badgeClass = 'badge-secondary';
                        break;
                    default:
                        $badgeClass = 'badge-info';
                }
                $statusText = $tagihan->status;
                if ($tagihan->status === 'paid' || $tagihan->status === 'settlement') {
                    $statusText = 'Lunas';
                }
                return '<span class="badge ' . $badgeClass . '">' . ucfirst($statusText) . '</span>';
            })
            ->addColumn('action', function ($tagihan) {
                // Check if invoice is paid (lunas)
                $isPaid = in_array($tagihan->status, ['paid', 'settlement']);

                // Check if snap_url is manual-verification
                $isManualVerification = $tagihan->snap_url === 'manual-verifycation';

                // Show delete button only if:
                // 1. Invoice is not paid, OR
                // 2. Invoice is paid but snap_url is manual-verification
                $showDeleteButton = !$isPaid || ($isPaid && $isManualVerification);

                // Show edit button only if invoice is not paid
                $showEditButton = !$isPaid || ($isPaid && $isManualVerification);

                $deleteButton = '';
                if ($showDeleteButton) {
                    $deleteButton = <<<EOD
                                <button class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm delete-tagihan" data-id="$tagihan->id" title="Hapus">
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

                $editButton = '';
                if ($showEditButton) {
                    $editButton = <<<EOD
                                <button class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1 edit-tagihan" data-id="$tagihan->id" title="Edit">
                                    <i class="ki-duotone ki-pencil fs-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </button>
                    EOD;
                }

                return <<<EOD
                            <div class="d-flex justify-content-end flex-shrink-0">
                                <button class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1 preview-tagihan" data-id="$tagihan->id" title="Preview">
                                    <i class="ki-duotone ki-eye fs-3">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                    </i>
                                </button>
                                $editButton
                                $deleteButton
                            </div>
                        EOD;
            })
            ->rawColumns(['status_badge', 'action'])
            ->make(true);
    }

    /**
     * Store a newly created resource in storage (batch: one user, multiple items).
     */
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'status' => 'required|in:pending,paid,settlement,failed,expired',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:baya_items,id',
            'items.*.item_name' => 'required|string',
            'items.*.amount' => 'required|integer|min:1',
        ]);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId) {
            $user = User::findOrFail($request->user_id);
            if ($user->jenjang_id != $adminJenjangId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Anda tidak memiliki akses untuk membuat tagihan untuk user ini.'
                ], 403);
            }
        }

        try {
            DB::beginTransaction();

            $created = [];
            foreach ($request->items as $item) {
                $tagihan = Tagihan::create([
                    'user_id' => $request->user_id,
                    'order_id' => $this->generateOrderId('manual'),
                    'amount' => (int) $item['amount'],
                    'admin_fee' => 0,
                    'item_type' => 'manual',
                    'item_name' => $item['item_name'],
                    'item_id' => (int) $item['item_id'],
                    'status' => $request->status,
                    'snap_url' => 'manual-verifycation',
                    'snap_token' => 'manual-verifycation',
                ]);
                $created[] = $tagihan;
            }

            DB::commit();

            $count = count($created);
            return response()->json([
                'status' => 'success',
                'message' => $count === 1
                    ? 'Tagihan berhasil dibuat!'
                    : "{$count} tagihan berhasil dibuat!",
                'data' => $created,
                'count' => $count,
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $tagihan = Tagihan::with('user')->findOrFail($id);

            // Check access for admin jenjang
            $adminJenjangId = $this->getAdminJenjangId();
            if ($adminJenjangId && $tagihan->user->jenjang_id != $adminJenjangId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Anda tidak memiliki akses ke tagihan ini.'
                ], 403);
            }

            // Add formatted dates for better display
            $tagihan->formatted_created_at = $tagihan->created_at ? $tagihan->created_at->format('d/m/Y H:i:s') : null;
            $tagihan->formatted_updated_at = $tagihan->updated_at ? $tagihan->updated_at->format('d/m/Y H:i:s') : null;
            $tagihan->formatted_settlement_time = $tagihan->settlement_time ? $tagihan->settlement_time->format('d/m/Y H:i:s') : null;
            $tagihan->formatted_last_webhook_at = $tagihan->last_webhook_at ? $tagihan->last_webhook_at->format('d/m/Y H:i:s') : null;

            // Untuk tagihan daftar ulang (term), sertakan rincian dari tabel terms
            $tagihan->rincian = [];
            $tagihan->term_total = null;
            if ($tagihan->item_type === 'term') {
                $term = Term::where('user_id', $tagihan->user_id)->first();
                
                if ($tagihan->item_name === 'Cicilan Biaya Daftar Ulang') {
                    // Jika ini adalah tagihan cicilan, rinciannya cukup menampilkan item sisa cicilan
                    $tagihan->rincian = [
                        [
                            'name' => 'Sisa Cicilan Daftar Ulang',
                            'amount' => $tagihan->amount
                        ]
                    ];
                    $tagihan->term_total = (float) $tagihan->amount;
                } else if ($term && $term->rincian) {
                    // Jika ini tagihan awal, tampilkan rincian item sesungguhnya
                    $tagihan->rincian = $term->rincian;
                    $tagihan->term_total = (float) $term->total;
                }
            }

            return response()->json([
                'status' => 'success',
                'data' => $tagihan
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tagihan tidak ditemukan: ' . $e->getMessage()
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'amount' => 'required|integer|min:1',
            'item_type' => 'required|string',
            'item_name' => 'required|string',
            'item_id' => 'nullable|integer',
            'status' => 'required|in:pending,paid,settlement,failed,expired'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        $tagihan = Tagihan::with('user')->findOrFail($id);

        if ($adminJenjangId) {
            if ($tagihan->user->jenjang_id != $adminJenjangId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Anda tidak memiliki akses ke tagihan ini.'
                ], 403);
            }

            // Check if new user_id is from same jenjang
            $newUser = User::findOrFail($request->user_id);
            if ($newUser->jenjang_id != $adminJenjangId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Anda tidak memiliki akses untuk mengubah tagihan ke user ini.'
                ], 403);
            }
        }

        try {
            DB::beginTransaction();

            $tagihan->update([
                'user_id' => $request->user_id,
                'amount' => $request->amount,
                'item_type' => $request->item_type,
                'item_name' => $request->item_name,
                'item_id' => $request->item_id,
                'status' => $request->status,
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Tagihan berhasil diperbarui!',
                'data' => $tagihan
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $tagihan = Tagihan::with('user')->findOrFail($id);

            // Check access for admin jenjang
            $adminJenjangId = $this->getAdminJenjangId();
            if ($adminJenjangId && $tagihan->user->jenjang_id != $adminJenjangId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Anda tidak memiliki akses untuk menghapus tagihan ini.'
                ], 403);
            }

            $tagihanItemType = $tagihan->item_type;
            $tagihanItemName = $tagihan->item_name;
            $tagihanUserId = $tagihan->user_id;

            $tagihan->delete();

            // Restore Term outstanding_amount and charge_remaining if an installment is deleted
            if ($tagihanItemType === 'term' && $tagihanItemName === 'Cicilan Biaya Daftar Ulang') {
                $term = Term::where('user_id', $tagihanUserId)->first();
                if ($term) {
                    $rincian = $term->rincian ?? [];
                    $recalculatedOutstanding = 0;

                    foreach ($rincian as &$item) {
                        $amt = (int) ($item['amount'] ?? 0);
                        $orig = (int) ($item['original_amount'] ?? $amt);
                        $diff = $orig - $amt;

                        if ($diff > 0) {
                            // If it's not explicitly Keringanan (false), it was a Cicilan whose flag was removed by generation
                            if (!isset($item['charge_remaining']) || $item['charge_remaining'] === null) {
                                $item['charge_remaining'] = true;
                            }
                            
                            // Sum up all valid outstanding amounts
                            if (($item['charge_remaining'] ?? false) === true) {
                                $recalculatedOutstanding += $diff;
                            }
                        }
                    }
                    unset($item);

                    $term->rincian = array_values($rincian);
                    $term->outstanding_amount = $recalculatedOutstanding;
                    $term->save();
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Tagihan berhasil dihapus!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get users for dropdown (all) or Select2 server-side (format=select2).
     */
    public function getUsers(Request $request)
    {
        $adminJenjangId = $this->getAdminJenjangId();

        if ($request->get('format') === 'select2') {
            $search = $request->get('search');
            $perPage = (int) $request->get('per_page', 20);
            $perPage = $perPage >= 1 && $perPage <= 100 ? $perPage : 20;

            $usersQuery = User::select('id', 'full_name', 'phone', 'email')
                ->where('full_name', '!=', null)
                ->whereHas('role', function ($query) {
                    $query->where('name', 'Santri');
                });

            if ($adminJenjangId) {
                $usersQuery->where('jenjang_id', $adminJenjangId);
            }

            if (!empty($search) && trim($search) !== '') {
                $term = trim($search);
                $usersQuery->where(function ($q) use ($term) {
                    $q->where('full_name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            }

            $paginator = $usersQuery->orderBy('full_name')->paginate($perPage);
            $results = [];
            foreach ($paginator->items() as $user) {
                $results[] = [
                    'id' => $user->id,
                    'text' => $user->full_name . ($user->phone ? ' - ' . $user->phone : ''),
                ];
            }

            return response()->json([
                'success' => true,
                'results' => $results,
                'pagination' => ['more' => $paginator->hasMorePages()],
            ]);
        }

        // Legacy: return all users (no pagination)
        $usersQuery = User::select('id', 'full_name', 'phone', 'email')
            ->where('full_name', '!=', null)
            ->whereHas('role', function ($query) {
                $query->where('name', 'Santri');
            });

        if ($adminJenjangId) {
            $usersQuery->where('jenjang_id', $adminJenjangId);
        }

        $users = $usersQuery->orderBy('full_name')->get();
        return response()->json($users);
    }

    /**
     * Get BayaItem for Select2 server-side dropdown.
     */
    public function getBayaItems(Request $request)
    {
        if ($request->get('format') !== 'select2') {
            return response()->json(['success' => false, 'results' => [], 'pagination' => ['more' => false]]);
        }

        $search = $request->get('search');
        $perPage = (int) $request->get('per_page', 20);
        $perPage = $perPage >= 1 && $perPage <= 100 ? $perPage : 20;

        $query = BayaItem::query()->select('id', 'name');
        if (!empty($search) && trim($search) !== '') {
            $term = trim($search);
            $query->where('name', 'like', "%{$term}%");
        }

        $paginator = $query->orderBy('name')->paginate($perPage);
        $results = [];
        foreach ($paginator->items() as $item) {
            $results[] = ['id' => $item->id, 'text' => $item->name];
        }

        return response()->json([
            'success' => true,
            'results' => $results,
            'pagination' => ['more' => $paginator->hasMorePages()],
        ]);
    }

    /**
     * Get summary statistics for tagihan
     */
    public function getSummary()
    {
        $adminJenjangId = $this->getAdminJenjangId();

        $query = Tagihan::query();

        // Filter by jenjang for admin jenjang only
        if ($adminJenjangId) {
            $query->whereHas('user', function ($userQuery) use ($adminJenjangId) {
                $userQuery->where('jenjang_id', $adminJenjangId);
            });
        }

        // Apply date range filter if provided
        if (request()->has('start_date') && !empty(request('start_date'))) {
            $query->whereDate('settlement_time', '>=', request('start_date'));
        }

        if (request()->has('end_date') && !empty(request('end_date'))) {
            $query->whereDate('settlement_time', '<=', request('end_date'));
        }

        // Summary shows total data with filters applied
        $total_tagihan = (clone $query)->count();
        $total_lunas = (clone $query)->where('status', 'settlement')->count();
        $total_pending = (clone $query)->where('status', 'pending')->count();

        // Calculate total nilai (amount only, without admin_fee) for settlement status only
        $total_nilai = (clone $query)
            ->where('status', 'settlement')
            ->sum('amount');

        // Calculate total nilai for formulir (settlement status only, without admin_fee)
        $total_nilai_formulir = (clone $query)
            ->where('status', 'settlement')
            ->where('item_type', 'formulir')
            ->sum('amount');

        // Calculate total nilai for term/daftar ulang (settlement status only, without admin_fee)
        $total_nilai_term = (clone $query)
            ->where('status', 'settlement')
            ->where('item_type', 'term')
            ->sum('amount');

        // Calculate total nilai for manual
        $total_nilai_manual = (clone $query)
            ->where('status', 'settlement')
            ->where('item_type', 'manual')
            ->sum('amount');

        return response()->json([
            'total_tagihan' => $total_tagihan,
            'total_lunas' => $total_lunas,
            'total_pending' => $total_pending,
            'total_nilai' => $total_nilai,
            'total_nilai_formulir' => $total_nilai_formulir,
            'total_nilai_term' => $total_nilai_term,
            'total_nilai_manual' => $total_nilai_manual,
            'total_nilai_formatted' => 'Rp ' . number_format($total_nilai, 0, ',', '.'),
            'total_nilai_formulir_formatted' => 'Rp ' . number_format($total_nilai_formulir, 0, ',', '.'),
            'total_nilai_term_formatted' => 'Rp ' . number_format($total_nilai_term, 0, ',', '.'),
            'total_nilai_manual_formatted' => 'Rp ' . number_format($total_nilai_manual, 0, ',', '.')
        ]);
    }

    /**
     * Set registration fee override for a specific user (admin-only).
     *
     * Allows admin to:
     *   - Mark a user as free (is_free_registration = true)
     *   - Set a custom nominal (custom_form_cost)
     *   - Reset to jenjang/global default (both null)
     *
     * Guards (R9): blocked if the user already has a paid non-free formulir tagihan.
     */
    public function setUserRegistrationFee(Request $request, $userId)
    {
        $request->validate([
            'is_free'          => 'required|boolean',
            'custom_form_cost' => [
                'nullable',
                'integer',
                'min:0',
                \Illuminate\Validation\Rule::requiredIf(!$request->boolean('is_free') && $request->filled('custom_form_cost')),
            ],
        ]);

        $user = User::findOrFail($userId);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $user->jenjang_id != $adminJenjangId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Anda tidak memiliki akses ke user ini.',
            ], 403);
        }

        // R9: Block if user already has a paid non-free formulir tagihan
        $hasPaidNonFree = Tagihan::where('user_id', $userId)
            ->where('item_type', 'formulir')
            ->whereIn('status', ['paid', 'settlement'])
            ->where('is_free', false)
            ->exists();

        if ($hasPaidNonFree) {
            return response()->json([
                'status'  => 'error',
                'message' => 'User sudah memiliki pembayaran formulir yang lunas. Biaya tidak dapat diubah.',
            ], 422);
        }

        // If resetting from free → remove the auto-created free tagihan so user can pay normally
        $isFree = $request->boolean('is_free');
        if (!$isFree) {
            Tagihan::where('user_id', $userId)
                ->where('item_type', 'formulir')
                ->where('is_free', true)
                ->delete();
        }

        $user->update([
            'is_free_registration' => $isFree,
            'custom_form_cost'     => $isFree ? null : $request->custom_form_cost,
        ]);

        // R4: Invalidate settings cache (global key cached in Settings model)
        \Illuminate\Support\Facades\Cache::forget('setting_form_cost');

        $effectiveCost = \App\Helpers\SettingsHelper::getFormCost($user->fresh(['jenjang']));

        return response()->json([
            'status'        => 'success',
            'message'       => 'Biaya pendaftaran user berhasil diperbarui.',
            'effective_cost' => $effectiveCost,
        ]);
    }

    /**
     * Generate unique order ID
     */
    private function generateOrderId($itemType)
    {
        $prefix = strtoupper($itemType);
        $random = str_pad(mt_rand(1, 9999999), 7, 0, STR_PAD_LEFT);
        return $prefix . '-' . $random;
    }
}
