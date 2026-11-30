@extends('layouts.app')

@section('title', 'Menunggu Verifikasi Admin - EventRent')

@section('content')
    <div class="flex-grow flex items-center justify-center px-4 py-12 bg-slate-50">
        <div class="w-full max-w-lg rounded-2xl border border-amber-200 bg-white p-8 text-center shadow-md">
            <div class="mx-auto mb-5 flex size-14 items-center justify-center rounded-full bg-amber-100 text-amber-700" aria-hidden="true">
                <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-black text-[#1E3A8A]">Menunggu Verifikasi Admin</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600">
                Email Anda telah dikonfirmasi. Akun sedang menunggu pemeriksaan KTP oleh admin.
                Anda dapat login setelah verifikasi selesai.
            </p>
            <a href="{{ route('login') }}"
                class="mt-6 inline-flex rounded-xl bg-[#1E3A8A] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900">
                Kembali ke Login
            </a>
        </div>
    </div>
@endsection
