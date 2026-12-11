<?php

namespace App\Console\Commands;

use App\Services\MonthlyReportService;
use Illuminate\Console\Command;
use InvalidArgumentException;

class GenerateMonthlyReport extends Command
{
    /**
     * @var string
     */
    protected $signature = 'reports:generate-monthly
        {period? : Periode YYYY-MM, contoh: 2026-11 (default: bulan lalu untuk transaksi, bulan ini untuk snapshot)}
        {--snapshot : Generate arsip snapshot Stok & Persediaan (hanya bulan berjalan)}';

    /**
     * @var string
     */
    protected $description = 'Generate arsip laporan bulanan (transaksi, atau snapshot stok & persediaan dengan --snapshot)';

    public function handle(MonthlyReportService $service): int
    {
        if ($this->option('snapshot')) {
            return $this->generateSnapshots($service);
        }

        $period = $this->argument('period') ?: MonthlyReportService::previousMonth();

        $report = $service->generate($period);

        $this->info('Arsip laporan transaksi ' . $period . ' (' . MonthlyReportService::periodLabel($period) . ') berhasil dibuat.');
        $this->line('Transaksi: ' . $report->total_transactions . ' | Penjualan: Rp ' . number_format($report->total_penjualan, 0, ',', '.') . ' | Pembelian: Rp ' . number_format($report->total_pembelian, 0, ',', '.'));

        return self::SUCCESS;
    }

    /**
     * Arsip snapshot Stok & Persediaan. Snapshot adalah potret kondisi
     * saat ini, jadi periodenya hanya bulan berjalan; periode bulan
     * lalu ditolak oleh pengaman di service.
     */
    private function generateSnapshots(MonthlyReportService $service): int
    {
        $period = $this->argument('period') ?: MonthlyReportService::currentMonth();

        try {
            $stok = $service->generateStok($period);
            $persediaan = $service->generatePersediaan($period);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $label = MonthlyReportService::periodLabel($period);
        $stokSummary = $stok->data['summary'] ?? [];
        $persediaanSummary = $persediaan->data['summary'] ?? [];

        $this->info('Arsip snapshot Stok ' . $period . ' (' . $label . ') berhasil dibuat.');
        $this->line('Jenis barang: ' . ($stokSummary['total_items'] ?? 0)
            . ' | Total unit: ' . ($stokSummary['total_units'] ?? 0)
            . ' | Nilai stok: Rp ' . number_format($stokSummary['total_value'] ?? 0, 0, ',', '.')
            . ' | Habis: ' . ($stokSummary['habis'] ?? 0)
            . ' | Menipis: ' . ($stokSummary['menipis'] ?? 0));
        $this->line('Kode verifikasi: ' . $stok->verification_code . ' | Halaman verifikasi: /verifikasi-laporan/' . $stok->verification_code);

        $this->info('Arsip snapshot Persediaan ' . $period . ' (' . $label . ') berhasil dibuat.');
        $this->line('Fast: ' . ($persediaanSummary['fast'] ?? 0)
            . ' | Slow: ' . ($persediaanSummary['slow'] ?? 0)
            . ' | Non: ' . ($persediaanSummary['non'] ?? 0)
            . ' | Belum dianalisis: ' . ($persediaanSummary['belum'] ?? 0));
        $this->line('Kode verifikasi: ' . $persediaan->verification_code . ' | Halaman verifikasi: /verifikasi-laporan/' . $persediaan->verification_code);

        return self::SUCCESS;
    }
}
