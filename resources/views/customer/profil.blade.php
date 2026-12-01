
@extends('layouts.app')

@section('title', 'Profil Saya - EventRent')

@section('content')

@php
    $user = auth()->user();

    $inisial = collect(explode(' ', trim($user->nama ?? '')))
        ->filter()
        ->take(2)
        ->map(fn($kata) => strtoupper(substr($kata, 0, 1)))
        ->implode('');

    $status = [
        'terverifikasi' => [
            'label' => 'Terverifikasi',
            'class' => 'bg-emerald-100 text-emerald-700',
        ],
        'menunggu' => [
            'label' => 'Menunggu Verifikasi',
            'class' => 'bg-amber-100 text-amber-700',
        ],
        'ditolak' => [
            'label' => 'Verifikasi Ditolak',
            'class' => 'bg-rose-100 text-rose-700',
        ],
    ][$user->status_verifikasi ?? ''] ?? [
        'label' => 'Tidak diketahui',
        'class' => 'bg-slate-100 text-slate-600',
    ];
@endphp

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    {{-- JUDUL --}}
    <div class="mb-8">
        <p class="text-sm font-bold text-amber-500 uppercase tracking-widest mb-2">
            Akun Saya
        </p>
        <h1 class="text-3xl sm:text-4xl font-black text-[#1E3A8A]">
            Profil Pembeli
        </h1>
        <p class="text-slate-500 mt-2">
            Kelola informasi pribadi Anda.
        </p>
    </div>

    {{-- NOTIFIKASI --}}
    @if(session('success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if(session('success_password'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
            {{ session('success_password') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">
            <p class="font-bold mb-2">Periksa kembali data yang dimasukkan:</p>
            <ul class="list-disc pl-5 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-7">

        {{-- KARTU PROFIL --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

                <div class="h-28 bg-gradient-to-r from-[#1E3A8A] to-blue-600"></div>

                <div class="px-6 pb-7 text-center">

                    <div class="-mt-14 mb-4 flex justify-center">
                        @if($user->foto_profil && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->foto_profil))
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->foto_profil) }}"
                                alt="Foto profil"
                                class="w-28 h-28 rounded-full object-cover border-4 border-white shadow-md">
                        @else
                            <div class="w-28 h-28 rounded-full bg-amber-400 border-4 border-white shadow-md flex items-center justify-center text-3xl font-black text-[#1E3A8A]">
                                {{ $inisial ?: 'P' }}
                            </div>
                        @endif
                    </div>

                    <h2 class="text-xl font-extrabold text-slate-900">
                        {{ $user->nama }}
                    </h2>

                    <p class="text-sm text-slate-500 mt-1 break-all">
                        {{ $user->email }}
                    </p>

                    <div class="mt-5">
                        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold {{ $status['class'] }}">
                            {{ $status['label'] }}
                        </span>
                    </div>

                    <div class="border-t border-slate-100 mt-6 pt-5 text-left space-y-4">

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-slate-500">Nomor Telepon</span>
                            <span class="text-sm font-semibold text-slate-800">
                                {{ $user->nomor_telepon ?: 'Belum diisi' }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-slate-500">Bergabung</span>
                            <span class="text-sm font-semibold text-slate-800">
                                {{ $user->created_at?->format('d M Y') ?? '-' }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-slate-500">Status Akun</span>
                            <span class="text-sm font-semibold text-emerald-600">
                                Aktif
                            </span>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- FORM INFORMASI PROFIL --}}
        <div class="lg:col-span-2 space-y-7">

            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">

                <div class="mb-7">
                    <h2 class="text-xl font-extrabold text-[#1E3A8A]">
                        Informasi Pribadi
                    </h2>
                    <p class="text-sm text-slate-500 mt-1">
                        Perbarui informasi yang digunakan pada akun Anda.
                    </p>
                </div>

                <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @method('PUT')

                    {{-- FOTO --}}
                    <div>
                        <label for="fotoProfil" class="block text-sm font-bold text-slate-700 mb-2">
                            Foto Profil
                        </label>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-4">

                            <div id="previewContainer">
                                @if($user->foto_profil && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->foto_profil))
                                    <img
                                        id="previewFoto"
                                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->foto_profil) }}"
                                        alt="Foto profil"
                                        class="w-20 h-20 rounded-2xl object-cover border border-slate-200">
                                @else
                                    <div id="previewFoto" class="w-20 h-20 rounded-2xl bg-blue-100 flex items-center justify-center text-2xl font-black text-[#1E3A8A]">
                                        {{ $inisial ?: 'P' }}
                                    </div>
                                @endif
                            </div>

                            <div class="flex-1">
                                <input
                                    type="file"
                                    name="foto_profil"
                                    id="fotoProfil"
                                    accept="image/jpeg,image/png"
                                    class="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:font-semibold file:text-[#1E3A8A] hover:file:bg-blue-100">

                                <p class="text-xs text-slate-400 mt-2">
                                    Format JPG, JPEG, atau PNG. Maksimal 2 MB.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="nama" class="block text-sm font-bold text-slate-700 mb-2">
                            Nama Lengkap
                        </label>
                        <input
                            type="text"
                            id="nama"
                            name="nama"
                            value="{{ old('nama', $user->nama) }}"
                            required
                            maxlength="255"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-200 focus:border-[#1E3A8A]">
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-bold text-slate-700 mb-2">
                            Alamat Email
                        </label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            required
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-200 focus:border-[#1E3A8A]">

                        <p class="text-xs text-slate-400 mt-2">
                            Email digunakan untuk login ke akun EventRent.
                        </p>
                    </div>

                    <div>
                        <label for="nomor_telepon" class="block text-sm font-bold text-slate-700 mb-2">
                            Nomor Telepon
                        </label>
                        <input
                            type="tel"
                            id="nomor_telepon"
                            name="nomor_telepon"
                            value="{{ old('nomor_telepon', $user->nomor_telepon) }}"
                            maxlength="20"
                            placeholder="Masukkan nomor telepon"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-200 focus:border-[#1E3A8A]">
                    </div>

                    <div class="pt-3 flex justify-end">
                        <button type="submit"
                            class="w-full sm:w-auto px-7 py-3 bg-[#1E3A8A] text-white text-sm font-bold rounded-xl shadow-lg shadow-blue-900/20 hover:bg-blue-900 transition">
                            Simpan Perubahan
                        </button>
                    </div>

                </form>
            </section>

            {{-- STATUS KTP --}}
            <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">

                <h2 class="text-xl font-extrabold text-[#1E3A8A]">
                    Verifikasi Identitas
                </h2>

                <p class="text-sm text-slate-500 mt-1 mb-5">
                    Informasi status verifikasi identitas akun Anda.
                </p>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50 border border-slate-200 rounded-xl p-4">

                    <div>
                        <p class="font-bold text-slate-800 text-sm">
                            Verifikasi KTP
                        </p>

                        <p class="text-xs text-slate-500 mt-1">
                            @if($user->status_verifikasi === 'terverifikasi')
                                Identitas Anda telah berhasil diverifikasi.
                            @elseif($user->status_verifikasi === 'ditolak')
                                {{ $user->alasan_penolakan ?: 'Pengajuan verifikasi Anda ditolak.' }}
                            @else
                                Pengajuan identitas Anda sedang menunggu pemeriksaan admin.
                            @endif
                        </p>
                    </div>

                    <span class="shrink-0 inline-flex px-3 py-2 rounded-lg text-xs font-bold {{ $status['class'] }}">
                        {{ $status['label'] }}
                    </span>

                </div>
            </section>

            
        </div>
    </div>
</main>

<script>
    const inputFoto = document.getElementById('fotoProfil');

    if (inputFoto) {
        inputFoto.addEventListener('change', function(event) {
            const file = event.target.files[0];

            if (!file) return;

            if (!['image/jpeg', 'image/png'].includes(file.type)) {
                alert('Pilih file gambar JPG, JPEG, atau PNG.');
                inputFoto.value = '';
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran foto maksimal 2 MB.');
                inputFoto.value = '';
                return;
            }

            const reader = new FileReader();

            reader.onload = function(e) {
                const container = document.getElementById('previewContainer');

                container.innerHTML = `
                    <img src="${e.target.result}"
                        alt="Pratinjau foto profil"
                        class="w-20 h-20 rounded-2xl object-cover border border-slate-200">
                `;
            };

            reader.readAsDataURL(file);
        });
    }
</script>

@endsection
