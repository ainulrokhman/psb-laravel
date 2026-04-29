<?php

namespace App\Services;

use App\Models\NomorPendaftaran;
use App\Models\User;
use App\Models\Tagihan;
use App\Models\Jenjang;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NomorPendaftaranService
{
    /**
     * Generate nomor pendaftaran untuk user yang sudah membayar formulir
     * Format: KKTTUUU
     * KK = kode jenjang (2 digit)
     * TT = tahun pendaftaran (2 digit terakhir)
     * UUU = urutan (3 digit)
     * 
     * @param User $user
     * @param Tagihan|null $tagihan
     * @return NomorPendaftaran|null
     */
    public function generateNomorPendaftaran(User $user, ?Tagihan $tagihan = null): ?NomorPendaftaran
    {
        // Cek apakah user sudah punya nomor pendaftaran
        if ($user->nomorPendaftaran) {
            return $user->nomorPendaftaran;
        }

        // Cek apakah user sudah membayar formulir
        if (!$tagihan) {
            $tagihan = Tagihan::where([
                ['user_id', $user->id],
                ['item_type', 'formulir']
            ])->whereIn('status', ['paid', 'settlement'])->first();
        }

        if (!$tagihan) {
            return null;
        }

        // Load jenjang user
        $jenjang = $user->jenjang;
        if (!$jenjang) {
            return null;
        }

        // Get kode jenjang (gunakan kode atau id sebagai fallback)
        $kodeJenjang = $jenjang->kode;
        if (empty($kodeJenjang)) {
            // Jika kode kosong, gunakan id yang di-pad menjadi 2 digit
            $kodeJenjang = str_pad((string)$jenjang->id, 2, '0', STR_PAD_LEFT);
        } else {
            // Pastikan kode 2 digit
            $kodeJenjang = str_pad((string)$kodeJenjang, 2, '0', STR_PAD_LEFT);
        }

        // Get tahun pendaftaran dari tanggal pembayaran atau tahun sekarang
        $tanggalPembayaran = $tagihan->settlement_time ?? $tagihan->updated_at ?? now();
        $tahunPendaftaran = (int) $tanggalPembayaran->format('Y');
        $tahunPendaftaran2Digit = substr($tahunPendaftaran, -2);

        // Get urutan terakhir untuk jenjang dan tahun ini
        $lastNomor = NomorPendaftaran::where('kode_jenjang', $kodeJenjang)
            ->where('tahun_pendaftaran', $tahunPendaftaran)
            ->orderBy('urutan', 'desc')
            ->first();

        $urutan = $lastNomor ? $lastNomor->urutan + 1 : 1;

        // Generate nomor pendaftaran
        $nomor = $kodeJenjang . $tahunPendaftaran2Digit . str_pad((string)$urutan, 3, '0', STR_PAD_LEFT);

        // Create nomor pendaftaran
        try {
            $nomorPendaftaran = NomorPendaftaran::create([
                'user_id' => $user->id,
                'nomor' => $nomor,
                'kode_jenjang' => $kodeJenjang,
                'tahun_pendaftaran' => $tahunPendaftaran,
                'urutan' => $urutan,
                'tanggal_pembayaran' => $tanggalPembayaran,
                'tagihan_id' => $tagihan->id,
            ]);

            return $nomorPendaftaran;
        } catch (\Exception $e) {
            Log::error('Failed to generate nomor pendaftaran', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Generate nomor pendaftaran untuk data lama (urut berdasarkan tanggal pembayaran)
     * 
     * @param int|null $jenjangId Filter by jenjang (optional)
     * @return array
     */
    public function generateForExistingData(?int $jenjangId = null): array
    {
        // Set memory and time limits for large datasets
        ini_set('memory_limit', '512M');
        set_time_limit(600); // 10 minutes

        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => []
        ];

        // Get semua user yang sudah membayar formulir tapi belum punya nomor pendaftaran
        $query = User::whereHas('tagihans', function ($q) {
            $q->where('item_type', 'formulir')
                ->whereIn('status', ['paid', 'settlement']);
        })
            ->whereDoesntHave('nomorPendaftaran')
            ->with(['tagihans' => function ($q) {
                $q->where('item_type', 'formulir')
                    ->whereIn('status', ['paid', 'settlement'])
                    ->orderBy('settlement_time', 'asc')
                    ->orderBy('updated_at', 'asc');
            }])
            ->with('jenjang');

        if ($jenjangId) {
            $query->where('jenjang_id', $jenjangId);
        }

        // Process in chunks to avoid memory issues
        $users = collect();
        $query->chunk(100, function ($chunk) use (&$users) {
            $users = $users->merge($chunk);
        });

        // Group by jenjang dan tahun, lalu urutkan berdasarkan tanggal pembayaran
        $grouped = [];
        foreach ($users as $user) {
            if (!$user->jenjang) {
                $results['skipped']++;
                $results['errors'][] = "User #{$user->id} tidak punya jenjang";
                continue;
            }

            $tagihan = $user->tagihans->first();
            if (!$tagihan) {
                $results['skipped']++;
                continue;
            }

            $tanggalPembayaran = $tagihan->settlement_time ?? $tagihan->updated_at ?? $user->created_at;
            $tahunPendaftaran = (int) $tanggalPembayaran->format('Y');
            $kodeJenjang = $user->jenjang->kode;
            if (empty($kodeJenjang)) {
                $kodeJenjang = str_pad((string)$user->jenjang->id, 2, '0', STR_PAD_LEFT);
            } else {
                $kodeJenjang = str_pad((string)$kodeJenjang, 2, '0', STR_PAD_LEFT);
            }

            $key = "{$kodeJenjang}_{$tahunPendaftaran}";
            if (!isset($grouped[$key])) {
                $grouped[$key] = [];
            }

            $grouped[$key][] = [
                'user' => $user,
                'tagihan' => $tagihan,
                'tanggal_pembayaran' => $tanggalPembayaran,
            ];
        }

        // Sort each group by tanggal pembayaran
        foreach ($grouped as $key => $items) {
            usort($items, function ($a, $b) {
                return $a['tanggal_pembayaran'] <=> $b['tanggal_pembayaran'];
            });
            $grouped[$key] = $items;
        }

        // Generate nomor pendaftaran untuk setiap group
        DB::beginTransaction();
        try {
            $batchData = [];
            foreach ($grouped as $key => $items) {
                list($kodeJenjang, $tahunPendaftaran) = explode('_', $key);
                $tahunPendaftaran = (int) $tahunPendaftaran;

                // Get urutan terakhir untuk jenjang dan tahun ini
                $lastNomor = NomorPendaftaran::where('kode_jenjang', $kodeJenjang)
                    ->where('tahun_pendaftaran', $tahunPendaftaran)
                    ->orderBy('urutan', 'desc')
                    ->first();

                $urutan = $lastNomor ? $lastNomor->urutan : 0;

                foreach ($items as $item) {
                    $urutan++;
                    $tahun2Digit = substr($tahunPendaftaran, -2);
                    $nomor = $kodeJenjang . $tahun2Digit . str_pad((string)$urutan, 3, '0', STR_PAD_LEFT);

                    $batchData[] = [
                        'user_id' => $item['user']->id,
                        'nomor' => $nomor,
                        'kode_jenjang' => $kodeJenjang,
                        'tahun_pendaftaran' => $tahunPendaftaran,
                        'urutan' => $urutan,
                        'tanggal_pembayaran' => $item['tanggal_pembayaran'],
                        'tagihan_id' => $item['tagihan']->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    // Insert in batches of 100 to avoid memory issues
                    if (count($batchData) >= 100) {
                        try {
                            NomorPendaftaran::insert($batchData);
                            $results['success'] += count($batchData);
                            $batchData = [];
                        } catch (\Exception $e) {
                            $results['failed'] += count($batchData);
                            $results['errors'][] = "Batch insert failed: " . $e->getMessage();
                            $batchData = [];
                        }
                    }
                }
            }

            // Insert remaining data
            if (!empty($batchData)) {
                try {
                    NomorPendaftaran::insert($batchData);
                    $results['success'] += count($batchData);
                } catch (\Exception $e) {
                    $results['failed'] += count($batchData);
                    $results['errors'][] = "Final batch insert failed: " . $e->getMessage();
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            $results['errors'][] = "Transaction failed: " . $e->getMessage();
            Log::error('Generate nomor pendaftaran failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }

        return $results;
    }

    /**
     * Regenerate nomor pendaftaran untuk data yang sudah ada
     * Menghapus nomor pendaftaran lama dan generate ulang dengan kode jenjang yang baru
     * 
     * @param int|null $jenjangId Filter by jenjang (optional)
     * @return array
     */
    public function regenerateNomorPendaftaran(?int $jenjangId = null): array
    {
        // Set memory and time limits for large datasets
        ini_set('memory_limit', '512M');
        set_time_limit(600); // 10 minutes

        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'errors' => []
        ];

        // Get semua user yang sudah punya nomor pendaftaran
        $query = User::whereHas('nomorPendaftaran')
            ->with(['tagihans' => function ($q) {
                $q->where('item_type', 'formulir')
                    ->whereIn('status', ['paid', 'settlement'])
                    ->orderBy('settlement_time', 'asc')
                    ->orderBy('updated_at', 'asc');
            }])
            ->with('jenjang')
            ->with('nomorPendaftaran');

        if ($jenjangId) {
            $query->where('jenjang_id', $jenjangId);
        }

        // Process in chunks to avoid memory issues
        $users = collect();
        $query->chunk(100, function ($chunk) use (&$users) {
            $users = $users->merge($chunk);
        });

        // Group by jenjang dan tahun, lalu urutkan berdasarkan tanggal pembayaran
        $grouped = [];
        foreach ($users as $user) {
            if (!$user->jenjang) {
                $results['skipped']++;
                $results['errors'][] = "User #{$user->id} tidak punya jenjang";
                continue;
            }

            $tagihan = $user->tagihans->first();
            if (!$tagihan) {
                $results['skipped']++;
                continue;
            }

            $tanggalPembayaran = $tagihan->settlement_time ?? $tagihan->updated_at ?? $user->created_at;
            $tahunPendaftaran = (int) $tanggalPembayaran->format('Y');
            $kodeJenjang = $user->jenjang->kode;
            if (empty($kodeJenjang)) {
                $kodeJenjang = str_pad((string)$user->jenjang->id, 2, '0', STR_PAD_LEFT);
            } else {
                $kodeJenjang = str_pad((string)$kodeJenjang, 2, '0', STR_PAD_LEFT);
            }

            $key = "{$kodeJenjang}_{$tahunPendaftaran}";
            if (!isset($grouped[$key])) {
                $grouped[$key] = [];
            }

            $grouped[$key][] = [
                'user' => $user,
                'tagihan' => $tagihan,
                'tanggal_pembayaran' => $tanggalPembayaran,
            ];
        }

        // Sort each group by tanggal pembayaran
        foreach ($grouped as $key => $items) {
            usort($items, function ($a, $b) {
                return $a['tanggal_pembayaran'] <=> $b['tanggal_pembayaran'];
            });
            $grouped[$key] = $items;
        }

        // Hapus semua nomor pendaftaran untuk user yang akan di-regenerate terlebih dahulu
        // Process deletion in chunks to avoid memory issues
        $allUserIds = collect($users)->pluck('id')->toArray();
        $chunkedUserIds = array_chunk($allUserIds, 500);
        foreach ($chunkedUserIds as $chunk) {
            NomorPendaftaran::whereIn('user_id', $chunk)->delete();
        }

        // Regenerate nomor pendaftaran untuk setiap group
        DB::beginTransaction();
        try {
            $batchData = [];
            foreach ($grouped as $key => $items) {
                list($kodeJenjang, $tahunPendaftaran) = explode('_', $key);
                $tahunPendaftaran = (int) $tahunPendaftaran;

                // Get urutan terakhir untuk jenjang dan tahun ini (dari data yang tidak di-regenerate)
                $lastNomor = NomorPendaftaran::where('kode_jenjang', $kodeJenjang)
                    ->where('tahun_pendaftaran', $tahunPendaftaran)
                    ->orderBy('urutan', 'desc')
                    ->first();

                $urutan = $lastNomor ? $lastNomor->urutan : 0;

                foreach ($items as $item) {
                    $user = $item['user'];

                    // Generate nomor baru
                    $urutan++;
                    $tahun2Digit = substr($tahunPendaftaran, -2);
                    $nomor = $kodeJenjang . $tahun2Digit . str_pad((string)$urutan, 3, '0', STR_PAD_LEFT);

                    $batchData[] = [
                        'user_id' => $user->id,
                        'nomor' => $nomor,
                        'kode_jenjang' => $kodeJenjang,
                        'tahun_pendaftaran' => $tahunPendaftaran,
                        'urutan' => $urutan,
                        'tanggal_pembayaran' => $item['tanggal_pembayaran'],
                        'tagihan_id' => $item['tagihan']->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    // Insert in batches of 100 to avoid memory issues
                    if (count($batchData) >= 100) {
                        try {
                            NomorPendaftaran::insert($batchData);
                            $results['success'] += count($batchData);
                            $batchData = [];
                        } catch (\Exception $e) {
                            $results['failed'] += count($batchData);
                            $results['errors'][] = "Batch insert failed: " . $e->getMessage();
                            $batchData = [];
                        }
                    }
                }
            }

            // Insert remaining data
            if (!empty($batchData)) {
                try {
                    NomorPendaftaran::insert($batchData);
                    $results['success'] += count($batchData);
                } catch (\Exception $e) {
                    $results['failed'] += count($batchData);
                    $results['errors'][] = "Final batch insert failed: " . $e->getMessage();
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            $results['errors'][] = "Transaction failed: " . $e->getMessage();
            Log::error('Regenerate nomor pendaftaran failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }

        return $results;
    }
}
