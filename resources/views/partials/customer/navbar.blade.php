
<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-200 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-20">

            {{-- Logo --}}
            <a href="{{ url('/') }}" class="flex items-center space-x-3 group shrink-0">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#1E3A8A] to-blue-600 flex items-center justify-center text-white font-extrabold shadow-md group-hover:scale-105 transition">
                    ER
                </div>
                <span class="text-2xl font-black bg-gradient-to-r from-[#1E3A8A] to-blue-700 bg-clip-text text-transparent tracking-tight">
                    EventRent
                </span>
            </a>

            {{-- Navigasi Desktop --}}
            <nav class="hidden lg:flex items-center space-x-6 text-sm font-semibold">
                <a href="{{ url('/') }}"
                    class="{{ request()->is('/') ? 'text-[#1E3A8A] border-b-2 border-[#1E3A8A]' : 'text-slate-600 hover:text-[#1E3A8A]' }} py-2 transition">
                    Beranda
                </a>

                <a href="{{ url('/katalog') }}"
                    class="{{ request()->is('katalog*') ? 'text-[#1E3A8A] border-b-2 border-[#1E3A8A]' : 'text-slate-600 hover:text-[#1E3A8A]' }} py-2 transition">
                    Katalog
                </a>

                <a href="{{ url('/#layanan') }}"
                    class="text-slate-600 hover:text-[#1E3A8A] transition">
                    Layanan
                </a>

                <a href="{{ url('/#cara-menyewa') }}"
                    class="text-slate-600 hover:text-[#1E3A8A] transition">
                    Cara Sewa
                </a>

                <a href="{{ url('/kontak') }}"
                    class="{{ request()->is('kontak*') ? 'text-[#1E3A8A] border-b-2 border-[#1E3A8A]' : 'text-slate-600 hover:text-[#1E3A8A]' }} py-2 transition">
                    Kontak & Lokasi
                </a>
            </nav>

            {{-- Aksi Pengguna --}}
            <div class="flex items-center gap-2 sm:gap-3">

                {{-- Keranjang --}}
                <a href="{{ route('cart.index') }}"
                    class="relative flex items-center gap-2 px-3 py-2.5 rounded-xl text-slate-700 bg-slate-100 hover:bg-amber-100 hover:text-[#1E3A8A] transition"
                    aria-label="Keranjang">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 3h2l2.4 12.4a2 2 0 002 1.6h8.8a2 2 0 002-1.6L22 7H6" />
                        <circle cx="10" cy="21" r="1" />
                        <circle cx="19" cy="21" r="1" />
                    </svg>
                    <span class="hidden sm:inline text-sm font-semibold">Keranjang</span>
                    <span class="inline-flex items-center justify-center min-w-5 h-5 px-1 text-xs font-bold text-white bg-amber-500 rounded-full">
                        {{ count(session('cart', [])) }}
                    </span>
                </a>

                @auth
                    @if (auth()->user()->peran === 'admin')

                        {{-- Khusus Admin --}}
                        <a href="{{ route('admin.dashboard') }}"
                            class="px-3 sm:px-5 py-2.5 text-sm font-bold text-white bg-[#1E3A8A] rounded-xl shadow-sm hover:bg-blue-900 transition">
                            <span class="hidden sm:inline">Dashboard Admin</span>
                            <span class="sm:hidden">Admin</span>
                        </a>

                    @else

                        {{-- Dropdown Profil Pelanggan --}}
                        <div class="relative" id="profileDropdown">

                            <button type="button"
                                id="profileDropdownButton"
                                aria-expanded="false"
                                aria-controls="profileDropdownMenu"
                                class="flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-blue-50 hover:border-blue-200 transition focus:outline-none focus:ring-2 focus:ring-blue-200">

                                @if (auth()->user()->foto_profil)
                                    <img src="{{ asset('storage/' . auth()->user()->foto_profil) }}"
                                        alt="Foto profil"
                                        class="w-8 h-8 rounded-full object-cover border border-slate-200">
                                @else
                                    <div class="w-8 h-8 rounded-full bg-blue-100 text-[#1E3A8A] flex items-center justify-center">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M5.121 17.804A9 9 0 0112 15a9 9 0 016.879 2.804M15 9a3 3 0 11-6 0 3 3 0 016 0zm6 3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                @endif

                                <span class="hidden sm:block text-sm font-bold text-slate-700">
                                    Profil
                                </span>

                                <svg id="profileDropdownArrow"
                                    class="w-4 h-4 text-slate-500 transition-transform duration-200"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            {{-- Isi Dropdown --}}
                            <div id="profileDropdownMenu"
                                class="hidden absolute right-0 mt-3 w-64 bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden z-[60]">

                                {{-- Identitas Pengguna --}}
                                <div class="px-4 py-4 bg-gradient-to-r from-blue-50 to-white border-b border-slate-100">
                                    <p class="text-xs text-slate-500 mb-1">Akun Anda</p>
                                    <p class="text-sm font-bold text-slate-900 truncate">
                                        {{ auth()->user()->nama }}
                                    </p>
                                    <p class="text-xs text-slate-500 truncate mt-1">
                                        {{ auth()->user()->email }}
                                    </p>
                                </div>

                                {{-- Menu Profil --}}
                                <div class="p-2">

                                    <a href="{{ route('profil.index') }}"
                                        class="flex items-center gap-3 px-3 py-3 rounded-xl {{ request()->is('profil*') ? 'bg-blue-50 text-[#1E3A8A]' : 'text-slate-700 hover:bg-slate-50' }} transition">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                d="M5.121 17.804A9 9 0 0112 15a9 9 0 016.879 2.804M15 9a3 3 0 11-6 0 3 3 0 016 0zm6 3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <div>
                                            <p class="text-sm font-semibold">Profil Saya</p>
                                            <p class="text-xs text-slate-500">Kelola informasi akun</p>
                                        </div>
                                    </a>

                                    <a href="{{ route('bookings.index') }}"
                                        class="flex items-center gap-3 px-3 py-3 rounded-xl {{ request()->is('riwayat*') ? 'bg-blue-50 text-[#1E3A8A]' : 'text-slate-700 hover:bg-slate-50' }} transition">

                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.8"
                                                d="M8 7h8m-8 4h8m-8 4h5M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"
                                            />
                                        </svg>

                                        <div>
                                            <p class="text-sm font-semibold">Pesanan Saya</p>
                                            <p class="text-xs text-slate-500">Lihat status penyewaan</p>
                                        </div>
                                    </a>

                                    <a href="{{ route('profil.password') }}"
                                        class="flex items-center gap-3 px-3 py-3 rounded-xl text-slate-700 hover:bg-slate-50 transition">

                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.8"
                                                d="M15 7a3 3 0 11-6 0 3 3 0 016 0zM5 21v-2a7 7 0 0114 0v2M19 10l2 2-4 4"
                                            />
                                        </svg>

                                        <div>
                                            <p class="text-sm font-semibold">Update Password</p>
                                            <p class="text-xs text-slate-500">Ubah password akun</p>
                                        </div>
                                    </a>

                                </div>

                                {{-- Logout --}}
                                <div class="border-t border-slate-100 p-2">
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                            class="w-full flex items-center gap-3 px-3 py-3 rounded-xl text-rose-600 hover:bg-rose-50 transition text-left">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                    d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4m7 14l5-5-5-5m5 5H9" />
                                            </svg>
                                            <span class="text-sm font-semibold">Logout</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                    @endif
                @else

                    {{-- Pengguna Belum Login --}}
                    <a href="{{ route('login') }}"
                        class="px-4 sm:px-5 py-2.5 text-sm font-bold text-[#1E3A8A] bg-blue-50 border border-blue-200 rounded-xl hover:bg-[#1E3A8A] hover:text-white transition shadow-sm">
                        Masuk / Daftar
                    </a>

                @endauth
            </div>
        </div>
    </div>
</header>

{{-- Interaksi Dropdown Profil --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const button = document.getElementById('profileDropdownButton');
        const menu = document.getElementById('profileDropdownMenu');
        const arrow = document.getElementById('profileDropdownArrow');
        const dropdown = document.getElementById('profileDropdown');

        if (!button || !menu || !dropdown) return;

        function closeMenu() {
            menu.classList.add('hidden');
            button.setAttribute('aria-expanded', 'false');
            if (arrow) arrow.classList.remove('rotate-180');
        }

        function toggleMenu() {
            const isOpen = !menu.classList.contains('hidden');

            if (isOpen) {
                closeMenu();
            } else {
                menu.classList.remove('hidden');
                button.setAttribute('aria-expanded', 'true');
                if (arrow) arrow.classList.add('rotate-180');
            }
        }

        button.addEventListener('click', function (event) {
            event.stopPropagation();
            toggleMenu();
        });

        document.addEventListener('click', function (event) {
            if (!dropdown.contains(event.target)) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeMenu();
                button.focus();
            }
        });
    });
</script>
