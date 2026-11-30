<?php

namespace App\Services;

use App\Models\AntreanPemesanan as BookingQueue;
use App\Models\User;
use RuntimeException;

class QueueService
{
    /**
     * Mendaftarkan pelanggan ke dalam antrean barang (UC-11).
     */
    public function enqueue(User $customer, int $itemId, string $startDate, string $endDate, int $quantity): BookingQueue
    {
        if ($customer->status_verifikasi !== 'terverifikasi') {
            throw new RuntimeException('Verifikasi KTP diperlukan sebelum masuk ke antrean.');
        }

        return BookingQueue::create([
            'user_id'         => $customer->id,
            'barang_id'       => $itemId,
            'tanggal_mulai'   => $startDate,
            'tanggal_selesai' => $endDate,
            'jumlah'          => max(1, $quantity),
            'status'          => 'menunggu',
        ]);
    }
}