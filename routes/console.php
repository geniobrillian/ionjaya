<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-generate arsip laporan bulanan (revisi penguji):
// tiap tanggal 1 pukul 00.05 WIB, sistem membuat arsip bulan sebelumnya
// untuk ketiga laporan sekaligus (Transaksi, Stok, Persediaan) secara
// otomatis. Snapshot Stok dan Persediaan hanya lahir tepat tanggal 1,
// saat kondisinya masih kondisi akhir bulan sebelumnya.
//
// Agar jadwal ini benar-benar terpicu, server harus menjalankan
// `php artisan schedule:run` tiap menit. Di hosting cPanel itu diatur
// lewat Cron Jobs. Di Azure (sebelum migrasi) belum ada pemicu otomatis,
// jadi command dijalankan manual bila perlu; kode jadwalnya sendiri
// tidak bergantung pada hosting dan siap pakai setelah migrasi.
Schedule::command('reports:generate-monthly')
    ->monthlyOn(1, '00:05')
    ->timezone('Asia/Jakarta');
