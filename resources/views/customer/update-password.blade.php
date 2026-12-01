
@extends('layouts.app')

@section('title', 'Update Password - EventRent')

@section('content')
<main class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">

    <div class="mb-8">
        <p class="text-sm font-bold text-amber-500 uppercase tracking-widest mb-2">
            Pengaturan Akun
        </p>
        <h1 class="text-3xl sm:text-4xl font-black text-[#1E3A8A]">
            Update Password
        </h1>
        <p class="text-slate-500 mt-2">
            Perbarui password untuk menjaga keamanan akun EventRent Anda.
        </p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">

        @if(session('success_password'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                {{ session('success_password') }}
            </div>
        @endif

        @if(session('success'))
            <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
                {{ session('success') }}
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

        <form action="{{ route('profil.password.update') }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="password_lama" class="block text-sm font-bold text-slate-700 mb-2">
                    Password Lama
                </label>
                <input
                    type="password"
                    id="password_lama"
                    name="password_lama"
                    required
                    autocomplete="current-password"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-200 focus:border-[#1E3A8A]">
            </div>

            <div>
                <label for="password_baru" class="block text-sm font-bold text-slate-700 mb-2">
                    Password Baru
                </label>
                <input
                    type="password"
                    id="password_baru"
                    name="password_baru"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-200 focus:border-[#1E3A8A]">
                <p class="text-xs text-slate-400 mt-2">
                    Minimal 8 karakter.
                </p>
            </div>

            <div>
                <label for="password_baru_confirmation" class="block text-sm font-bold text-slate-700 mb-2">
                    Konfirmasi Password Baru
                </label>
                <input
                    type="password"
                    id="password_baru_confirmation"
                    name="password_baru_confirmation"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-blue-200 focus:border-[#1E3A8A]">
            </div>

            <div class="flex flex-col sm:flex-row justify-between gap-3 pt-3">
                <a
                    href="{{ route('profil.index') }}"
                    class="text-center px-6 py-3 border border-slate-300 text-slate-700 text-sm font-bold rounded-xl hover:bg-slate-50 transition">
                    Kembali ke Profil
                </a>

                <button
                    type="submit"
                    class="px-7 py-3 bg-[#1E3A8A] text-white text-sm font-bold rounded-xl hover:bg-blue-900 transition">
                    Perbarui Password
                </button>
            </div>
        </form>
    </div>
</main>
@endsection
