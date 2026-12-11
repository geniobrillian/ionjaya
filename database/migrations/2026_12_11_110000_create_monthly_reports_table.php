<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Arsip laporan bulanan (Fase 2 revisi semhas).
     * Satu baris = satu laporan untuk satu bulan (report_type + period unik).
     * Kolom data menyimpan snapshot isi laporan (JSON) agar arsip tidak
     * berubah walau data transaksi dihapus atau diubah setelahnya.
     */
    public function up(): void
    {
        Schema::create('monthly_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_type')->default('transaksi');
            $table->string('period', 7); // YYYY-MM, contoh: 2026-11
            $table->json('data'); // snapshot daftar transaksi bulan itu
            $table->decimal('total_penjualan', 15, 2)->default(0);
            $table->decimal('total_pembelian', 15, 2)->default(0);
            $table->unsignedInteger('total_transactions')->default(0);
            $table->timestamps();

            $table->unique(['report_type', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_reports');
    }
};
