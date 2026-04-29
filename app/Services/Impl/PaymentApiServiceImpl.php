<?php

namespace App\Services\Impl;

use App\Models\Tagihan;
use App\Services\PaymentApiService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PaymentApiServiceImpl implements PaymentApiService
{
    /**
     * Get payment history with filtering and pagination.
     *
     * @param array $filters
     * @return LengthAwarePaginator
     */
    public function getPaymentHistory(array $filters): LengthAwarePaginator
    {
        $query = Tagihan::query()
            ->select([
                'id', 'user_id', 'order_id', 'amount', 'item_name', 'item_type',
                'status', 'settlement_time', 'created_at', 'updated_at'
            ])
            ->with(['user' => function ($q) {
                $q->select(['id', 'full_name', 'phone', 'jenjang_id', 'kategori_id'])
                  ->with([
                      'nomorPendaftaran:id,user_id,nomor', 
                      'jenjang:id,jenjang', 
                      'kategori:id,kategori',
                      'terms:id,user_id,rincian'
                  ]);
            }])
            ->paid()
            ->latest();

        // Filter by user_id (student)
        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        // Filter by status
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Filter by item_type
        if (!empty($filters['item_type'])) {
            $query->where('item_type', $filters['item_type']);
        }

        // Filter by date range (created_at)
        if (!empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        // Filter by date range (settlement_time)
        if (!empty($filters['settlement_start_date'])) {
            $query->whereDate('settlement_time', '>=', $filters['settlement_start_date']);
        }
        if (!empty($filters['settlement_end_date'])) {
            $query->whereDate('settlement_time', '<=', $filters['settlement_end_date']);
        }

        // Filter by date range (updated_at)
        if (!empty($filters['updated_start'])) {
            $query->where('updated_at', '>=', $filters['updated_start']);
        }
        if (!empty($filters['updated_end'])) {
            $query->where('updated_at', '<=', $filters['updated_end']);
        }

        // Search by order_id, student info, or item name
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('order_id', 'like', "%{$search}%")
                  ->orWhere('item_name', 'like', "%{$search}%")
                  ->orWhere('item_type', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('full_name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhereHas('nomorPendaftaran', function ($nq) use ($search) {
                             $nq->where('nomor', 'like', "%{$search}%");
                         });
                  });
            });
        }

        $perPage = $filters['per_page'] ?? 15;
        
        $paginator = $query->paginate($perPage);

        // Transform data to only important fields
        return $paginator->through(function ($tagihan) {
            $data = [
                'id'              => $tagihan->id,
                'order_id'        => $tagihan->order_id,
                'amount'          => $tagihan->amount,
                'item_name'       => $tagihan->item_name ?? ucfirst($tagihan->item_type),
                'student'         => [
                    'nama'              => $tagihan->user?->full_name,
                    'nomor_pendaftaran' => $tagihan->user?->nomorPendaftaran?->nomor,
                    'jenjang'           => $tagihan->user?->jenjang?->jenjang,
                ],
                'settlement_time' => $tagihan->settlement_time?->toIso8601String(),
            ];

            // Khusus daftar ulang (term) tampilkan rinciannya
            if ($tagihan->item_type === 'term') {
                if ($tagihan->item_name === 'Cicilan Biaya Daftar Ulang') {
                    // Mencari rincian item yang masih memiliki sisa pembayaran (outstanding)
                    $rincianAsli = $tagihan->user?->terms?->rincian ?? [];
                    $rincianSisa = [];
                    
                    foreach ($rincianAsli as $item) {
                        $amt  = (int) ($item['amount'] ?? 0);
                        $orig = (int) ($item['original_amount'] ?? $amt);
                        $diff = $orig - $amt;
                        
                        if ($diff > 0) {
                            $rincianSisa[] = [
                                'name'   => ($item['name'] ?? 'Item') . ' (Sisa)',
                                'amount' => $diff
                            ];
                        }
                    }

                    // Jika tidak ditemukan rincian sisa (mungkin data lama), fallback ke lump sum
                    if (empty($rincianSisa)) {
                        $rincianSisa[] = [
                            'name'   => 'Sisa Cicilan Daftar Ulang',
                            'amount' => (int) $tagihan->amount
                        ];
                    }

                    $data['rincian'] = $rincianSisa;
                } else {
                    // Jika ini tagihan awal, tampilkan rincian item sesungguhnya dari tabel terms
                    $data['rincian'] = $tagihan->user?->terms?->rincian;
                }
            }

            return $data;
        });
    }
}
