<?php

namespace App\Console\Commands;

use App\Models\MonthlyReport;
use App\Services\MonthlyReportService;
use Illuminate\Console\Command;
use InvalidArgumentException;

class GenerateMonthlyReport extends Command
{
    /**
     * @var string
     */
    protected $signature = 'reports:generate-monthly
        {period? : Periode YYYY-MM, contoh: 2026-11 (tanpa periode: arsip tiga laporan bulan lalu, jalur scheduler tanggal 1)}
        {--snapshot : Generate arsip snapshot Stok & Persediaan (hanya bulan berjalan)}';

    /**
     * @var string
     */
    protected $description = 'Generate arsip laporan bulanan (tiga laporan bulan lalu untuk scheduler, transaksi satu bulan, atau snapshot stok & persediaan dengan --snapshot)';

    public function handle(MonthlyReportService $service): int
    {
        if ($this->option('snapshot')) {
            return $this->generateSnapshots($service);
        }

        // Periode disebut eksplisit: arsip transaksi bulan itu saja.
        // Transaksi adalah riwayat, jadi bulan yang sudah lewat boleh
        // diarsipkan kapan pun.
        if ($this->argument('period')) {
            try {
                $this->generateTransaksi($service, $this->argument('period'));
            } catch (InvalidArgumentException $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }

            return self::SUCCESS;
        }

        // Tanpa periode: jalur scheduler tanggal 1. Arsipkan ketiga
        // laporan untuk bulan yang baru berakhir. Snapshot Stok dan
        // Persediaan hanya lahir tepat tanggal 1 (pengaman di service);
        // di luar tanggal 1 keduanya dilewati dengan pesan penjelasan,
        // supaya tidak ada arsip berlabel bulan lalu berisi kondisi
        // hari ini.
        $period = MonthlyReportService::previousMonth();

        $this->generateTransaksi($service, $period);

        foreach (['stok' => 'Stok', 'persediaan' => 'Persediaan'] as $type => $label) {
            try {
                $report = $type === 'stok'
                    ? $service->generateStok($period, fromScheduler: true)
                    : $service->generatePersediaan($period, fromScheduler: true);

                $this->info('Arsip snapshot ' . $label . ' ' . $period . ' (' . MonthlyReportService::periodLabel($period) . ') berhasil dibuat.');
                $this->printSnapshotSummary($type, $report);
            } catch (InvalidArgumentException $e) {
                $this->warn('Arsip snapshot ' . $label . ' ' . $period . ' dilewati. ' . $e->getMessage());
            }
        }

        return self::SUCCESS;
    }

    private function generateTransaksi(MonthlyReportService $service, string $period): void
    {
        $report = $service->generate($period);

        $this->info('Arsip laporan transaksi ' . $period . ' (' . MonthlyReportService::periodLabel($period) . ') berhasil dibuat.');
        $this->line('Transaksi: ' . $report->total_transactions . ' | Penjualan: Rp ' . number_format($report->total_penjualan, 0, ',', '.') . ' | Pembelian: Rp ' . number_format($report->total_pembelian, 0, ',', '.'));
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

        $this->info('Arsip snapshot Stok ' . $period . ' (' . $label . ') berhasil dibuat.');
        $this->printSnapshotSummary('stok', $stok);

        $this->info('Arsip snapshot Persediaan ' . $period . ' (' . $label . ') berhasil dibuat.');
        $this->printSnapshotSummary('persediaan', $persediaan);

        return self::SUCCESS;
    }

    private function printSnapshotSummary(string $type, MonthlyReport $report): void
    {
        $summary = $report->data['summary'] ?? [];

        if ($type === 'stok') {
            $this->line('Jenis barang: ' . ($summary['total_items'] ?? 0)
                . ' | Nilai stok: Rp ' . number_format($summary['total_value'] ?? 0, 0, ',', '.')
                . ' | Habis: ' . ($summary['habis'] ?? 0)
                . ' | Menipis: ' . ($summary['menipis'] ?? 0));
        } else {
            $this->line('Fast: ' . ($summary['fast'] ?? 0)
                . ' | Slow: ' . ($summary['slow'] ?? 0)
                . ' | Non: ' . ($summary['non'] ?? 0)
                . ' | Belum dianalisis: ' . ($summary['belum'] ?? 0));
        }

        $this->line('Kode verifikasi: ' . $report->verification_code . ' | Halaman verifikasi: /verifikasi-laporan/' . $report->verification_code);
    }
}
