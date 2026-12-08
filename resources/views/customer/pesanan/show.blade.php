
@extends('layouts.app')

@section('title', 'Detail Pesanan ' . $pemesanan->kode_pemesanan . ' - EventRent')

@section('content')
@php
    $statusMap = [
        'menunggu' => ['label' => 'Menunggu Konfirmasi', 'class' => 'bg-amber-100 text-amber-950 border-amber-300', 'step' => 1],
        'disetujui' => ['label' => 'Disetujui', 'class' => 'bg-sky-100 text-sky-950 border-sky-300', 'step' => 2],
        'berlangsung' => ['label' => 'Sedang Disewa', 'class' => 'bg-blue-100 text-blue-950 border-blue-300', 'step' => 3],
        'menunggu_pengembalian' => ['label' => 'Menunggu Pengembalian','class' => 'bg-amber-100 text-amber-950 border-amber-300','step' => 4,],
        'menunggu_pemeriksaan' => ['label' => 'Menunggu Pemeriksaan Admin','class' => 'bg-orange-100 text-orange-950 border-orange-300','step' => 5,],
        'selesai' => ['label' => 'Selesai', 'class' => 'bg-emerald-100 text-emerald-950 border-emerald-300', 'step' => 6],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'bg-rose-100 text-rose-950 border-rose-300', 'step' => 0],
    ];

    $statusInfo = $statusMap[$pemesanan->status] ?? [
        'label' => ucfirst($pemesanan->status ?? 'Menunggu'),
        'class' => 'bg-slate-100 text-slate-900 border-slate-300',
        'step' => 1,
    ];

    $currentStep = $statusInfo['step'];

    $tanggalMulai = \Carbon\Carbon::parse($pemesanan->tanggal_mulai)->translatedFormat('d M Y');
    $tanggalSelesai = \Carbon\Carbon::parse($pemesanan->tanggal_selesai)->translatedFormat('d M Y');

    $singleDetail = $pemesanan->detailPemesanans->first();
    $singleBarang = $singleDetail?->barang;
    $singleNamaBarang = $singleBarang?->nama ?? $singleBarang?->nama_barang ?? ($singleDetail ? 'Barang #' . $singleDetail->barang_id : '-');

    $rawImg = $singleBarang?->foto ?? $singleBarang?->gambar ?? $singleBarang?->image ?? $singleBarang?->thumbnail ?? null;

    if ($rawImg && \Illuminate\Support\Str::startsWith($rawImg, ['http://', 'https://'])) {
        $imgUrl = $rawImg;
    } elseif ($rawImg) {
        $cleanPath = ltrim($rawImg, '/');
        $imgUrl = \Illuminate\Support\Str::startsWith($cleanPath, 'storage/')
            ? asset($cleanPath)
            : asset('storage/' . $cleanPath);
    } else {
        $imgUrl = null;
    }

    $steps = [
        1 => 'Menunggu Konfirmasi',
        2 => 'Disetujui',
        3 => 'Sedang Disewa',
        4 => 'Menunggu Pengembalian',
        5 => 'Menunggu Pemeriksaan',
        6 => 'Selesai',
    ];
    

    $statusPembayaran = $pemesanan->pembayaran?->status;
@endphp

<style>
    @keyframes erFadeUp {
        from {
            opacity: 0;
            transform: translateY(16px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes erModalIn {
        from {
            opacity: 0;
            transform: scale(0.95) translateY(8px);
        }
        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    .er-animate-card {
        animation: erFadeUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    .er-animate-item {
        animation: erFadeUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) 0.12s both;
    }

    .er-modal-box {
        animation: erModalIn 0.25s cubic-bezier(0.22, 1, 0.36, 1) both;
    }

    .er-hover-lift {
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
    }

    .er-hover-lift:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 24px -10px rgba(15, 23, 42, 0.14);
    }
</style>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">

    @if (session('success'))
        <div class="er-animate-card flex items-center gap-3 rounded-2xl bg-emerald-50 border border-emerald-300 px-5 py-4 text-base font-bold text-emerald-950 shadow-sm">
            <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-emerald-600 text-white text-sm shrink-0">
                ✓
            </span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="er-animate-card flex items-center gap-3 rounded-2xl bg-rose-50 border border-rose-300 px-5 py-4 text-base font-bold text-rose-950 shadow-sm">
            <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-rose-600 text-white text-sm shrink-0">
                !
            </span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="er-animate-card bg-white rounded-3xl border border-slate-200/90 shadow-md overflow-hidden">

        <div class="relative px-6 sm:px-8 py-7 bg-gradient-to-br from-[#0F172A] via-[#1E3A8A] to-[#0F172A] text-white border-b-4 border-[#F59E0B] overflow-hidden">

            <div class="pointer-events-none -right-12 -top-12 h-44 w-44 rounded-full bg-[#F59E0B]/15 blur-2xl absolute"></div>
            <div class="pointer-events-none -left-10 -bottom-16 h-40 w-40 rounded-full bg-sky-400/10 blur-2xl absolute"></div>

            <div class="relative flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-[#F59E0B] text-slate-950 shadow-xs">
                        <span class="h-2 w-2 rounded-full bg-slate-950 animate-ping"></span>
                        Detail Pesanan
                    </span>

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight mt-2.5">
                        {{ $pemesanan->kode_pemesanan }}
                    </h1>
                </div>

                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-extrabold border shadow-xs {{ $statusInfo['class'] }}">
                    <span class="h-2.5 w-2.5 rounded-full bg-current opacity-80"></span>
                    {{ $statusInfo['label'] }}
                </span>
            </div>

            @if ($pemesanan->status !== 'dibatalkan')
                <div class="relative mt-7 pt-5 border-t border-white/15">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach ($steps as $stepNum => $stepLabel)
                            @php
                                $isDone = $currentStep > $stepNum;
                                $isCurrent = $currentStep === $stepNum;
                            @endphp

                            <div class="flex items-center gap-2.5 rounded-xl px-3 py-2 {{ $isCurrent ? 'bg-white/15 ring-1 ring-[#F59E0B]' : ($isDone ? 'bg-white/10' : 'bg-white/5 opacity-60') }}">
                                <span class="h-6 w-6 rounded-full text-xs font-extrabold flex items-center justify-center shrink-0 {{ $isCurrent ? 'bg-[#F59E0B] text-slate-950' : ($isDone ? 'bg-emerald-400 text-slate-950' : 'bg-white/20 text-white') }}">
                                    {{ $isDone ? '✓' : $stepNum }}
                                </span>

                                <span class="text-xs sm:text-sm font-bold truncate">
                                    {{ $stepLabel }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="p-6 sm:p-8 space-y-8">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                <div class="er-hover-lift p-4 rounded-2xl bg-slate-50 border border-slate-200/90">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                        Penyewa
                    </p>

                    <p class="text-base font-extrabold text-slate-900 mt-1.5">
                        {{ $pemesanan->user->nama ?? $pemesanan->user->name ?? auth()->user()->name ?? 'Pelanggan' }}
                    </p>

                    <p class="text-sm text-slate-600 mt-0.5 truncate">
                        {{ $pemesanan->user->email ?? auth()->user()->email ?? '-' }}
                    </p>
                </div>

                <div class="er-hover-lift p-4 rounded-2xl bg-slate-50 border border-slate-200/90">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                        Tanggal Sewa
                    </p>

                    <p class="text-base font-extrabold text-slate-900 mt-1.5">
                        {{ $tanggalMulai }}
                    </p>

                    <p class="text-sm text-slate-600 mt-0.5">
                        s.d. {{ $tanggalSelesai }}
                    </p>
                </div>

                <div class="er-hover-lift p-4 rounded-2xl bg-slate-50 border border-slate-200/90">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                        Durasi Sewa
                    </p>

                    <p class="text-base font-extrabold text-[#1E3A8A] mt-1.5">
                        {{ $pemesanan->total_hari }} Hari
                    </p>

                    <p class="text-sm text-slate-600 mt-0.5">
                        {{ $singleDetail?->jumlah ?? 1 }} Unit Disewa
                    </p>
                </div>

                <div class="er-hover-lift p-4 rounded-2xl bg-gradient-to-br from-amber-50 to-amber-100/70 border border-amber-300/80 flex flex-col justify-center">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-amber-900">
                        Total Tagihan
                    </p>

                    <p class="text-xl sm:text-2xl font-black text-[#0F172A] mt-1">
                        Rp {{ number_format($pemesanan->total_harga, 0, ',', '.') }}
                    </p>
                </div>

            </div>

            <div class="er-animate-item space-y-4">

                <div class="flex items-center justify-between">
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">
                        Barang yang Dipesan
                    </h2>

                    @if ($imgUrl)
                        <span class="text-xs sm:text-sm font-semibold text-slate-500">
                            Klik foto untuk memperbesar
                        </span>
                    @endif
                </div>

                @if ($singleDetail)
                    <div class="er-hover-lift p-5 rounded-2xl border border-slate-200 bg-gradient-to-r from-slate-50/80 via-white to-amber-50/30 flex flex-col sm:flex-row sm:items-center justify-between gap-5">

                        <div class="flex items-center gap-5">

                            <button type="button"
                                @if ($imgUrl) onclick="openBarangModal(@js($imgUrl), @js($singleNamaBarang))" @endif
                                class="group relative w-28 h-28 rounded-2xl bg-white border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center shadow-xs {{ $imgUrl ? 'cursor-zoom-in' : 'cursor-default' }}">

                                @if ($imgUrl)
                                    <img src="{{ $imgUrl }}" alt="{{ $singleNamaBarang }}"
                                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110"
                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">

                                    <span class="hidden text-xs font-semibold text-slate-400 px-2 text-center">
                                        No Photo
                                    </span>

                                    <span class="absolute inset-x-0 bottom-0 bg-slate-950/65 text-white text-[11px] font-bold py-1 opacity-0 group-hover:opacity-100 transition-opacity text-center">
                                        Perbesar
                                    </span>
                                @else
                                    <span class="text-xs font-semibold text-slate-400 px-2 text-center">
                                        No Photo
                                    </span>
                                @endif
                            </button>

                            <div class="space-y-2">
                                <h3 class="text-lg sm:text-xl font-extrabold text-slate-900">
                                    {{ $singleNamaBarang }}
                                </h3>

                                <div class="flex flex-wrap items-center gap-2.5 text-sm text-slate-700">
                                    <span class="px-3 py-1 rounded-lg bg-[#1E3A8A]/10 border border-[#1E3A8A]/20 font-extrabold text-[#1E3A8A]">
                                        {{ $singleDetail->jumlah }} Unit
                                    </span>

                                    <span>
                                        Harga Sewa:
                                        <strong class="text-slate-900">
                                            Rp {{ number_format($singleDetail->harga_per_hari, 0, ',', '.') }}
                                        </strong> / hari
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="sm:text-right pt-4 sm:pt-0 border-t sm:border-t-0 border-slate-200 shrink-0">
                            <span class="block text-xs font-extrabold uppercase tracking-wider text-slate-500">
                                Subtotal
                            </span>

                            <span class="text-xl sm:text-2xl font-black text-[#1E3A8A] mt-0.5 block">
                                Rp {{ number_format($singleDetail->subtotal, 0, ',', '.') }}
                            </span>
                        </div>

                    </div>
                @else
                    <div class="p-6 rounded-2xl border border-slate-200 bg-slate-50 text-center text-base text-slate-500">
                        Tidak ada barang pada pesanan ini.
                    </div>
                @endif

            </div>

            {{-- BAGIAN PEMBAYARAN --}}
            @if (in_array($pemesanan->status, [
                'disetujui',
                'berlangsung',
                'menunggu_pengembalian',
                'menunggu_pemeriksaan',
                'selesai',
            ]))
                <div class="p-5 rounded-2xl border border-amber-300 bg-amber-50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">

                    <div>
                        <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
                            Pembayaran Pesanan
                        </h3>

                        <p class="text-sm text-slate-600 mt-1">
                            @if ($statusPembayaran === 'terverifikasi')
                                Pembayaran sudah berhasil diverifikasi oleh admin.
                            @elseif ($statusPembayaran === 'menunggu_verifikasi')
                                Bukti pembayaran sedang diperiksa oleh admin.
                            @elseif ($statusPembayaran === 'ditolak')
                                Pembayaran ditolak. Silakan periksa kembali dan kirim bukti pembayaran.
                            @else
                                Pesanan disetujui. Silakan lakukan pembayaran dan unggah bukti transfer.
                            @endif
                        </p>
                    </div>

                    @if ($statusPembayaran === 'terverifikasi')
                        <span class="px-5 py-3 rounded-xl font-bold text-sm bg-emerald-100 text-emerald-800">
                            Pembayaran Terverifikasi
                        </span>
                    @elseif ($statusPembayaran === 'menunggu_verifikasi')
                        <span class="px-5 py-3 rounded-xl font-bold text-sm bg-sky-100 text-sky-800">
                            Menunggu Verifikasi
                        </span>
                    @else
                        <a href="{{ route('pembayaran.show', $pemesanan->id) }}"
                            class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-[#F59E0B] hover:bg-amber-400 text-slate-950 font-extrabold text-sm transition shadow-sm">
                            {{ $statusPembayaran === 'ditolak' ? 'Kirim Ulang Bukti' : 'Bayar Sekarang' }}
                        </a>
                    @endif

                </div>
            @endif

            {{-- KONFIRMASI PENGEMBALIAN BARANG --}}
            @if ($pemesanan->status === 'menunggu_pengembalian')
                <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5">
                    <h3 class="font-bold text-amber-900">
                        Pengembalian Barang
                    </h3>

                    {{-- <p class="mt-2 text-sm text-amber-800">
                        Silakan hubungi Admin melalui WhatsApp untuk mengatur pengembalian barang.
                        Setelah barang dikembalikan, konfirmasikan melalui tombol berikut.
                    </p>

                    <a
                        href="https://wa.me/6285399396595?text={{ urlencode('Halo Admin, saya ingin mengatur pengembalian barang untuk pemesanan ' . $pemesanan->kode_pemesanan) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-green-600 px-5 py-3 text-sm font-semibold text-white hover:bg-green-700"
                    >
                        Hubungi Admin via WhatsApp
                    </a> --}}

                    <form
                        action="{{ route('pesanan.kondisi-baik', $pemesanan) }}"
                        method="POST"
                        class="mt-3"
                        onsubmit="return confirm('Apakah barang sudah benar-benar dikembalikan kepada Admin?')"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="w-full rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700"
                        >
                            Konfirmasi Barang Sudah Dikembalikan
                        </button>
                    </form>

                    <a
                        href="{{ route('pesanan.laporan-kerusakan.create', $pemesanan) }}"
                        class="mt-3 block text-center text-sm font-semibold text-red-600 hover:text-red-700"
                    >
                        Laporkan Kerusakan Barang
                    </a>
                </div>
            @endif

        </div>
    </div>
</div>

{{-- MODAL FOTO BARANG --}}
<div id="barangImageModal"
    onclick="closeBarangModal()"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/75 backdrop-blur-xs p-4">

    <div onclick="event.stopPropagation()"
        class="er-modal-box bg-white rounded-3xl max-w-2xl w-full overflow-hidden shadow-2xl border border-slate-200">

        <div class="px-5 py-4 bg-[#0F172A] text-white flex items-center justify-between">
            <h3 id="modalBarangTitle" class="text-base sm:text-lg font-extrabold truncate">
                Pratinjau Barang
            </h3>

            <button type="button" onclick="closeBarangModal()"
                class="h-8 w-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-sm font-bold cursor-pointer">
                ✕
            </button>
        </div>

        <div class="p-5 bg-slate-100 flex items-center justify-center max-h-[75vh]">
            <img id="modalBarangImg" src="" alt=""
                class="max-h-[68vh] w-auto rounded-2xl object-contain shadow-sm">
        </div>
    </div>
</div>

<script>
    function openBarangModal(src, title) {
        const modal = document.getElementById('barangImageModal');
        const img = document.getElementById('modalBarangImg');
        const caption = document.getElementById('modalBarangTitle');

        if (!modal || !img) return;

        img.src = src;
        img.alt = title || 'Barang';

        if (caption) caption.textContent = title || 'Pratinjau Barang';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeBarangModal() {
        const modal = document.getElementById('barangImageModal');

        if (!modal) return;

        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeBarangModal();
        }
    });
</script>
@endsection
