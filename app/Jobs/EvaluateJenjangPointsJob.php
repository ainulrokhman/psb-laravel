<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\SeleksiPointService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EvaluateJenjangPointsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 600; // 10 menit — cukup untuk ratusan siswa

    /**
     * @param int      $jenjangId
     * @param int|null $studentId  Jika diisi, hanya evaluasi 1 siswa.
     *                             Jika null, evaluasi semua siswa di jenjang.
     */
    public function __construct(
        public readonly int $jenjangId,
        public readonly ?int $studentId = null,
    ) {}

    public function handle(SeleksiPointService $service): void
    {
        if ($this->studentId !== null) {
            // Evaluasi 1 siswa saja (dipicu saat biodata disimpan)
            $student = User::find($this->studentId);
            if (!$student) {
                Log::warning("EvaluateJenjangPointsJob: student {$this->studentId} tidak ditemukan.");
                return;
            }
            $service->evaluateAutoPointsForStudent($student, $this->jenjangId);
        } else {
            // Evaluasi semua siswa di jenjang (dipicu saat admin ubah rules / kategori)
            Log::info("EvaluateJenjangPointsJob: bulk evaluasi jenjang_id={$this->jenjangId}");
            $service->evaluateAutoPointsForJenjang($this->jenjangId);
        }
    }
}
