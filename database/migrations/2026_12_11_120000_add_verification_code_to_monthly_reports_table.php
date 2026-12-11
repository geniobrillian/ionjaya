<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kode verifikasi unik untuk tanda tangan digital (QR) laporan bulanan (Fase 3).
     * Kodenya dibuat sekali saat arsip pertama kali dibuat dan tidak berubah
     * saat arsip di-generate ulang, supaya QR yang sudah tercetak tetap valid.
     */
    public function up(): void
    {
        Schema::table('monthly_reports', function (Blueprint $table) {
            $table->string('verification_code', 32)->nullable()->unique()->after('period');
        });
    }

    public function down(): void
    {
        Schema::table('monthly_reports', function (Blueprint $table) {
            $table->dropColumn('verification_code');
        });
    }
};
