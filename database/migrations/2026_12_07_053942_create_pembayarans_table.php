
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pemesanan_id')
                ->unique()
                ->constrained('pemesanans')
                ->cascadeOnDelete();

            $table->string('bank_pengirim')->nullable();
            $table->string('nama_pengirim')->nullable();
            $table->decimal('jumlah_transfer', 12, 2);

            $table->string('bukti_transfer')->nullable();

           $table->enum('status', [
                'belum_dibayar',
                'menunggu_verifikasi',
                'terverifikasi',
                'ditolak',
            ])->default('belum_dibayar');

            $table->text('catatan_admin')->nullable();

            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('tanggal_transfer')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayarans');
    }
};
