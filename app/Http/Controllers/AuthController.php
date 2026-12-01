<?php

namespace App\Http\Controllers;

use App\Mail\EmailVerificationCode;
use App\Models\User;
use App\Services\CartStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    public function __construct(
        protected CartStorageService $cartStorage
    ) {}

    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $validatedEmail = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ])['email'];

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'ktp_path' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $existingUser = User::where('email', $validatedEmail)->first();

        if ($existingUser) {
            if ($existingUser->peran !== 'pelanggan') {
                return back()->withErrors([
                    'email' => 'Email ini sudah terdaftar. Silakan login atau gunakan fitur lupa password.',
                ])->onlyInput('email');
            }

            $ktpPath = $request->file('ktp_path')->store('ktp', 'local');
            $code = $this->issueEmailVerificationCode($existingUser);
            $previousAttempt = $request->session()->get('duplicate_registration');

            if (
                is_array($previousAttempt)
                && isset($previousAttempt['ktp_path'])
                && Storage::disk('local')->exists($previousAttempt['ktp_path'])
            ) {
                if (! Storage::disk('local')->delete($previousAttempt['ktp_path'])) {
                    throw new \RuntimeException('Berkas KTP sementara dari pengajuan sebelumnya gagal dihapus.');
                }
            }

            $request->session()->put('duplicate_registration', [
                'user_id' => $existingUser->id,
                'email' => $existingUser->email,
                'name' => $validated['name'],
                'password_hash' => Hash::make($validated['password']),
                'phone' => $validated['phone'] ?? null,
                'ktp_path' => $ktpPath,
                'expires_at' => now()->addMinutes(10)->timestamp,
            ]);

            Mail::to($existingUser->email)->send(new EmailVerificationCode($code));

            return redirect()->route('verification.email.form', ['email' => $existingUser->email])
                ->with('success', 'Email sudah terdaftar. Masukkan kode yang dikirim untuk mengonfirmasi dan mengajukan ulang verifikasi.');
        }

        $request->validate(['email' => ['unique:users,email']]);
        $ktpPath = $request->file('ktp_path')->store('ktp', 'local');

        $user = User::create([
            'nama' => $validated['name'],
            'email' => strtolower($validated['email']),
            'kata_sandi' => $validated['password'],
            'nomor_telepon' => $validated['phone'] ?? null,
            'berkas_ktp' => $ktpPath,
            'peran' => 'pelanggan',
            'status_verifikasi' => 'menunggu',
        ]);

        $code = $this->issueEmailVerificationCode($user);
        Mail::to($user->email)->send(new EmailVerificationCode($code));

        return redirect()->route('verification.email.form', ['email' => $user->email])
            ->with('success', 'Kode verifikasi telah dikirim ke email Anda. Periksa kotak masuk atau folder spam.');
    }

    public function showEmailVerificationForm(Request $request)
    {
        return view('auth.verify-email', [
            'email' => $request->query('email', ''),
            'emailDeliveryIsLogged' => app()->environment('local') && config('mail.default') === 'log',
        ]);
    }

    public function verifyEmail(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc'],
            'code' => ['required', 'digits:6'],
        ]);

        $user = User::where('email', strtolower($validated['email']))->first();

        if (! $user || ! $user->kode_verifikasi_email) {
            return back()->withErrors(['code' => 'Kode tidak valid atau sudah digunakan.'])->withInput(['email']);
        }

        if ($user->percobaan_verifikasi_email >= 5) {
            return back()->withErrors(['code' => 'Batas percobaan tercapai. Minta kode baru untuk melanjutkan.'])->withInput(['email']);
        }

        $duplicateRegistration = $request->session()->get('duplicate_registration');
        $isDuplicateRegistration = is_array($duplicateRegistration)
            && ($duplicateRegistration['user_id'] ?? null) === $user->id
            && ($duplicateRegistration['email'] ?? null) === $user->email;

        if (
            $isDuplicateRegistration
            && (
                ($duplicateRegistration['expires_at'] ?? 0) < now()->timestamp
                || ! isset($duplicateRegistration['ktp_path'])
                || ! Storage::disk('local')->exists($duplicateRegistration['ktp_path'])
            )
        ) {
            if (
                isset($duplicateRegistration['ktp_path'])
                && Storage::disk('local')->exists($duplicateRegistration['ktp_path'])
                && ! Storage::disk('local')->delete($duplicateRegistration['ktp_path'])
            ) {
                throw new \RuntimeException('Berkas KTP sementara yang kedaluwarsa gagal dihapus.');
            }

            $request->session()->forget('duplicate_registration');

            return back()->withErrors(['code' => 'Pengajuan sudah kedaluwarsa. Silakan kirim ulang pendaftaran.'])->withInput(['email']);
        }

        $user->increment('percobaan_verifikasi_email');

        if (
            ! $user->kode_verifikasi_email
            || ! $user->kode_verifikasi_email_kedaluwarsa_pada
            || $user->kode_verifikasi_email_kedaluwarsa_pada->isPast()
            || ! Hash::check($validated['code'], $user->kode_verifikasi_email)
        ) {
            return back()->withErrors(['code' => 'Kode tidak valid atau sudah kedaluwarsa.'])->withInput(['email']);
        }

        if ($isDuplicateRegistration) {
            $previousKtpPath = $user->berkas_ktp;

            $user->forceFill([
                'nama' => $duplicateRegistration['name'],
                'kata_sandi' => $duplicateRegistration['password_hash'],
                'nomor_telepon' => $duplicateRegistration['phone'],
                'berkas_ktp' => $duplicateRegistration['ktp_path'],
                'status_verifikasi' => 'menunggu',
                'alasan_penolakan' => null,
                'email_verified_at' => now(),
                'kode_verifikasi_email' => null,
                'kode_verifikasi_email_kedaluwarsa_pada' => null,
                'percobaan_verifikasi_email' => 0,
            ])->save();

            if (
                $previousKtpPath
                && $previousKtpPath !== $duplicateRegistration['ktp_path']
                && Storage::disk('local')->exists($previousKtpPath)
                && ! Storage::disk('local')->delete($previousKtpPath)
            ) {
                throw new \RuntimeException('Pengajuan tersimpan tetapi berkas KTP lama gagal dihapus.');
            }

            $request->session()->forget('duplicate_registration');

            return redirect()->route('verification.pending');
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'kode_verifikasi_email' => null,
            'kode_verifikasi_email_kedaluwarsa_pada' => null,
            'percobaan_verifikasi_email' => 0,
        ])->save();

        if ($user->peran === 'pelanggan' && $user->status_verifikasi === 'menunggu') {
            return redirect()->route('verification.pending');
        }

        return redirect()->route('login')
            ->with('success', 'Email berhasil diverifikasi. Silakan login untuk melanjutkan.');
    }

    public function resendEmailVerificationCode(Request $request)
    {
        $validated = $request->validate(['email' => ['required', 'email:rfc']]);
        $email = strtolower($validated['email']);
        $user = User::where('email', $email)->first();
        $duplicateRegistration = $request->session()->get('duplicate_registration');
        $hasDuplicateRegistration = $user
            && is_array($duplicateRegistration)
            && ($duplicateRegistration['user_id'] ?? null) === $user->id
            && ($duplicateRegistration['email'] ?? null) === $user->email;

        if ($user && (! $user->email_verified_at || $hasDuplicateRegistration)) {
            $code = $this->issueEmailVerificationCode($user);

            if ($hasDuplicateRegistration) {
                $duplicateRegistration['expires_at'] = now()->addMinutes(10)->timestamp;
                $request->session()->put('duplicate_registration', $duplicateRegistration);
            }

            Mail::to($user->email)->send(new EmailVerificationCode($code));
        }

        return back()->with('success', 'Jika email tersebut terdaftar dan belum diverifikasi, kode baru telah dikirim.');
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function showLinkRequestForm()
    {
        return view('auth.forget-password');
    }

    public function showResetForm(Request $request, $token = null)
    {
        return view('auth.reset-password')->with(
            ['token' => $token, 'email' => $request->email]
        );
    }

    public function login(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $credentials = $request->validate([
            'email' => ['required', 'email:rfc'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            $user = $request->user();

            if ($user->peran !== 'admin' && ! $user->email_verified_at) {
                $code = $this->issueEmailVerificationCode($user);
                Auth::logout();

                Mail::to($user->email)->send(new EmailVerificationCode($code));

                return redirect()->route('verification.email.form', ['email' => $user->email])
                    ->with('success', 'Verifikasi email diperlukan. Kode baru telah dikirim ke alamat email Anda.');
            }

            if ($user->peran !== 'admin' && $user->status_verifikasi !== 'terverifikasi') {
                Auth::logout();

                return redirect()->route('verification.pending');
            }

            if ($user->peran === 'pelanggan') {
                $this->cartStorage->syncOnLogin($user->id);
            }

            return $user->peran === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->intended(route('home'));
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    private function issueEmailVerificationCode(User $user): string
    {
        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'kode_verifikasi_email' => Hash::make($code),
            'kode_verifikasi_email_kedaluwarsa_pada' => now()->addMinutes(10),
            'percobaan_verifikasi_email' => 0,
        ])->save();

        return $code;
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Anda telah berhasil keluar.');
    }
}
