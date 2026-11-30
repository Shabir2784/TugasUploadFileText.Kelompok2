@extends('layouts.app')

@section('title', 'Verifikasi Email - EventRent')

@section('content')
    <div class="flex-grow flex items-center justify-center px-4 py-12 bg-slate-50">
        <div class="w-full max-w-md bg-white p-8 rounded-2xl shadow-md border border-slate-200/80 border-t-4 border-t-[#1E3A8A]">
            <h1 class="text-2xl font-black text-[#1E3A8A] mb-3 text-center">Verifikasi email</h1>
            <p class="text-sm text-slate-600 text-center mb-6">
                Masukkan kode 6 digit yang kami kirim ke email Anda. Kode berlaku selama 10 menit.
            </p>

            @if ($emailDeliveryIsLogged)
                <p role="status" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                    Mode lokal: email tidak dikirim ke kotak masuk. Buka <code>storage/logs/laravel.log</code> untuk melihat kode OTP, atau konfigurasi SMTP untuk mengirim email sungguhan.
                </p>
            @endif

            @if (session('success'))
                <p role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </p>
            @endif

            <form action="{{ route('verification.email.verify') }}" method="POST" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-800 mb-1">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required
                        autocomplete="email"
                        class="w-full border border-slate-300 rounded-xl p-2.5 text-sm focus:outline-none focus:border-[#1E3A8A] focus:ring-1 focus:ring-[#1E3A8A]">
                    @error('email')
                        <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label for="code" class="block text-sm font-semibold text-slate-800 mb-1">Kode sekali pakai</label>
                    <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code"
                        pattern="[0-9]{6}" maxlength="6" required
                        class="w-full border border-slate-300 rounded-xl p-2.5 text-center text-lg tracking-[0.4em] focus:outline-none focus:border-[#1E3A8A] focus:ring-1 focus:ring-[#1E3A8A]">
                    @error('code')
                        <span class="text-rose-600 text-xs mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit"
                    class="w-full bg-[#1E3A8A] hover:bg-blue-900 text-white font-bold py-2.5 px-4 rounded-xl transition">
                    Verifikasi Email
                </button>
            </form>

            <form action="{{ route('verification.email.resend') }}" method="POST" class="mt-4 text-center">
                @csrf
                <input type="hidden" name="email" value="{{ old('email', $email) }}">
                <button type="submit" class="text-sm font-semibold text-[#1E3A8A] hover:underline">
                    Kirim ulang kode
                </button>
            </form>
        </div>
    </div>
@endsection
