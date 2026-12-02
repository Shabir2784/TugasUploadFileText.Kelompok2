@extends('layouts.admin')

@section('title', 'Laporan Kerusakan')

@section('content')
    <h1 class="text-2xl font-bold text-blue-900">Laporan Kerusakan</h1>

    <div class="mt-6 grid grid-cols-1 items-start gap-4 lg:grid-cols-12">

        {{-- Daftar laporan --}}
        <section class="rounded-xl border border-slate-200/80 bg-white p-5 lg:col-span-7" aria-label="Daftar laporan kerusakan">
            <div class="-mx-5 overflow-x-auto px-5">
                <table class="w-full min-w-[30rem] text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-900">
                            <th scope="col" class="py-2.5 pr-4 font-semibold">Pesanan</th>
                            <th scope="col" class="py-2.5 pr-4 font-semibold">Barang</th>
                            <th scope="col" class="py-2.5 pr-4 font-semibold">Pelanggan</th>
                            <th scope="col" class="py-2.5 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($laporanList as $laporan)
                            @php
                                $dipilih = $terpilih && $terpilih->id === $laporan->id;
                                $url = route('admin.kerusakan.index', ['laporan' => $laporan->id, 'page' => $laporanList->currentPage()]) . '#detail-laporan';
                            @endphp
                            <tr @click="window.location = '{{ $url }}'"
                                class="cursor-pointer transition duration-150 {{ $dipilih ? 'bg-blue-50' : 'hover:bg-slate-50' }}">
                                <td class="py-3 pr-4 font-medium tabular-nums">
                                    <a href="{{ $url }}" @if ($dipilih) aria-current="true" @endif
                                       class="rounded text-blue-900 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-900">
                                        {{ $laporan->detailPemesanan->pemesanan->kode ?? '#' . $laporan->detail_pemesanan_id }}
                                    </a>
                                </td>
                                <td class="py-3 pr-4 text-slate-900">{{ $laporan->detailPemesanan->barang->nama ?? '-' }}</td>
                                <td class="py-3 pr-4 text-slate-600">{{ $laporan->detailPemesanan->pemesanan->user->nama ?? '-' }}</td>
                                <td class="py-3">@include('partials.shared.status-badge', ['status' => ucfirst(str_replace('_', ' ', $laporan->status))])</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 text-center text-sm text-slate-500">
                                    Belum ada laporan kerusakan dari pelanggan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($laporanList->hasPages())
                <div class="mt-4 flex items-center justify-between border-t border-slate-200 pt-4 text-xs text-slate-500">
                    <span class="tabular-nums">Halaman {{ $laporanList->currentPage() }} dari {{ $laporanList->lastPage() }}</span>
                    <div class="flex gap-2">
                        @if ($laporanList->onFirstPage())
                            <span class="rounded-md border border-slate-200 px-3 py-1.5 opacity-40">Sebelumnya</span>
                        @else
                            <a href="{{ $laporanList->previousPageUrl() }}" class="rounded-md border border-slate-200 px-3 py-1.5 font-medium text-slate-700 transition duration-150 hover:bg-slate-50">Sebelumnya</a>
                        @endif
                        @if ($laporanList->hasMorePages())
                            <a href="{{ $laporanList->nextPageUrl() }}" class="rounded-md border border-slate-200 px-3 py-1.5 font-medium text-slate-700 transition duration-150 hover:bg-slate-50">Berikutnya</a>
                        @else
                            <span class="rounded-md border border-slate-200 px-3 py-1.5 opacity-40">Berikutnya</span>
                        @endif
                    </div>
                </div>
            @endif
        </section>

        {{-- Detail laporan --}}
        <section id="detail-laporan" class="scroll-mt-20 rounded-xl border border-slate-200/80 bg-white p-5 lg:sticky lg:top-8 lg:col-span-5" aria-label="Detail laporan">
            <h2 class="text-sm font-bold text-slate-900">Detail Laporan</h2>

            @if ($terpilih)
                <p class="mt-1 text-xs text-slate-500">
                    <span class="tabular-nums">{{ $terpilih->detailPemesanan->pemesanan->kode ?? '#' . $terpilih->detail_pemesanan_id }}</span>
                    · {{ $terpilih->detailPemesanan->barang->nama ?? '-' }}
                    · dilaporkan <span class="tabular-nums">{{ $terpilih->created_at->translatedFormat('d M Y') }}</span>
                </p>

                @if ($terpilih->foto_kerusakan)
                    <a href="{{ route('admin.kerusakan.foto', $terpilih) }}" target="_blank" rel="noopener" class="mt-4 block">
                        <img src="{{ route('admin.kerusakan.foto', $terpilih) }}"
                             alt="Foto bukti kerusakan {{ $terpilih->detailPemesanan->barang->nama ?? 'barang' }}"
                             class="aspect-video w-full rounded-lg border border-slate-200 bg-slate-100 object-cover">
                    </a>
                @else
                    <div class="mt-4 flex aspect-video w-full items-center justify-center rounded-lg bg-slate-100 text-xs text-slate-500">
                        Pelanggan tidak melampirkan foto bukti
                    </div>
                @endif

                <p class="mt-4 text-sm leading-relaxed text-slate-700">{{ $terpilih->deskripsi }}</p>

                <form method="POST"
                      action="{{ route('admin.kerusakan.update', ['laporan' => $terpilih->id, 'page' => request('page')]) }}"
                      class="mt-5 space-y-4"
                      x-data="{ saving: false, nominal: '{{ old('jumlah_denda', (int) $terpilih->jumlah_denda ?: '') }}' }"
                      @submit="saving = true">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="jumlah_denda" class="mb-1 block text-xs font-semibold text-slate-900">Nominal denda (Rp)</label>
                        <input id="jumlah_denda" name="jumlah_denda" type="text" inputmode="numeric" autocomplete="off"
                               x-model="nominal" @input="nominal = nominal.replace(/\D/g, '')"
                               placeholder="0"
                               @error('jumlah_denda') aria-invalid="true" aria-describedby="err-nominal" @enderror
                               class="w-full rounded-lg border bg-white px-3 py-2 text-sm tabular-nums text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-900
                                      {{ $errors->has('jumlah_denda') ? 'border-rose-400' : 'border-slate-300' }}">
                        <p x-show="nominal" x-cloak class="mt-1 text-xs text-slate-500 tabular-nums" x-text="'Rp ' + Number(nominal).toLocaleString('id-ID')"></p>
                        @error('jumlah_denda')
                            <p id="err-nominal" class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="status" class="mb-1 block text-xs font-semibold text-slate-900">Status laporan</label>
                        <select id="status" name="status"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-900">
                            @foreach ($opsiStatus as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('status', $terpilih->status) === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" :disabled="saving"
                            class="rounded-lg bg-blue-900 px-5 py-2.5 text-sm font-semibold text-white transition duration-150 hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60">
                        <span x-show="!saving">Simpan</span>
                        <span x-show="saving" x-cloak>Menyimpan…</span>
                    </button>
                </form>
            @else
                <p class="mt-4 text-sm text-slate-500">Pilih laporan di daftar untuk melihat bukti, menetapkan denda, dan memperbarui status barang.</p>
            @endif
        </section>
    </div>
@endsection