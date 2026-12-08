<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pemesanan;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class PemesananController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => [
                'nullable',
                
                Rule::in([
                    'menunggu',
                    'disetujui',
                    'ditolak',
                    'berlangsung',
                    'menunggu_pengembalian',
                    'menunggu_pemeriksaan',
                    'selesai',
                    'dibatalkan',
                ]),
            ],
        ]);

        $query = Pemesanan::with([
            'user',
            'detailPemesanans.barang',
            'pembayaran',
        ])->latest();

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $pemesanans = $query->paginate(10)->withQueryString();

        return view('admin.pemesananMasuk', compact('pemesanans'));
    }

    /**
     * Menyetujui pemesanan dan membuat tagihan.
     */
    public function setujui(Pemesanan $pemesanan)
    {
        DB::transaction(function () use ($pemesanan) {
            $pemesanan = Pemesanan::whereKey($pemesanan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pemesanan->status !== 'menunggu') {
                abort(403, 'Pemesanan ini tidak dapat disetujui.');
            }

            $pemesanan->update([
                'status' => 'disetujui',
                'alasan_penolakan' => null,
            ]);

            Pembayaran::firstOrCreate(
                ['pemesanan_id' => $pemesanan->id],
                [
                    'jumlah_transfer' => $pemesanan->total_harga,
                    'status' => 'belum_dibayar',
                ]
            );
        });

        return back()->with(
            'success',
            'Pemesanan berhasil disetujui. Tagihan pembayaran telah dibuat.'
        );
    }

    /**
     * Menolak pemesanan.
     */
    public function tolak(Request $request, Pemesanan $pemesanan)
    {
        $validated = $request->validate([
            'alasan_penolakan' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        if ($pemesanan->status !== 'menunggu') {
            return back()->with(
                'error',
                'Pemesanan ini tidak dapat ditolak.'
            );
        }

        $pemesanan->update([
            'status' => 'ditolak',
            'alasan_penolakan' => $validated['alasan_penolakan'],
        ]);

        return back()->with(
            'success',
            'Pemesanan berhasil ditolak.'
        );
    }

    
    public function verifikasiPembayaran(Pembayaran $pembayaran)
    {
        DB::transaction(function () use ($pembayaran) {
            $pembayaran = Pembayaran::whereKey($pembayaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pembayaran->status !== 'menunggu_verifikasi') {
                abort(403, 'Pembayaran ini tidak dapat diverifikasi.');
            }

            $pemesanan = Pemesanan::whereKey($pembayaran->pemesanan_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Verifikasi pembayaran
            $pembayaran->update([
                'status' => 'terverifikasi',
                'diverifikasi_oleh' => Auth::id(),
                'catatan_admin' => null,
            ]);

            // Perbarui status pemesanan berdasarkan tanggal
            if ($pemesanan->status === 'disetujui') {
                $hariIni = today();

                if ($pemesanan->tanggal_selesai->lt($hariIni)) {
                    $pemesanan->update([
                        'status' => 'menunggu_pengembalian',
                    ]);
                
                } elseif ($pemesanan->tanggal_mulai->lte($hariIni)) {
                    $pemesanan->update([
                        'status' => 'berlangsung',
                    ]);
                }
            }
        });

        return back()->with(
            'success',
            'Pembayaran berhasil diverifikasi.'
        );
    }


    /**
     * Menolak pembayaran pelanggan.
     */
    public function tolakPembayaran(Request $request, Pembayaran $pembayaran)
    {
        $validated = $request->validate([
            'catatan_admin' => ['required', 'string', 'max:1000'],
        ]);

        if ($pembayaran->status !== 'menunggu_verifikasi') {
            return back()->with(
                'error',
                'Pembayaran ini tidak dapat ditolak.'
            );
        }

        $pembayaran->update([
            'status' => 'ditolak',
            'diverifikasi_oleh' => Auth::id(),
            'catatan_admin' => $validated['catatan_admin'],
        ]);

        return back()->with(
            'success',
            'Pembayaran berhasil ditolak.'
        );
    }

    
    public function konfirmasiPengembalian(Pemesanan $pemesanan)
    {
        if ($pemesanan->status !== 'menunggu_pemeriksaan') {
            return back()->with(
                'error',
                'Pemesanan ini belum dapat dikonfirmasi pengembaliannya.'
            );
        }

        $adaLaporanBelumSelesai = $pemesanan->detailPemesanans()
            ->whereHas('kerusakans', function ($query) {
                $query->where('status', '!=', 'diselesaikan');
            })
            ->exists();

        if ($adaLaporanBelumSelesai) {
            return back()->with(
                
                'error',
                'Selesaikan seluruh laporan kerusakan sebelum menyelesaikan pemesanan.'
            );
        }

        $pemesanan->update([
            'status' => 'selesai',
        ]);

        return back()->with(
            'success',
            'Pengembalian barang berhasil dikonfirmasi. Pemesanan telah selesai.'
        );
    }

}