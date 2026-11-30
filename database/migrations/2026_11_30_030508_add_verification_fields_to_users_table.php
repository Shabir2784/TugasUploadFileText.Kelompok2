<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->string('kode_verifikasi_email')->nullable();
            $table->timestamp('kode_verifikasi_email_kedaluwarsa_pada')->nullable();
            $table->unsignedTinyInteger('percobaan_verifikasi_email')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'email_verified_at',
                'kode_verifikasi_email',
                'kode_verifikasi_email_kedaluwarsa_pada',
                'percobaan_verifikasi_email',
            ]);
        });
    }
};
