<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE pemesanans
            MODIFY status ENUM(
                'menunggu',
                'disetujui',
                'ditolak',
                'berlangsung',
                'menunggu_pengembalian',
                'menunggu_pemeriksaan',
                'selesai',
                'dibatalkan'
            ) NOT NULL DEFAULT 'menunggu'
        ");
    }

    public function down(): void
    {
        DB::table('pemesanans')
            ->whereIn('status', [
                'menunggu_pengembalian',
                'menunggu_pemeriksaan'
            ])
            ->update(['status' => 'berlangsung']);

        DB::statement("
            ALTER TABLE pemesanans
            MODIFY status ENUM(
                'menunggu',
                'disetujui',
                'ditolak',
                'berlangsung',
                'selesai',
                'dibatalkan'
            ) NOT NULL DEFAULT 'menunggu'
        ");
    }
};