<?php

namespace App\Console\Commands;

use App\Services\MonthlyReportService;
use Illuminate\Console\Command;

class GenerateMonthlyReport extends Command
{
    /**
     * @var string
     */
    protected $signature = 'reports:generate-monthly {period? : Periode YYYY-MM, contoh: 2026-11 (default: bulan lalu)}';

    /**
     * @var string
     */
    protected $description = 'Generate arsip laporan transaksi bulanan untuk satu bulan';

    public function handle(MonthlyReportService $service): int
    {
        $period = $this->argument('period') ?: MonthlyReportService::previousMonth();

        $report = $service->generate($period);

        $this->info('Arsip laporan transaksi ' . $period . ' (' . MonthlyReportService::periodLabel($period) . ') berhasil dibuat.');
        $this->line('Transaksi: ' . $report->total_transactions . ' | Penjualan: Rp ' . number_format($report->total_penjualan, 0, ',', '.') . ' | Pembelian: Rp ' . number_format($report->total_pembelian, 0, ',', '.'));

        return self::SUCCESS;
    }
}
