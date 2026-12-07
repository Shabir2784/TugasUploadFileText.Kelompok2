<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Pemesanan;

class PerbaruiStatusPemesanan extends Command
{
    protected $signature = 'pemesanan:perbarui-status';

    protected $description = 'Memperbarui status pemesanan berdasarkan tanggal sewa dan verifikasi pembayaran';

    public function handle()
    {
        $hariIni = today();

        $pemesanans = Pemesanan::whereIn('status', [
            'disetujui',
            'berlangsung',
        ])
            ->whereHas('pembayaran', function ($query) {
                $query->where('status', 'terverifikasi');
            })
            ->get();

        $jumlahDiubah = 0;

        foreach ($pemesanans as $pemesanan) {
            if ($pemesanan->tanggal_selesai->lt($hariIni)) {
                $pemesanan->update([
                    'status' => 'menunggu_pengembalian',
                ]);

                $jumlahDiubah++;
            } elseif (
                $pemesanan->status === 'disetujui' &&
                $pemesanan->tanggal_mulai->lte($hariIni)
            ) {
                $pemesanan->update([
                    'status' => 'berlangsung',
                ]);

                $jumlahDiubah++;
            }
        }

        $this->info("Pembaruan selesai. {$jumlahDiubah} pemesanan diperbarui.");

        return self::SUCCESS;
    }
}