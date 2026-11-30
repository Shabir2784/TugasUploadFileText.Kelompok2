@extends('layouts.app')

@section('title', 'Keranjang Pesanan - EventRent')

@section('content')
    <section class="py-10 lg:py-14 bg-slate-50 flex-grow">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Header Judul Sesuai Mockup --}}
            <div>
                <h1 class="text-3xl sm:text-4xl font-black text-[#1E3A8A] tracking-tight">
                    Keranjang Pesanan
                </h1>
                <p class="text-sm text-slate-600 mt-1.5">
                    Satu pesanan dapat berisi beberapa barang dengan tanggal sewa yang sama.
                </p>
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

            @if (count($cartItems) === 0)
                {{-- VARIASI 1: KERANJANG KOSONG SESUAI MOCKUP --}}
                <div class="bg-white rounded-3xl border border-slate-200/90 p-14 text-center flex flex-col items-center justify-center shadow-sm max-w-2xl mx-auto my-8">
                    <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-4">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </div>
                    <p class="text-base font-bold text-slate-800 mb-5">
                        Belum ada barang di keranjang.
                    </p>
                    <a href="{{ route('catalog.index') }}"
                        class="px-7 py-3 text-sm font-bold text-white bg-[#1E3A8A] hover:bg-blue-900 rounded-xl shadow-sm transition">
                        Lihat Katalog
                    </a>
                </div>
            @else
                {{-- Peringatan Variasi 2: Stok Barang Tidak Mencukupi --}}
                @if (count($insufficientItems) > 0)
                    <div class="bg-white border border-rose-200 border-t-4 border-t-rose-600 rounded-2xl p-5 shadow-sm space-y-3">
                        <div class="flex items-center space-x-2">
                            <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                                Stok tidak cukup
                            </span>
                            <span class="text-xs font-semibold text-slate-500">
                                Sesuaikan jumlah unit, keluarkan item, atau masuk antrean sebelum mengajukan pesanan.
                            </span>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @foreach ($insufficientItems as $ins)
                                <div class="py-2.5 flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-sm text-slate-700">
                                        <strong class="text-slate-900">{{ $ins['item']->nama }}</strong> melebihi stok pada tanggal ini
                                        (tersedia: <strong>{{ $ins['available_stock'] }}</strong> unit).
                                    </p>
                                    <div class="flex items-center space-x-2.5">
                                        <form action="{{ route('cart.remove', $ins['item']->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="px-4 py-1.5 text-xs font-bold text-white bg-[#1E3A8A] hover:bg-blue-900 rounded-xl transition">
                                                Keluarkan Item
                                            </button>
                                        </form>

                                        @auth
                                            <form action="{{ route('queue.store') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="item_id" value="{{ $ins['item']->id }}">
                                                <input type="hidden" name="start_date" value="{{ $startDate }}">
                                                <input type="hidden" name="end_date" value="{{ $endDate }}">
                                                <input type="hidden" name="quantity" value="{{ $ins['requested_qty'] }}">
                                                <button type="submit"
                                                    class="px-4 py-1.5 text-xs font-bold text-[#1E3A8A] bg-white border border-[#1E3A8A] hover:bg-blue-50 rounded-xl transition">
                                                    Masuk Antrean
                                                </button>
                                            </form>
                                        @endauth
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Peringatan Variasi 3: Belum Login atau Akun Belum Terverifikasi KTP --}}
                @guest
                    <div class="bg-white border border-amber-200 border-t-4 border-t-[#F59E0B] rounded-2xl p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
                        <div class="space-y-1">
                            <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                Login diperlukan
                            </span>
                            <p class="text-sm text-slate-700">
                                Silakan login dengan akun pelanggan terverifikasi KTP untuk mengajukan pemesanan.
                            </p>
                        </div>
                        <a href="{{ route('login') }}"
                            class="px-5 py-2.5 text-xs font-bold text-[#1E3A8A] bg-white border border-[#1E3A8A] hover:bg-blue-50 rounded-xl transition">
                            Login / Daftar
                        </a>
                    </div>
                @else
                    @if (auth()->user()->peran === 'pelanggan' && auth()->user()->status_verifikasi !== 'terverifikasi')
                        <div class="bg-white border border-amber-200 border-t-4 border-t-[#F59E0B] rounded-2xl p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
                            <div class="space-y-1">
                                <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                                    Belum verifikasi KTP
                                </span>
                                <p class="text-sm text-slate-700">
                                    Tombol Ajukan Pemesanan dinonaktifkan sampai KTP diverifikasi Admin.
                                </p>
                            </div>
                            <a href="{{ url('/status-verifikasi') }}"
                                class="px-5 py-2.5 text-xs font-bold text-[#1E3A8A] bg-white border border-[#1E3A8A] hover:bg-blue-50 rounded-xl transition">
                                Lihat Status Verifikasi
                            </a>
                        </div>
                    @endif
                @endguest

                {{-- GRID UTAMA 2 KOLOM SESUAI MOCKUP --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                    {{-- KOLOM KIRI: Tanggal Sewa & Tabel Daftar Barang (8 Kolom) --}}
                    <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-sm space-y-6">
                        {{-- Form Rentang Tanggal Sewa --}}
                        <form id="period-form" action="{{ route('cart.period') }}" method="POST"
                            class="flex flex-wrap items-end gap-4 pb-6 border-b border-slate-200">
                            @csrf
                            <div>
                                <label for="cart_start_date" class="block text-xs font-extrabold text-slate-800 mb-1.5">
                                    Tanggal mulai
                                </label>
                                <input type="date" id="cart_start_date" name="start_date"
                                    value="{{ $startDate }}"
                                    min="{{ now()->toDateString() }}"
                                    onchange="document.getElementById('period-form').submit()"
                                    class="border border-slate-300 rounded-xl px-3.5 py-2 text-sm text-slate-800 focus:outline-none focus:border-[#1E3A8A]">
                            </div>

                            <div>
                                <label for="cart_end_date" class="block text-xs font-extrabold text-slate-800 mb-1.5">
                                    Tanggal selesai
                                </label>
                                <input type="date" id="cart_end_date" name="end_date"
                                    value="{{ $endDate }}"
                                    min="{{ $startDate }}"
                                    onchange="document.getElementById('period-form').submit()"
                                    class="border border-slate-300 rounded-xl px-3.5 py-2 text-sm text-slate-800 focus:outline-none focus:border-[#1E3A8A]">
                            </div>

                            <p class="text-sm text-slate-700 pb-2">
                                Durasi: <strong>{{ $totalDays }}</strong> hari
                            </p>
                        </form>

                        {{-- Tabel Barang di Keranjang --}}
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-200 text-xs font-extrabold text-slate-800">
                                        <th class="pb-3 pr-4">Barang</th>
                                        <th class="pb-3 px-3">Jumlah</th>
                                        <th class="pb-3 px-3">Stok</th>
                                        <th class="pb-3 px-3">Subtotal</th>
                                        <th class="pb-3 pl-3 text-right"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-sm">
                                    @foreach ($cartItems as $row)
                                        @php
                                            $item = $row['item'];
                                        @endphp
                                        <tr>
                                            {{-- Foto & Nama Barang --}}
                                            <td class="py-4 pr-4">
                                                <div class="flex items-center space-x-3.5">
                                                    <div class="w-14 h-12 rounded-xl bg-slate-100 border border-slate-200/70 overflow-hidden flex items-center justify-center shrink-0">
                                                        @if ($item->gambar)
                                                            <img src="{{ asset('storage/' . $item->gambar) }}"
                                                                alt="{{ $item->nama }}"
                                                                class="w-full h-full object-cover">
                                                        @else
                                                            <span class="text-[11px] font-medium text-slate-400">Foto</span>
                                                        @endif
                                                    </div>
                                                    <div>
                                                        <a href="{{ route('catalog.show', $item->id) }}"
                                                            class="font-bold text-slate-900 hover:text-[#1E3A8A] transition">
                                                            {{ $item->nama }}
                                                        </a>
                                                        <p class="text-xs text-slate-500 mt-0.5">
                                                            Rp {{ number_format($item->harga_per_hari, 0, ',', '.') }}/hari
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>

                                            {{-- Stepper Jumlah (- 1 +) --}}
                                            <td class="py-4 px-3">
                                                <div class="inline-flex items-center space-x-2">
                                                    <form action="{{ route('cart.update', $item->id) }}" method="POST">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="quantity" value="{{ max(1, $row['quantity'] - 1) }}">
                                                        <button type="submit" {{ $row['quantity'] <= 1 ? 'disabled' : '' }}
                                                            class="w-7 h-7 rounded-lg border border-[#1E3A8A] text-[#1E3A8A] font-bold text-xs flex items-center justify-center hover:bg-blue-50 disabled:opacity-40 disabled:cursor-not-allowed transition">
                                                            -
                                                        </button>
                                                    </form>

                                                    <span class="w-6 text-center text-sm font-bold text-slate-800">
                                                        {{ $row['quantity'] }}
                                                    </span>

                                                    <form action="{{ route('cart.update', $item->id) }}" method="POST">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="quantity" value="{{ $row['quantity'] + 1 }}">
                                                        <button type="submit"
                                                            class="w-7 h-7 rounded-lg border border-[#1E3A8A] text-[#1E3A8A] font-bold text-xs flex items-center justify-center hover:bg-blue-50 transition">
                                                            +
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>

                                            {{-- Pill Status Stok --}}
                                            <td class="py-4 px-3">
                                                @if ($row['is_enough'])
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 whitespace-nowrap">
                                                        Tersedia: {{ $row['available_stock'] }}
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 whitespace-nowrap">
                                                        Stok tidak cukup
                                                    </span>
                                                @endif
                                            </td>

                                            {{-- Subtotal --}}
                                            <td class="py-4 px-3 font-bold text-slate-900 whitespace-nowrap">
                                                Rp {{ number_format($row['subtotal'], 0, ',', '.') }}
                                            </td>

                                            {{-- Hapus --}}
                                            <td class="py-4 pl-3 text-right">
                                                <form action="{{ route('cart.remove', $item->id) }}" method="POST">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="text-xs font-bold text-[#1E3A8A] hover:text-rose-600 transition">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Tombol + Tambah Barang Lain --}}
                        <div class="pt-2">
                            <a href="{{ route('catalog.index') }}"
                                class="inline-flex items-center px-5 py-2.5 text-xs font-bold text-[#1E3A8A] bg-white border border-[#1E3A8A] rounded-xl hover:bg-blue-50 transition">
                                + Tambah Barang Lain
                            </a>
                        </div>
                    </div>

                    {{-- KOLOM KANAN: Ringkasan Pesanan (4 Kolom) --}}
                    <div class="lg:col-span-4 bg-white rounded-3xl border border-slate-200/90 p-6 sm:p-8 shadow-sm space-y-5 sticky top-24">
                        <h2 class="text-base font-extrabold text-slate-900">
                            Ringkasan Pesanan
                        </h2>

                        <div class="space-y-2.5 text-sm text-slate-700">
                            <p>
                                Jumlah barang: <strong>{{ count($cartItems) }}</strong> jenis ({{ $totalUnit }} unit)
                            </p>
                            <p>
                                Durasi sewa: <strong>{{ $totalDays }}</strong> hari
                            </p>
                            <p class="text-base pt-1">
                                Total biaya: <strong class="text-lg font-black text-slate-900">Rp {{ number_format($totalPrice, 0, ',', '.') }}</strong>
                            </p>
                        </div>

                        <p class="text-xs text-slate-500 leading-relaxed">
                            Pembayaran dilakukan manual di luar sistem. Pesanan menunggu konfirmasi Admin.
                        </p>

                        @php
                            $canSubmit = auth()->check()
                                && auth()->user()->peran === 'pelanggan'
                                && auth()->user()->status_verifikasi === 'terverifikasi'
                                && count($insufficientItems) === 0;
                        @endphp

                        <div class="space-y-3 pt-1">
                            <form action="{{ route('bookings.store') }}" method="POST">
                                @csrf
                                <button type="submit" {{ !$canSubmit ? 'disabled' : '' }}
                                    class="w-full py-3 px-4 rounded-xl text-sm font-extrabold transition
                                    {{ $canSubmit
                                        ? 'bg-[#F59E0B] hover:bg-amber-400 text-slate-900 shadow-sm'
                                        : 'bg-slate-200 text-slate-400 cursor-not-allowed' }}">
                                    Ajukan Pemesanan
                                </button>
                            </form>

                            <a href="{{ route('catalog.index') }}"
                                class="block w-full text-center py-2.5 px-4 rounded-xl text-sm font-bold text-[#1E3A8A] bg-white border border-[#1E3A8A] hover:bg-blue-50 transition">
                                Lanjut Pilih Barang
                            </a>
                        </div>
                    </div>

                </div>
            @endif

        </div>
    </section>
@endsection