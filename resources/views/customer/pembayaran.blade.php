
@extends('layouts.app')

@section('title', 'Pembayaran - EventRent')

@section('content')
<div class="min-h-screen bg-gray-50 py-8 sm:py-12">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Header --}}
        <div class="mb-8">
            <a href="{{ route('pesanan.show', $pemesanan->id) }}"
               class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-blue-600 mb-5">
                <span>&larr;</span> Kembali ke Detail Pemesanan
            </a>

            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">
                Pembayaran Pemesanan
            </h1>
            <p class="mt-2 text-sm text-gray-500">
                Selesaikan pembayaran dan unggah bukti transfer untuk diverifikasi admin.
            </p>
        </div>

        {{-- Notifikasi --}}
        @if(session('success'))
            <div class="mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4">
                <p class="font-semibold text-red-700 mb-2">
                    Periksa kembali data pembayaran:
                </p>
                <ul class="list-disc pl-5 text-sm text-red-600 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $pembayaran = $pemesanan->pembayaran;
            $sudahDiverifikasi = $pembayaran
                && $pembayaran->status === 'terverifikasi';

            $menungguVerifikasi = $pembayaran
                && $pembayaran->status === 'menunggu_verifikasi';

            $bisaBayar = $pemesanan->status === 'disetujui'
                && !$sudahDiverifikasi
                && !$menungguVerifikasi;
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Kolom Utama --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- Informasi Pemesanan --}}
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sm:p-6">
                    <div class="flex items-center justify-between gap-3 mb-5">
                        <h2 class="font-bold text-gray-900 text-lg">
                            Informasi Pemesanan
                        </h2>

                        <span class="text-xs font-semibold px-3 py-1.5 rounded-full
                            {{ $pemesanan->status === 'disetujui'
                                ? 'bg-green-100 text-green-700'
                                : 'bg-yellow-100 text-yellow-700' }}">
                            {{ ucfirst($pemesanan->status) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 text-sm">
                        <div>
                            <p class="text-gray-500 mb-1">Kode Pemesanan</p>
                            <p class="font-bold text-gray-900">
                                {{ $pemesanan->kode_pemesanan }}
                            </p>
                        </div>

                        <div>
                            <p class="text-gray-500 mb-1">Tanggal Pemesanan</p>
                            <p class="font-medium text-gray-900">
                                {{ $pemesanan->created_at->format('d M Y') }}
                            </p>
                        </div>

                        <div>
                            <p class="text-gray-500 mb-1">Tanggal Mulai Sewa</p>
                            <p class="font-medium text-gray-900">
                                {{ $pemesanan->tanggal_mulai->format('d M Y') }}
                            </p>
                        </div>

                        <div>
                            <p class="text-gray-500 mb-1">Tanggal Selesai Sewa</p>
                            <p class="font-medium text-gray-900">
                                {{ $pemesanan->tanggal_selesai->format('d M Y') }}
                            </p>
                        </div>

                        <div>
                            <p class="text-gray-500 mb-1">Durasi Penyewaan</p>
                            <p class="font-medium text-gray-900">
                                {{ $pemesanan->total_hari }} Hari
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Rincian Barang --}}
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sm:p-6">
                    <h2 class="font-bold text-gray-900 text-lg mb-5">
                        Rincian Barang Disewa
                    </h2>

                    <div class="space-y-4">
                        @forelse($pemesanan->detailPemesanans as $detail)
                            <div class="flex justify-between items-start gap-4 border-b border-gray-100 pb-4 last:border-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="font-semibold text-gray-900">
                                        {{ $detail->barang->nama_barang
                                            ?? $detail->barang->nama
                                            ?? 'Barang' }}
                                    </p>

                                    <p class="text-sm text-gray-500 mt-1">
                                        {{ $detail->jumlah }} unit
                                        × Rp{{ number_format((float) $detail->harga_per_hari, 0, ',', '.') }}
                                        / hari
                                    </p>
                                </div>

                                <p class="font-semibold text-gray-900 whitespace-nowrap">
                                    Rp{{ number_format((float) $detail->subtotal, 0, ',', '.') }}
                                </p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">
                                Belum ada rincian barang.
                            </p>
                        @endforelse
                    </div>

                    <div class="border-t border-gray-200 mt-5 pt-5 flex justify-between items-center">
                        <span class="font-semibold text-gray-700">
                            Total Tagihan
                        </span>
                        <span class="text-xl font-bold text-blue-700">
                            Rp{{ number_format((float) $pemesanan->total_harga, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                {{-- Informasi Rekening --}}
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sm:p-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center">
                            <span class="font-bold">Rp</span>
                        </div>

                        <div>
                            <h2 class="font-bold text-gray-900">
                                Rekening Tujuan Transfer
                            </h2>
                            <p class="text-xs text-gray-500">
                                Transfer sesuai jumlah tagihan
                            </p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-blue-100 bg-blue-50 p-4">
                        <p class="text-sm text-blue-800 font-medium">
                            Informasi rekening resmi EventRent
                        </p>
                        <p class="text-sm text-gray-600 mt-2">
                            Informasi bank, nomor rekening, dan nama pemilik rekening
                            akan ditampilkan setelah data rekening admin dikonfigurasi.
                        </p>
                    </div>
                </div>

                {{-- Status Pembayaran --}}
                @if($sudahDiverifikasi)
                    <div class="rounded-2xl border border-green-200 bg-green-50 p-5">
                        <div class="flex gap-3">
                            <div class="text-green-600 text-2xl">✓</div>
                            <div>
                                <h3 class="font-bold text-green-800">
                                    Pembayaran Terverifikasi
                                </h3>
                                <p class="text-sm text-green-700 mt-1">
                                    Pembayaran kamu sudah diperiksa dan diterima oleh admin.
                                </p>
                            </div>
                        </div>
                    </div>

                @elseif($menungguVerifikasi)
                    <div class="rounded-2xl border border-yellow-200 bg-yellow-50 p-5">
                        <div class="flex gap-3">
                            <div class="text-yellow-600 text-2xl">!</div>
                            <div>
                                <h3 class="font-bold text-yellow-800">
                                    Menunggu Verifikasi
                                </h3>
                                <p class="text-sm text-yellow-700 mt-1">
                                    Bukti transfer sudah dikirim. Silakan tunggu pemeriksaan admin.
                                </p>
                            </div>
                        </div>
                    </div>

                @elseif($pembayaran && $pembayaran->status === 'ditolak')
                    <div class="rounded-2xl border border-red-200 bg-red-50 p-5">
                        <h3 class="font-bold text-red-800">
                            Pembayaran Ditolak
                        </h3>
                        <p class="text-sm text-red-700 mt-1">
                            {{ $pembayaran->catatan_admin ?: 'Bukti pembayaran belum dapat diterima. Silakan periksa kembali.' }}
                        </p>
                    </div>
                @endif

                {{-- Form Upload --}}
                @if($bisaBayar)
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sm:p-6">
                        <h2 class="font-bold text-gray-900 text-lg mb-2">
                            Upload Bukti Pembayaran
                        </h2>

                        <p class="text-sm text-gray-500 mb-6">
                            Isi data transfer sesuai transaksi yang kamu lakukan.
                        </p>

                        <form action="{{ route('pembayaran.store', $pemesanan->id) }}"
                              method="POST"
                              enctype="multipart/form-data"
                              class="space-y-5">

                            @csrf

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Bank Pengirim
                                </label>
                                <input type="text"
                                       name="bank_pengirim"
                                       value="{{ old('bank_pengirim', $pembayaran->bank_pengirim ?? '') }}"
                                       placeholder="Contoh: BRI, BCA, Mandiri"
                                       required
                                       maxlength="100"
                                       class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">

                                @error('bank_pengirim')
                                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Nama Pengirim
                                </label>
                                <input type="text"
                                       name="nama_pengirim"
                                       value="{{ old('nama_pengirim', $pembayaran->nama_pengirim ?? '') }}"
                                       placeholder="Masukkan nama pemilik rekening"
                                       required
                                       maxlength="150"
                                       class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">

                                @error('nama_pengirim')
                                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Jumlah Transfer
                                </label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 text-sm">
                                        Rp
                                    </span>
                                    <input type="number"
                                           name="jumlah_transfer"
                                           value="{{ old('jumlah_transfer', $pemesanan->total_harga) }}"
                                           min="1"
                                           step="0.01"
                                           required
                                           class="w-full rounded-xl border border-gray-300 pl-12 pr-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">
                                </div>
                                <p class="text-xs text-gray-500 mt-2">
                                    Jumlah harus sesuai dengan total tagihan.
                                </p>

                                @error('jumlah_transfer')
                                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Tanggal Transfer
                                </label>
                                <input type="date"
                                       name="tanggal_transfer"
                                       value="{{ old('tanggal_transfer') }}"
                                       max="{{ now()->format('Y-m-d') }}"
                                       required
                                       class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none">

                                @error('tanggal_transfer')
                                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">
                                    Foto Bukti Transfer
                                </label>

                                <input type="file"
                                       name="bukti_transfer"
                                       accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                       required
                                       class="w-full rounded-xl border border-gray-300 p-3 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-blue-700 file:font-semibold">

                                <p class="text-xs text-gray-500 mt-2">
                                    Format JPG, JPEG, atau PNG. Maksimal 2 MB.
                                </p>

                                @error('bukti_transfer')
                                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="rounded-xl bg-gray-50 border border-gray-200 p-4">
                                <p class="text-xs text-gray-600">
                                    Pastikan bukti transfer dapat dibaca dan jumlah transfer
                                    sesuai tagihan sebelum mengirimkan pembayaran.
                                </p>
                            </div>

                            <button type="submit"
                                    class="w-full rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3.5 px-5 transition duration-200">
                                Kirim Bukti Pembayaran
                            </button>
                        </form>
                    </div>
                @elseif(!$sudahDiverifikasi && !$menungguVerifikasi)
                    <div class="rounded-2xl border border-gray-200 bg-white p-5">
                        <h3 class="font-semibold text-gray-800">
                            Pembayaran Belum Dapat Dilakukan
                        </h3>
                        <p class="text-sm text-gray-500 mt-2">
                            Kamu dapat mengirim bukti transfer setelah pemesanan disetujui admin.
                        </p>
                    </div>
                @endif

            </div>

            {{-- Ringkasan Pembayaran --}}
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sticky top-6">
                    <h2 class="font-bold text-gray-900 text-lg mb-5">
                        Ringkasan Pembayaran
                    </h2>

                    <div class="space-y-4 text-sm">
                        <div class="flex justify-between gap-3">
                            <span class="text-gray-500">Kode Pemesanan</span>
                            <span class="font-semibold text-gray-900 text-right">
                                {{ $pemesanan->kode_pemesanan }}
                            </span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-gray-500">Durasi</span>
                            <span class="font-medium text-gray-900">
                                {{ $pemesanan->total_hari }} Hari
                            </span>
                        </div>

                        <div class="border-t border-dashed border-gray-200 pt-4">
                            <div class="flex justify-between items-center gap-3">
                                <span class="font-semibold text-gray-700">
                                    Total Pembayaran
                                </span>
                            </div>

                            <p class="text-2xl font-bold text-blue-700 mt-2">
                                Rp{{ number_format((float) $pemesanan->total_harga, 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="border-t border-gray-100 pt-4">
                            <p class="text-gray-500 text-xs mb-2">
                                Status Pembayaran
                            </p>

                            @if($sudahDiverifikasi)
                                <span class="inline-flex rounded-full bg-green-100 text-green-700 px-3 py-1.5 text-xs font-semibold">
                                    Terverifikasi
                                </span>
                            @elseif($menungguVerifikasi)
                                <span class="inline-flex rounded-full bg-yellow-100 text-yellow-700 px-3 py-1.5 text-xs font-semibold">
                                    Menunggu Verifikasi
                                </span>
                            @elseif($pembayaran && $pembayaran->status === 'ditolak')
                                <span class="inline-flex rounded-full bg-red-100 text-red-700 px-3 py-1.5 text-xs font-semibold">
                                    Ditolak
                                </span>
                            @else
                                <span class="inline-flex rounded-full bg-gray-100 text-gray-700 px-3 py-1.5 text-xs font-semibold">
                                    Belum Dibayar
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 rounded-xl bg-blue-50 p-4">
                        <p class="text-sm font-semibold text-blue-800">
                            Butuh Bantuan?
                        </p>
                        <p class="text-xs text-blue-700 mt-1 leading-relaxed">
                            Hubungi admin EventRent jika mengalami kendala saat melakukan pembayaran.
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
