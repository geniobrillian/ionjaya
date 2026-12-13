<?php

namespace Tests\Feature;

use App\Models\MonthlyReport;
use App\Services\MonthlyReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class MonthlyReportServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Arsip transaksi bulan masa depan ditolak, supaya tidak lahir
     * arsip kosong ber-QR untuk bulan yang belum terjadi.
     */
    public function test_generate_transaksi_bulan_masa_depan_ditolak(): void
    {
        $service = app(MonthlyReportService::class);
        $future = Carbon::now()->addMonth()->format('Y-m');

        try {
            $service->generate($future);
            $this->fail('Generate arsip bulan masa depan seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('belum terjadi', $e->getMessage());
        }

        $this->assertDatabaseMissing('monthly_reports', [
            'report_type' => 'transaksi',
            'period' => $future,
        ]);
    }

    /**
     * Bulan lampau yang kosong transaksinya tetap boleh diarsipkan,
     * hasilnya arsip dengan nol transaksi.
     */
    public function test_generate_transaksi_bulan_lampau_kosong_diterima(): void
    {
        $service = app(MonthlyReportService::class);
        $past = Carbon::now()->subMonths(2)->format('Y-m');

        $report = $service->generate($past);

        $this->assertSame(0, $report->total_transactions);
        $this->assertDatabaseHas('monthly_reports', [
            'report_type' => 'transaksi',
            'period' => $past,
        ]);
    }

    /**
     * Bulan berjalan tetap boleh diarsipkan.
     */
    public function test_generate_transaksi_bulan_berjalan_diterima(): void
    {
        $service = app(MonthlyReportService::class);

        $report = $service->generate(MonthlyReportService::currentMonth());

        $this->assertInstanceOf(MonthlyReport::class, $report);
        $this->assertSame(MonthlyReportService::currentMonth(), $report->period);
    }
}
