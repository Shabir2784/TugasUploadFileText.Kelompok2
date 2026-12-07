<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory;

    protected $table = 'users';

    protected $fillable = [
        'nama',
        'email',
        'email_verified_at',
        'kata_sandi',
        'peran',
        'nomor_telepon',
        'foto_profil',
        'berkas_ktp',
        'status_verifikasi',
        'alasan_penolakan',
        'kode_verifikasi_email',
        'kode_verifikasi_email_kedaluwarsa_pada',
        'percobaan_verifikasi_email',
    ];

    protected $hidden = [
        'kata_sandi',
        'kode_verifikasi_email',
    ];

    protected function casts(): array
    {
        return [
            'kata_sandi' => 'hashed',
            'email_verified_at' => 'datetime',
            'kode_verifikasi_email_kedaluwarsa_pada' => 'datetime',
            'percobaan_verifikasi_email' => 'integer',
        ];
    }
    public function pembayaranDiverifikasi()
    {
        return $this->hasMany(
            Pembayaran::class,
            'diverifikasi_oleh'
        );
    }

    public function getAuthPassword(): string
    {
        return $this->kata_sandi;
    }

    public function pemesanans(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'user_id');
    }

    public function notifikasis(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id');
    }

    public function antreanPemesanans(): HasMany
    {
        return $this->hasMany(AntreanPemesanan::class, 'user_id');
    }
}