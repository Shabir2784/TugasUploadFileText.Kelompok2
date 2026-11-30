<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\AntreanPemesanan;
use App\Models\Pemesanan;
use App\Services\BookingService;
use App\Services\CartStorageService;
use App\Services\QueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class BookingController extends Controller
{
    public function __construct(
        protected BookingService $bookingService,
        protected QueueService $queueService,
        protected CartStorageService $cartStorage
    ) {}

    /**
     * Menampilkan daftar riwayat, status pemesanan, & antrean pelanggan (UC-09 & UC-11).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $bookings = $user->pemesanans()
            ->with('detailPemesanans.barang')
            ->latest()
            ->get();

        $queues = $user->antreanPemesanans()
            ->with('barang')
            ->latest()
            ->get();

        return view('customer.bookings.index', compact('bookings', 'queues'));
    }

    /**
     * Memproses tombol "Ajukan Pemesanan" dari halaman Keranjang (UC-08).
     */
    public function store(Request $request): RedirectResponse
    {
        $cart = $this->cartStorage->getCart();
        $period = $this->cartStorage->getPeriod();

        if (empty($cart) || empty($period['start_date']) || empty($period['end_date'])) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'Keranjang kosong atau tanggal sewa belum ditentukan.');
        }

        try {
            $booking = $this->bookingService->createFromCart(
                $request->user(),
                $cart,
                $period['start_date'],
                $period['end_date']
            );

            // Kosongkan keranjang sesi & penyimpanan persisten setelah pemesanan berhasil disimpan
            $this->cartStorage->clear();

            return redirect()
                ->route('bookings.index')
                ->with('success', "Pemesanan {$booking->kode_pemesanan} berhasil diajukan. Status: Menunggu Konfirmasi Admin.");
        } catch (RuntimeException $e) {
            return redirect()
                ->route('cart.index')
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Memuat ulang item dari pesanan yang ditolak ke keranjang untuk diajukan ulang (UC-09).
     */
    public function resubmit(Request $request, Pemesanan $booking): RedirectResponse
    {
        if ($booking->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke pemesanan ini.');
        }

        if ($booking->status !== 'ditolak') {
            return redirect()
                ->route('bookings.index')
                ->with('error', 'Hanya pemesanan berstatus ditolak yang dapat diajukan ulang.');
        }

        $booking->load('detailPemesanans');

        $cart = [];
        foreach ($booking->detailPemesanans as $detail) {
            $cart[$detail->barang_id] = $detail->jumlah;
        }

        $defaultStart = $booking->tanggal_mulai->isFuture()
            ? $booking->tanggal_mulai->toDateString()
            : now()->addDay()->toDateString();

        $defaultEnd = $booking->tanggal_selesai->gte($defaultStart)
            ? $booking->tanggal_selesai->toDateString()
            : $defaultStart;

        $this->cartStorage->save($cart, [
            'start_date' => $defaultStart,
            'end_date'   => $defaultEnd,
        ]);

        return redirect()
            ->route('cart.index')
            ->with('success', "Item dari pesanan {$booking->kode_pemesanan} dimuat ke keranjang. Silakan sesuaikan tanggal atau jumlah lalu ajukan ulang.");
    }

    /**
     * Memproses tombol "Masuk Antrean" dari Detail Produk atau Keranjang (UC-11).
     */
    public function enqueue(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_id'    => ['required', 'exists:barangs,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'quantity'   => ['required', 'integer', 'min:1'],
        ]);

        try {
            $this->queueService->enqueue(
                $request->user(),
                (int) $validated['item_id'],
                $validated['start_date'],
                $validated['end_date'],
                (int) $validated['quantity']
            );

            // Jika masuk antrean dari halaman keranjang, keluarkan item tersebut dari keranjang
            $cart = $this->cartStorage->getCart();
            if (isset($cart[$validated['item_id']])) {
                unset($cart[$validated['item_id']]);
                $this->cartStorage->save($cart);
            }

            return redirect()
                ->back()
                ->with('success', 'Anda berhasil masuk antrean. Sistem akan memberi notifikasi jika stok tersedia.');
        } catch (RuntimeException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Membatalkan antrean pemesanan milik pelanggan (UC-11).
     */
    public function cancelQueue(Request $request, AntreanPemesanan $queue): RedirectResponse
    {
        if ($queue->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke antrean ini.');
        }

        if ($queue->status === 'menunggu') {
            $queue->update(['status' => 'dibatalkan']);
        }

        return redirect()
            ->route('bookings.index')
            ->with('success', 'Antrean pemesanan berhasil dibatalkan.');
    }
}