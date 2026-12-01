@extends('layouts.app')

@section('title', 'Riwayat & Status Pemesanan - EventRent')

@section('content')
    <section class="py-10 lg:py-14 bg-slate-50 flex-grow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            {{-- Header Halaman --}}
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h1 class="text-3xl sm:text-4xl font-black text-[#1E3A8A] tracking-tight">
                        Riwayat Pemesanan
                    </h1>
                    <p class="text-sm text-slate-600 mt-1.5">
                        Pantau status persetujuan Admin, jadwal penyewaan aktif, serta daftar antrean barang Anda.
                    </p>
                </div>
                <a href="{{ route('catalog.index') }}"
                    class="inline-flex items-center justify-center px-5 py-2.5 text-sm font-bold text-white bg-[#1E3A8A] hover:bg-blue-900 rounded-xl shadow-sm transition">
                    + Buat Pesanan Baru
                </a>
            </div>

            {{-- Flash Message --}}
            @if (session('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-5 py-3.5 rounded-2xl text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="bg-rose-50 border border-rose-200 text-rose-800 px-5 py-3.5 rounded-2xl text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif

            @php
                $badgeMap = [
                    'menunggu'    => ['label' => 'Menunggu Konfirmasi', 'class' => 'bg-amber-100 text-amber-800'],
                    'disetujui'   => ['label' => 'Disetujui', 'class' => 'bg-emerald-100 text-emerald-800'],
                    'ditolak'     => ['label' => 'Ditolak', 'class' => 'bg-rose-100 text-rose-800'],
                    'berlangsung' => ['label' => 'Sedang Berlangsung', 'class' => 'bg-blue-100 text-blue-800'],
                    'selesai'     => ['label' => 'Selesai', 'class' => 'bg-slate-200 text-slate-800'],
                    'dibatalkan'  => ['label' => 'Dibatalkan', 'class' => 'bg-rose-100 text-rose-800'],
                ];
            @endphp

            {{-- DAFTAR RIWAYAT PEMESANAN (UC-09) --}}
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                @if ($bookings->isEmpty())
                    <div class="p-14 text-center">
                        <p class="text-base font-bold text-slate-800 mb-2">Belum ada riwayat pemesanan.</p>
                        <p class="text-xs text-slate-500 mb-5">Mulai pilih perlengkapan acara Anda dari katalog kami.</p>
                        <a href="{{ route('catalog.index') }}"
                            class="inline-block px-6 py-2.5 text-sm font-bold text-white bg-[#1E3A8A] hover:bg-blue-900 rounded-xl transition">
                            Lihat Katalog
                        </a>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-white text-sm font-bold text-slate-900 border-b border-slate-200">
                                    <th class="px-6 py-4 font-bold">Kode Booking</th>
                                    <th class="px-6 py-4 font-bold">Barang</th>
                                    <th class="px-6 py-4 font-bold">Tanggal Sewa</th>
                                    <th class="px-6 py-4 font-bold">Total</th>
                                    <th class="px-6 py-4 font-bold">Status</th>
                                    <th class="px-6 py-4 font-bold text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                @foreach ($bookings as $booking)
                                    @php
                                        $badge = $badgeMap[$booking->status] ?? ['label' => ucfirst($booking->status), 'class' => 'bg-slate-100 text-slate-700'];
                                    @endphp
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="px-6 py-5 font-bold text-slate-900 align-top">
                                            {{ $booking->kode_pemesanan }}
                                        </td>
                                        <td class="px-6 py-5 align-top text-slate-600">
                                            <div class="space-y-1">
                                                @foreach ($booking->detailPemesanans as $detail)
                                                    <div>
                                                        {{ $detail->barang->nama ?? 'Barang' }} ({{ $detail->jumlah }} unit)
                                                    </div>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-6 py-5 text-slate-600 align-top whitespace-nowrap">
                                            {{ $booking->tanggal_mulai->format('Y-m-d') }} s/d {{ $booking->tanggal_selesai->format('Y-m-d') }}
                                        </td>
                                        <td class="px-6 py-5 font-bold text-slate-900 align-top whitespace-nowrap">
                                            Rp {{ number_format($booking->total_harga, 0, ',', '.') }}
                                        </td>
                                        <td class="px-6 py-5 align-top">
                                            <span class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold {{ $badge['class'] }}">
                                                {{ $badge['label'] }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-5 align-top text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-4">
                                                @if ($booking->status === 'ditolak')
                                                    <button type="button" onclick="document.getElementById('modal-tolak-{{ $booking->id }}').showModal()" class="text-sm font-bold text-rose-600 hover:text-rose-800 hover:underline transition">
                                                        Lihat Alasan
                                                    </button>
                                                @endif
                                                <a href="{{ route('pesanan.show', $booking->id) }}" class="text-sm font-bold text-blue-800 hover:text-blue-900 hover:underline">
                                                    Detail
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- MODAL ALASAN DITOLAK --}}
            @foreach ($bookings as $booking)
                @if ($booking->status === 'ditolak')
                    <dialog id="modal-tolak-{{ $booking->id }}" class="p-0 rounded-2xl shadow-2xl backdrop:bg-slate-900/40 max-w-md w-full bg-transparent">
                        <div class="bg-white border-[3px] border-red-800 rounded-2xl p-6 sm:p-8">
                            <h3 class="text-lg font-bold text-slate-900 mb-3">
                                Alasan Ditolak ({{ $booking->kode_pemesanan }})
                            </h3>
                            <p class="text-sm text-slate-600 leading-relaxed mb-6">
                                {{ $booking->alasan_penolakan ?: 'Stok tidak tersedia pada jadwal yang dipilih.' }}
                            </p>
                            <div class="flex items-center gap-4">
                                <form action="{{ route('bookings.resubmit', $booking->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-6 py-2.5 text-sm font-bold text-slate-900 bg-[#F59E0B] hover:bg-amber-400 rounded-xl shadow-sm transition">
                                        Ajukan Ulang
                                    </button>
                                </form>
                                <button type="button" onclick="document.getElementById('modal-tolak-{{ $booking->id }}').close()" class="text-sm font-bold text-slate-500 hover:text-slate-800 transition">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </dialog>
                @endif
            @endforeach

            {{-- DAFTAR ANTREAN PEMESANAN PELANGGAN (UC-11) --}}
            @if ($queues->isNotEmpty())
                <div class="bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-7 shadow-sm space-y-4">
                    <div>
                        <h2 class="text-lg font-black text-[#1E3A8A]">Daftar Antrean Stok Anda</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Anda akan dipromosikan secara otomatis dan menerima notifikasi jika stok barang kembali tersedia.
                        </p>
                    </div>

                    <div class="divide-y divide-slate-100 text-sm">
                        @foreach ($queues as $queue)
                            <div class="py-3.5 flex flex-wrap items-center justify-between gap-4">
                                <div class="space-y-0.5">
                                    <p class="font-bold text-slate-900">
                                        {{ $queue->barang->nama ?? 'Barang' }} ({{ $queue->jumlah }} unit)
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        Jadwal: {{ $queue->tanggal_mulai->format('d M Y') }} &ndash; {{ $queue->tanggal_selesai->format('d M Y') }}
                                    </p>
                                </div>

                                <div class="flex items-center space-x-3">
                                    @if ($queue->status === 'menunggu')
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                            Menunggu Giliran
                                        </span>
                                        <form action="{{ route('queue.cancel', $queue->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="text-xs font-bold text-rose-600 hover:underline">
                                                Batalkan
                                            </button>
                                        </form>
                                    @elseif ($queue->status === 'dipromosikan')
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                            Dipromosikan
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">
                                            Dibatalkan
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </section>
@endsection