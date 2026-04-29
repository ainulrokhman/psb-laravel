<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NomorPendaftaran extends Model
{
    use HasFactory;

    protected $table = 'nomor_pendaftaran';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'tanggal_pembayaran' => 'datetime',
        'tahun_pendaftaran' => 'integer',
        'urutan' => 'integer',
    ];

    /**
     * Get the user that owns the nomor pendaftaran.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the tagihan associated with the nomor pendaftaran.
     */
    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }
}
