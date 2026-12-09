<?php

namespace Tests\Feature;

use App\Mail\EmailVerificationCode;
use App\Mail\RegistrationRejected;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\PendingMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class RegistrationVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_requires_email_otp_before_email_is_verified(): void
    {
        Mail::fake();
        Storage::fake('local');

        $this->post(route('register.submit'), [
            'name' => 'Pelanggan Baru',
            'email' => 'customer@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'ktp_path' => UploadedFile::fake()->image('ktp.jpg'),
        ])->assertRedirect(route('verification.email.form', ['email' => 'customer@example.com']));

        $user = User::where('email', 'customer@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull($user->kode_verifikasi_email);
        $this->assertTrue(Storage::disk('local')->exists($user->berkas_ktp));
        $this->assertGuest();

        $code = null;
        Mail::assertSent(EmailVerificationCode::class, function (EmailVerificationCode $mail) use (&$code) {
            $code = $mail->code;

            return $mail->hasTo('customer@example.com');
        });
        $this->assertTrue(Hash::check($code, $user->kode_verifikasi_email));
        $this->assertFalse(Hash::check('000000', $user->kode_verifikasi_email));

        $this->post(route('verification.email.verify'), [
            'email' => 'customer@example.com',
            'code' => '000000',
        ])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->email_verified_at);

        $this->post(route('verification.email.verify'), [
            'email' => 'customer@example.com',
            'code' => $code,
        ])->assertRedirect(route('verification.pending'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNull($user->fresh()->kode_verifikasi_email);
        $this->post(route('login.submit'), [
            'email' => 'customer@example.com',
            'password' => 'Password123!',
        ])->assertRedirect(route('verification.pending'));
        $this->assertGuest();
    }

    public function test_duplicate_email_requires_otp_then_shows_admin_review_wait_page(): void
    {
        Mail::fake();
        Storage::fake('local');
        $user = User::create([
            'nama' => 'Akun Terdaftar',
            'email' => 'duplicate@example.com',
            'kata_sandi' => 'OriginalPassword123!',
            'peran' => 'pelanggan',
            'status_verifikasi' => 'terverifikasi',
            'email_verified_at' => now(),
        ]);

        $this->post(route('register.submit'), [
            'name' => 'Pengajuan Ulang',
            'email' => 'duplicate@example.com',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
            'ktp_path' => UploadedFile::fake()->image('ktp-baru.jpg'),
        ])->assertRedirect(route('verification.email.form', ['email' => 'duplicate@example.com']));

        $user->refresh();
        $this->assertSame('Akun Terdaftar', $user->nama);
        $this->assertSame('terverifikasi', $user->status_verifikasi);
        $this->assertNull($user->berkas_ktp);

        $this->post(route('verification.email.resend'), [
            'email' => 'duplicate@example.com',
        ])->assertRedirect();
        Mail::assertSent(EmailVerificationCode::class, 2);
        $code = Mail::sent(EmailVerificationCode::class)->last()->code;

        $this->post(route('verification.email.verify'), [
            'email' => 'duplicate@example.com',
            'code' => $code,
        ])->assertRedirect(route('verification.pending'));

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('Pengajuan Ulang', $user->nama);
        $this->assertSame('menunggu', $user->status_verifikasi);
        $this->assertTrue(Hash::check('NewPassword123!', $user->kata_sandi));
        $this->assertTrue(Storage::disk('local')->exists($user->berkas_ktp));
        $this->get(route('verification.pending'))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi Admin');
    }

    public function test_login_for_an_unverified_existing_account_sends_a_new_code(): void
    {
        Mail::fake();
        $user = User::create([
            'nama' => 'Pengguna Lama',
            'email' => 'legacy@example.com',
            'kata_sandi' => 'Password123!',
            'peran' => 'pelanggan',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->post(route('login.submit'), [
            'email' => 'legacy@example.com',
            'password' => 'Password123!',
        ])->assertRedirect(route('verification.email.form', ['email' => 'legacy@example.com']));

        Mail::assertSent(EmailVerificationCode::class, fn (EmailVerificationCode $mail) => $mail->hasTo('legacy@example.com'));
        $this->assertNotNull($user->fresh()->kode_verifikasi_email);
        $this->assertGuest();
    }

    public function test_local_log_mailer_explains_where_to_find_the_otp(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        config(['mail.default' => 'log']);

        $this->get(route('verification.email.form'))
            ->assertOk()
            ->assertSee('storage/logs/laravel.log');
    }

    public function test_admin_approval_removes_the_private_ktp_file_and_path(): void
    {
        Mail::fake();
        Storage::fake('local');
        $this->withoutVite();

        $admin = $this->createAdmin();
        $ktpPath = UploadedFile::fake()->image('ktp.jpg')->store('ktp', 'local');
        $user = User::create([
            'nama' => 'Pelanggan Terverifikasi',
            'email' => 'verified@example.com',
            'kata_sandi' => 'Password123!',
            'peran' => 'pelanggan',
            'status_verifikasi' => 'menunggu',
            'email_verified_at' => now(),
            'berkas_ktp' => $ktpPath,
        ]);
        User::create([
            'nama' => 'Menunggu OTP',
            'email' => 'waiting@example.com',
            'kata_sandi' => 'Password123!',
            'peran' => 'pelanggan',
            'status_verifikasi' => 'menunggu',
            'berkas_ktp' => UploadedFile::fake()->image('ktp-belum-otp.jpg')->store('ktp', 'local'),
        ]);
        User::create([
            'nama' => 'Email Lama Dikosongkan',
            'email' => null,
            'kata_sandi' => 'Password123!',
            'peran' => 'pelanggan',
            'status_verifikasi' => 'menunggu',
            'berkas_ktp' => UploadedFile::fake()->image('ktp-email-kosong.jpg')->store('ktp', 'local'),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.ktp.index'))
            ->assertOk()
            ->assertSee('Pelanggan Terverifikasi')
            ->assertSee('1 pendaftaran menunggu konfirmasi email')
            ->assertDontSee('Menunggu OTP');
        $this->get(route('admin.ktp.photo', $user))->assertOk();

        $this->post(route('admin.ktp.approve', $user))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status_verifikasi' => 'terverifikasi',
            'berkas_ktp' => null,
        ]);
        $this->assertFalse(Storage::disk('local')->exists($ktpPath));
    }

    public function test_admin_rejection_emails_user_deletes_account_and_allows_reregistration(): void
    {
        Mail::fake();
        Storage::fake('local');

        $admin = $this->createAdmin();
        $ktpPath = UploadedFile::fake()->image('ktp.jpg')->store('ktp', 'local');
        $user = User::create([
            'nama' => 'Pelanggan Ditolak',
            'email' => 'retry@example.com',
            'kata_sandi' => 'Password123!',
            'peran' => 'pelanggan',
            'status_verifikasi' => 'menunggu',
            'email_verified_at' => now(),
            'berkas_ktp' => $ktpPath,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.ktp.reject', $user), ['alasan_penolakan' => 'Foto KTP tidak terbaca.'])
            ->assertRedirect();

        Mail::assertSent(RegistrationRejected::class, fn (RegistrationRejected $mail) => $mail->hasTo('retry@example.com'));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertFalse(Storage::disk('local')->exists($ktpPath));

        Auth::logout();
        $this->post(route('register.submit'), [
            'name' => 'Pelanggan Mendaftar Ulang',
            'email' => 'retry@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'ktp_path' => UploadedFile::fake()->image('ktp-baru.jpg'),
        ])->assertRedirect(route('verification.email.form', ['email' => 'retry@example.com']));

        $this->assertDatabaseHas('users', [
            'email' => 'retry@example.com',
            'email_verified_at' => null,
        ]);
    }

    public function test_admin_rejection_keeps_registration_when_rejection_email_fails(): void
    {
        Storage::fake('local');

        $admin = $this->createAdmin();
        $ktpPath = UploadedFile::fake()->image('ktp.jpg')->store('ktp', 'local');
        $user = User::create([
            'nama' => 'Pelanggan Menunggu',
            'email' => 'mail-failure@example.com',
            'kata_sandi' => 'Password123!',
            'peran' => 'pelanggan',
            'status_verifikasi' => 'menunggu',
            'email_verified_at' => now(),
            'berkas_ktp' => $ktpPath,
        ]);

        $pendingMail = \Mockery::mock(PendingMail::class);
        $pendingMail->shouldReceive('send')
            ->once()
            ->with(\Mockery::type(RegistrationRejected::class))
            ->andThrow(new TransportException('SMTP authentication failed'));

        Mail::shouldReceive('to')
            ->once()
            ->with($user->email)
            ->andReturn($pendingMail);
        Log::shouldReceive('error')
            ->once()
            ->with('Gagal mengirim email penolakan pendaftaran.', \Mockery::on(
                fn (array $context) => $context['user_id'] === $user->id
                    && $context['exception'] instanceof TransportException
            ));

        $this->actingAs($admin)
            ->post(route('admin.ktp.reject', $user), ['alasan_penolakan' => 'Foto KTP tidak terbaca.'])
            ->assertRedirect()
            ->assertSessionHas(
                'error',
                'Email penolakan gagal dikirim. Pendaftaran belum dihapus; periksa konfigurasi SMTP lalu coba lagi.'
            );

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status_verifikasi' => 'menunggu',
            'berkas_ktp' => $ktpPath,
        ]);
        Storage::disk('local')->assertExists($ktpPath);
    }

    private function createAdmin(): User
    {
        return User::create([
            'nama' => 'Admin',
            'email' => 'admin@example.com',
            'kata_sandi' => 'AdminPassword123!',
            'peran' => 'admin',
            'status_verifikasi' => 'terverifikasi',
        ]);
    }
}
