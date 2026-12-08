<?php

use App\Http\Controllers\Admin\BarangController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PemesananController;
use App\Http\Controllers\Admin\VerifikasiKtpController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Customer\BookingController;
use App\Http\Controllers\Customer\CartController;
use App\Http\Controllers\Customer\CatalogController;
use App\Http\Controllers\Customer\HomeController;
use App\Http\Controllers\Customer\PesananController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Admin\LaporanKerusakanController;
use App\Http\Controllers\Customer\PembayaranController;
use Illuminate\Support\Facades\Route;

// Rute Halaman Utama (Katalog) bisa diakses siapa saja, termasuk pengguna yang belum login
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/kontak', [HomeController::class, 'contact'])->name('contact');
Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/katalog/{item}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/katalog/{item}/cek-stok', [CatalogController::class, 'checkStock'])->name('catalog.check-stock');

// Keranjang Pesanan (Session-based)
Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang/tambah', [CartController::class, 'add'])->name('cart.add');
Route::post('/keranjang/periode', [CartController::class, 'updatePeriod'])->name('cart.period');
Route::patch('/keranjang/{item}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/{item}', [CartController::class, 'remove'])->name('cart.remove');

Route::middleware('auth')->group(function () {
    Route::get('/pesanan/{pemesanan}', [PesananController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan/{pemesanan}/kondisi-baik', [PesananController::class, 'kondisiBaik'])->name('pesanan.kondisi-baik');
    Route::get('/pesanan/{pemesanan}/laporan-kerusakan', [PesananController::class, 'createKerusakan'])->name('pesanan.laporan-kerusakan.create');
    Route::post('/pesanan/{pemesanan}/laporan-kerusakan', [PesananController::class, 'storeKerusakan'])->name('pesanan.laporan-kerusakan');
});

// Untuk pengguna yang belum login
Route::middleware('guest')->group(function () {
    // Rute Registrasi
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.submit');

    Route::get('/verifikasi-email', [AuthController::class, 'showEmailVerificationForm'])->name('verification.email.form');
    Route::post('/verifikasi-email', [AuthController::class, 'verifyEmail'])->middleware('throttle:10,1')->name('verification.email.verify');
    Route::post('/verifikasi-email/kirim-ulang', [AuthController::class, 'resendEmailVerificationCode'])->middleware('throttle:3,1')->name('verification.email.resend');
    Route::view('/verifikasi-menunggu', 'auth.pending-verification')->name('verification.pending');

    // Rute Login
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');

    // Rute Lupa & Reset Password
    Route::get('/forgot-password', [AuthController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});

// Untuk pengguna yang sudah login (Pelanggan & Admin)
Route::middleware('auth')->group(function () {
    // Halaman Utama Pelanggan
    Route::get('/beranda', function () {
        return 'Selamat datang di Halaman Utama Pelanggan EventRent';
    })->name('pelanggan.home');


    // Pemesanan & Antrean Pelanggan (UC-08, UC-09, UC-11)
    Route::get('/riwayat', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/pemesanan', [BookingController::class, 'store'])->name('bookings.store');
    Route::post('/pemesanan/{booking}/ajukan-ulang', [BookingController::class, 'resubmit'])->name('bookings.resubmit');
    Route::post('/antrean', [BookingController::class, 'enqueue'])->name('queue.store');
    Route::delete('/antrean/{queue}', [BookingController::class, 'cancelQueue'])->name('queue.cancel');

    // Rute logout global (mendukung POST dari form Blade maupun GET)
    Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

    // Profil Pembeli
    // Profil Pembeli
    Route::middleware('role:pelanggan')->group(function () {
        Route::get('/profil', [ProfileController::class, 'index'])->name('profil.index');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
        // Halaman Update Password
        Route::get('/profil/password', [ProfileController::class, 'editPassword'])->name('profil.password');
        // Proses Update Password
        Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password.update');

        // Pembayaran Pelanggan
        Route::get('/pesanan/{pemesanan}/pembayaran', [PembayaranController::class, 'show'])->name('pembayaran.show');
        Route::post('/pesanan/{pemesanan}/pembayaran', [PembayaranController::class, 'store'])->name('pembayaran.store');
    });
    

});

// Khusus Panel Admin
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/verifikasi-ktp', [VerifikasiKtpController::class, 'index'])->name('ktp.index');
        Route::get('/verifikasi-ktp/{user}/foto', [VerifikasiKtpController::class, 'photo'])->name('ktp.photo');
        Route::post('/verifikasi-ktp/{user}/setujui', [VerifikasiKtpController::class, 'approve'])->name('ktp.approve');
        Route::post('/verifikasi-ktp/{user}/tolak', [VerifikasiKtpController::class, 'reject'])->name('ktp.reject');

        Route::get('/pemesanan', [PemesananController::class, 'index'])->name('pesanan.index');
        Route::resource('barang', BarangController::class)->except(['show']);

        Route::get('/laporan-kerusakan', [LaporanKerusakanController::class, 'index'])->name('kerusakan.index');
        Route::get('/laporan-kerusakan/{laporan}/foto', [LaporanKerusakanController::class, 'foto'])->name('kerusakan.foto');
        Route::put('/laporan-kerusakan/{laporan}', [LaporanKerusakanController::class, 'update'])->name('kerusakan.update');

        Route::post('/pemesanan/{pemesanan}/setujui', [PemesananController::class, 'setujui'])->name('pesanan.setujui');
        Route::post('/pemesanan/{pemesanan}/tolak', [PemesananController::class, 'tolak'])->name('pesanan.tolak');

        Route::post('/pembayaran/{pembayaran}/verifikasi', [PemesananController::class, 'verifikasiPembayaran'])->name('pembayaran.verifikasi');
        Route::post('/pembayaran/{pembayaran}/tolak', [PemesananController::class, 'tolakPembayaran'])->name('pembayaran.tolak');
        Route::post('/pemesanan/{pemesanan}/konfirmasi-pengembalian',[PemesananController::class, 'konfirmasiPengembalian'])->name('pesanan.konfirmasi-pengembalian');
    });