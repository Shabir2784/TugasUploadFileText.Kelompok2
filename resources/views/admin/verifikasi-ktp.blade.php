@extends('layouts.admin')

@section('title', 'Verifikasi KTP')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-blue-900">Verifikasi KTP</h1>
        <p class="mt-1 text-sm text-slate-600">Periksa dokumen pengguna yang sudah memverifikasi alamat email.</p>
    </div>

    @if ($waitingForEmail > 0)
        <div role="status" class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            {{ $waitingForEmail }} pendaftaran menunggu konfirmasi email. Pendaftaran akan muncul di antrean ini setelah pengguna memasukkan kode OTP.
        </div>
    @endif

    <div class="space-y-5">
        @forelse ($users as $user)
            <article class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm md:grid-cols-[minmax(0,1fr)_20rem]">
                <div class="space-y-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">{{ $user->nama }}</h2>
                        <p class="text-sm text-slate-600">{{ $user->email }}</p>
                        @if ($user->nomor_telepon)
                            <p class="text-sm text-slate-600">{{ $user->nomor_telepon }}</p>
                        @endif
                        <p class="mt-1 text-xs text-slate-500">Mendaftar {{ $user->created_at->format('d/m/Y H:i') }}</p>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row">
                        <form method="POST" action="{{ route('admin.ktp.approve', $user) }}"
                            onsubmit="return confirm('Setujui pengguna ini? Foto KTP akan dihapus setelah disetujui.')">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                                Setujui
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.ktp.reject', $user) }}" class="flex flex-1 flex-col gap-2 sm:flex-row"
                            onsubmit="return confirm('Tolak pendaftaran ini? Pengguna akan menerima email dan harus mendaftar ulang.')">
                            @csrf
                            <input type="text" name="alasan_penolakan" maxlength="1000"
                                placeholder="Alasan penolakan (opsional)"
                                class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <button type="submit" class="rounded-lg bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">
                                Tolak
                            </button>
                        </form>
                    </div>
                </div>

                <a href="{{ route('admin.ktp.photo', $user) }}" target="_blank" rel="noopener"
                    class="block overflow-hidden rounded-lg border border-slate-200 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-900">
                    <img src="{{ route('admin.ktp.photo', $user) }}" alt="Foto KTP {{ $user->nama }}"
                        class="h-56 w-full object-contain">
                    <span class="block border-t border-slate-200 px-3 py-2 text-center text-xs font-medium text-blue-900">
                        Buka foto ukuran penuh
                    </span>
                </a>
            </article>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white px-6 py-12 text-center">
                <p class="font-semibold text-slate-800">Tidak ada pendaftaran yang menunggu verifikasi KTP.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $users->links() }}</div>
@endsection
