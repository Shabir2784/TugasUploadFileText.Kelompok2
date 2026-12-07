<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayarans';

    protected $fillable = [
        'pemesanan_id',
        'bank_pengirim',
        'nama_pengirim',
        'jumlah_transfer',
        'bukti_transfer',
        'status',
        'catatan_admin',
        'diverifikasi_oleh',
        'tanggal_transfer',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_transfer' => 'decimal:2',
            'tanggal_transfer' => 'datetime',
        ];
    }

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'diverifikasi_oleh'
        );
    }

}