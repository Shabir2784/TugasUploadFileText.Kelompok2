<?php

namespace App\Services;

use App\Models\Pemesanan as Booking;
use App\Models\DetailPemesanan as BookingDetail;
use App\Models\Barang as Item;
use App\Models\Notifikasi as Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookingService
{
    public function __construct(
        protected AvailabilityService $availabilityService
    ) {}

    /**
     * Mengonversi keranjang sesi menjadi transaksi Booking (UC-08).
     *
     * @param array<int, int> $cartItemsMap [item_id => quantity]
     */
    public function createFromCart(User $customer, array $cartItemsMap, string $startDate, string $endDate): Booking
    {
        if ($customer->status_verifikasi !== 'terverifikasi') {
            throw new RuntimeException('Akun Anda belum terverifikasi KTP oleh Admin.');
        }

        if (empty($cartItemsMap)) {
            throw new RuntimeException('Keranjang pesanan masih kosong.');
        }

        return DB::transaction(function () use ($customer, $cartItemsMap, $startDate, $endDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->startOfDay();
            $totalDays = max(1, (int) $start->diffInDays($end) + 1);

            // Kunci baris barang selama transaksi berlangsung untuk mencegah double booking
            $items = Item::whereIn('id', array_keys($cartItemsMap))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalPrice = 0;
            $preparedDetails = [];

            foreach ($cartItemsMap as $itemId => $qty) {
                $item = $items->get($itemId);
                if (!$item) {
                    throw new RuntimeException('Salah satu barang tidak ditemukan di inventaris.');
                }

                $qty = max(1, (int) $qty);
                $check = $this->availabilityService->checkAvailability($item, $startDate, $endDate, $qty);

                if ($check['available_stock'] < $qty) {
                    throw new RuntimeException('Stok ' . $item->nama . ' tidak mencukupi pada tanggal yang dipilih.');
                }

                // Hitung ulang harga & subtotal di server (Bab V SDD)
                $priceSnapshot = (float) $item->harga_per_hari;
                $subtotal = $priceSnapshot * $qty * $totalDays;
                $totalPrice += $subtotal;

                $preparedDetails[] = [
                    'barang_id'      => $item->id,
                    'jumlah'         => $qty,
                    'harga_per_hari' => $priceSnapshot,
                    'subtotal'       => $subtotal,
                ];
            }

            $booking = Booking::create([
                'kode_pemesanan'  => $this->generateBookingCode(),
                'user_id'         => $customer->id,
                'tanggal_mulai'   => $startDate,
                'tanggal_selesai' => $endDate,
                'total_hari'      => $totalDays,
                'total_harga'     => $totalPrice,
                'status'          => 'menunggu',
            ]);

            foreach ($preparedDetails as $detail) {
                $detail['pemesanan_id'] = $booking->id;
                BookingDetail::create($detail);
            }

            // Kirim notifikasi pengajuan baru ke seluruh akun Admin
            $admins = User::where('peran', 'admin')->get();
            foreach ($admins as $admin) {
                Notification::create([
                    'user_id'      => $admin->id,
                    'judul'        => 'Pengajuan Pemesanan Baru',
                    'pesan'        => 'Pesanan ' . $booking->kode_pemesanan . ' dari ' . $customer->nama . ' menunggu konfirmasi.',
                    'jenis'        => 'status_pemesanan',
                    'sudah_dibaca' => false,
                ]);
            }

            return $booking;
        });
    }

    /**
     * Menghasilkan kode booking unik berformat EVT-YYYYMM-NNN.
     */
    public function generateBookingCode(): string
    {
        $prefix = 'EVT-' . now()->format('Ym') . '-';
        $lastCode = Booking::where('kode_pemesanan', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('kode_pemesanan');

        $nextNumber = $lastCode ? ((int) substr($lastCode, -3)) + 1 : 1;

        return $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}