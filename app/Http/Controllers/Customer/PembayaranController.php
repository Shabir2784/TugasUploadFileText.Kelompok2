<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\Pemesanan;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PembayaranController extends Controller
{
    /**
     * Menampilkan halaman pembayaran.
     */
    public function show(Pemesanan $pemesanan)
    {
        // Pastikan pemesanan milik pelanggan yang sedang login.
        abort_unless(
            (int) $pemesanan->user_id === (int) Auth::id(),
            403
        );

        $pemesanan->load('detailPemesanans.barang', 'pembayaran');

        return view('customer.pembayaran', compact('pemesanan'));
    }

    /**
     * Menyimpan bukti transfer pelanggan.
     */
    public function store(Request $request, Pemesanan $pemesanan)
    {
        // Pastikan pemesanan milik pelanggan yang sedang login.
        abort_unless(
            (int) $pemesanan->user_id === (int) Auth::id(),
            403
        );

        // Pembayaran hanya dapat dilakukan setelah pemesanan disetujui.
        if ($pemesanan->status !== 'disetujui') {
            return back()->with(
                'error',
                'Pemesanan belum disetujui atau tidak dapat dibayar.'
            );
        }

        $pembayaran = $pemesanan->pembayaran;

        // Tidak menerima upload ulang jika sudah diverifikasi.
        if ($pembayaran && $pembayaran->status === 'terverifikasi') {
            return back()->with(
                'error',
                'Pembayaran ini sudah diverifikasi.'
            );
        }

        $validated = $request->validate([
            'bank_pengirim' => ['required', 'string', 'max:100'],
            'nama_pengirim' => ['required', 'string', 'max:150'],
            'jumlah_transfer' => [
                'required',
                'numeric',
                'min:1',
                'in:' . $pemesanan->total_harga,
            ],
            'tanggal_transfer' => ['required', 'date'],
            'bukti_transfer' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
            ],
        ], [
            'bank_pengirim.required' => 'Bank pengirim wajib diisi.',
            'nama_pengirim.required' => 'Nama pengirim wajib diisi.',
            'jumlah_transfer.in' => 'Jumlah transfer harus sesuai total tagihan.',
            'tanggal_transfer.required' => 'Tanggal transfer wajib diisi.',
            'bukti_transfer.required' => 'Bukti transfer wajib diunggah.',
            'bukti_transfer.image' => 'Bukti harus berupa gambar.',
            'bukti_transfer.mimes' => 'Format bukti harus JPG, JPEG, atau PNG.',
            'bukti_transfer.max' => 'Ukuran bukti maksimal 2 MB.',
        ]);

        $path = $request->file('bukti_transfer')
            ->store('bukti-pembayaran', 'public');

        // Hapus bukti lama jika pelanggan mengunggah ulang.
        if ($pembayaran && $pembayaran->bukti_transfer) {
            Storage::disk('public')->delete(
                $pembayaran->bukti_transfer
            );
        }

        $pemesanan->pembayaran()->updateOrCreate(
            ['pemesanan_id' => $pemesanan->id],
            [
                'bank_pengirim' => $validated['bank_pengirim'],
                'nama_pengirim' => $validated['nama_pengirim'],
                'jumlah_transfer' => $validated['jumlah_transfer'],
                'bukti_transfer' => $path,
                'status' => 'menunggu_verifikasi',
                'catatan_admin' => null,
                'diverifikasi_oleh' => null,
                'tanggal_transfer' => $validated['tanggal_transfer'],
            ]
        );

        return redirect()
            ->route('pesanan.show', $pemesanan->id)
            ->with(
                'success',
                'Bukti pembayaran berhasil dikirim. Menunggu verifikasi admin.'
            );
    }
}