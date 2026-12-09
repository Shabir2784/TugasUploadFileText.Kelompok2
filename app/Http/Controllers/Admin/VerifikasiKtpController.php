<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationRejected;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class VerifikasiKtpController extends Controller
{
    public function index()
    {
        $users = User::query()
            ->where('peran', 'pelanggan')
            ->where('status_verifikasi', 'menunggu')
            ->whereNotNull('email_verified_at')
            ->latest()
            ->paginate(10);

        $waitingForEmail = User::query()
            ->where('peran', 'pelanggan')
            ->where('status_verifikasi', 'menunggu')
            ->whereNull('email_verified_at')
            ->whereNotNull('email')
            ->whereNotNull('berkas_ktp')
            ->count();

        return view('admin.verifikasi-ktp', compact('users', 'waitingForEmail'));
    }

    public function photo(User $user)
    {
        abort_unless(
            $user->peran === 'pelanggan'
                && $user->status_verifikasi === 'menunggu'
                && $user->email_verified_at
                && $user->berkas_ktp
                && Storage::disk('local')->exists($user->berkas_ktp),
            404
        );

        return response()->file(Storage::disk('local')->path($user->berkas_ktp));
    }

    public function approve(User $user)
    {
        if (
            $user->peran !== 'pelanggan'
            || $user->status_verifikasi !== 'menunggu'
            || ! $user->email_verified_at
            || ! $user->berkas_ktp
            || ! Storage::disk('local')->exists($user->berkas_ktp)
        ) {
            return back()->with('error', 'Pengguna tidak memenuhi syarat untuk diverifikasi.');
        }

        $ktpPath = $user->berkas_ktp;

        DB::transaction(function () use ($user, $ktpPath) {
            $user->update([
                'status_verifikasi' => 'terverifikasi',
            ]);

            if (! Storage::disk('local')->delete($ktpPath)) {
                throw new RuntimeException('KTP berhasil diverifikasi tetapi file KTP gagal dihapus.');
            }

            $user->update(['berkas_ktp' => null]);
        });

        return back()->with('success', 'Pengguna berhasil diverifikasi dan foto KTP telah dihapus.');
    }

    public function reject(Request $request, User $user)
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['nullable', 'string', 'max:1000'],
        ]);

        if (
            $user->peran !== 'pelanggan'
            || $user->status_verifikasi !== 'menunggu'
            || ! $user->email_verified_at
        ) {
            return back()->with('error', 'Pengguna tidak memenuhi syarat untuk ditolak.');
        }

        try {
            Mail::to($user->email)->send(new RegistrationRejected($validated['alasan_penolakan'] ?? null));
        } catch (TransportExceptionInterface $exception) {
            Log::error('Gagal mengirim email penolakan pendaftaran.', [
                'user_id' => $user->id,
                'exception' => $exception,
            ]);

            return back()->with(
                'error',
                'Email penolakan gagal dikirim. Pendaftaran belum dihapus; periksa konfigurasi SMTP lalu coba lagi.'
            );
        }

        DB::transaction(function () use ($user) {
            if ($user->berkas_ktp && Storage::disk('local')->exists($user->berkas_ktp)) {
                if (! Storage::disk('local')->delete($user->berkas_ktp)) {
                    throw new RuntimeException('Email penolakan terkirim tetapi foto KTP gagal dihapus.');
                }
            }

            $user->delete();
        });

        return back()->with('success', 'Pendaftaran ditolak. Email pemberitahuan telah dikirim dan pengguna dapat mendaftar ulang.');
    }
}
