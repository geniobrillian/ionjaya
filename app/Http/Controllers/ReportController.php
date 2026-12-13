<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\MonthlyReport;
use App\Models\Transaction;
use App\Services\MonthlyReportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Menampilkan halaman laporan dengan 3 jenis laporan:
     * 1. Laporan Stok / Persediaan Barang
     * 2. Laporan Riwayat Transaksi (Penjualan / Pembelian)
     * 3. Laporan Hasil Analisis FSN & ROP
     */
    public function index(Request $request): View
    {
        $reportType = $request->query('type', 'stok');
        if (! in_array($reportType, ['stok', 'transaksi', 'fsn'])) {
            $reportType = 'stok';
        }

        // Variabel untuk tipe transaksi
        $startDateStr = $request->query('start_date', Carbon::now()->subDays(30)->toDateString());
        $endDateStr = $request->query('end_date', Carbon::now()->toDateString());
        $transactionType = $request->query('transaction_type', 'all');

        $reportData = [];
        $totalAmount = 0;
        $totalPenjualan = 0;
        $totalPembelian = 0;

        if ($reportType === 'stok') {
            $reportData = Item::with('suppliers')->orderBy('item_name')->get();
        } elseif ($reportType === 'transaksi') {
            $query = Transaction::with(['user', 'details.item'])
                ->whereBetween('date', [$startDateStr, $endDateStr])
                ->orderBy('date', 'desc')
                ->orderBy('id', 'desc');

            if (in_array($transactionType, ['penjualan', 'pembelian'])) {
                $query->where('transaction_type', $transactionType);
            }

            $reportData = $query->get();
            $totalAmount = $reportData->sum('total');
            // Total dipisah per jenis agar filter "Semua" tidak menjumlahkan
            // uang masuk (penjualan) dan uang keluar (pembelian) jadi satu angka.
            $totalPenjualan = $reportData->where('transaction_type', 'penjualan')->sum('total');
            $totalPembelian = $reportData->where('transaction_type', 'pembelian')->sum('total');
        } elseif ($reportType === 'fsn') {
            $reportData = Item::with('suppliers')
                ->orderByRaw("CASE WHEN fsn_category = 'F' THEN 1 WHEN fsn_category = 'S' THEN 2 WHEN fsn_category = 'N' THEN 3 ELSE 4 END")
                ->orderBy('item_name')
                ->get();
        }

        // Laporan bulanan resmi (QR ttd digital): periode harus sebulan
        // penuh (tgl 1 s/d tgl terakhir bulan yang sama) dan jenis =
        // semua. QR hanya muncul bila arsip bulan tersebut sudah
        // digenerate, memakai kode verifikasi arsip yang sama supaya
        // cetakan dari halaman ini dan dari arsip terverifikasi ke
        // catatan yang sama. Periode bebas tidak membawa QR.
        $monthlyArchive = null;
        if ($reportType === 'transaksi' && $transactionType === 'all') {
            $start = Carbon::parse($startDateStr);
            $end = Carbon::parse($endDateStr);
            $isFullMonth = $start->day === 1
                && $start->year === $end->year
                && $start->month === $end->month
                && $end->day === $end->daysInMonth;
            if ($isFullMonth) {
                $monthlyArchive = MonthlyReport::where('report_type', 'transaksi')
                    ->where('period', $start->format('Y-m'))
                    ->first();
                // Arsip lama (sebelum Fase 3) belum punya kode verifikasi.
                if ($monthlyArchive && empty($monthlyArchive->verification_code)) {
                    $monthlyArchive->verification_code = Str::random(32);
                    $monthlyArchive->save();
                }
            }
        }

        return view('reports.index', compact(
            'reportType',
            'reportData',
            'startDateStr',
            'endDateStr',
            'transactionType',
            'totalAmount',
            'totalPenjualan',
            'totalPembelian',
            'monthlyArchive'
        ));
    }

    /**
     * Halaman arsip laporan bulanan: daftar arsip per bulan untuk
     * ketiga jenis laporan (Transaksi, Stok, Persediaan).
     */
    public function archive(): View
    {
        $archivesByType = [];
        foreach (['transaksi', 'stok', 'persediaan'] as $type) {
            $archivesByType[$type] = MonthlyReport::where('report_type', $type)
                ->orderBy('period', 'desc')
                ->get();
        }

        $currentMonthLabel = MonthlyReportService::periodLabel(MonthlyReportService::currentMonth());

        return view('reports.archive', compact('archivesByType', 'currentMonthLabel'));
    }

    /**
     * Generate manual arsip laporan bulanan (dari tombol di halaman arsip).
     * Transaksi boleh memilih bulan karena isinya riwayat. Stok dan
     * Persediaan adalah snapshot kondisi saat ini, jadi periodenya
     * dipaksa bulan berjalan di server dan tidak menerima pilihan
     * bulan dari form (pengaman arsip snapshot).
     */
    public function generate(Request $request): RedirectResponse
    {
        $request->validate([
            'report_type' => ['nullable', 'in:transaksi,stok,persediaan'],
            'period' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ]);

        $type = $request->input('report_type', 'transaksi');
        $service = app(MonthlyReportService::class);

        try {
            if ($type === 'stok') {
                $report = $service->generateStok(MonthlyReportService::currentMonth());
                $detail = ($report->data['summary']['total_items'] ?? 0) . ' jenis barang';
            } elseif ($type === 'persediaan') {
                $report = $service->generatePersediaan(MonthlyReportService::currentMonth());
                $detail = ($report->data['summary']['total_items'] ?? 0) . ' jenis barang';
            } else {
                $request->validate([
                    'period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
                ]);
                $report = $service->generate($request->input('period'));
                $detail = $report->total_transactions . ' transaksi';
            }
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->route('reports.archive')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('reports.archive')
            ->with('success', 'Arsip ' . MonthlyReportService::reportTypeLabel($type) . ' '
                . MonthlyReportService::periodLabel($report->period)
                . ' berhasil dibuat (' . $detail . ').');
    }

    /**
     * Menampilkan satu arsip laporan bulanan (dari snapshot, bukan data live).
     */
    public function show(MonthlyReport $monthlyReport): View
    {

        // Arsip lama (dibuat sebelum Fase 3) belum punya kode verifikasi:
        // buatkan satu kali di sini supaya QR-nya bisa tampil.
        if (empty($monthlyReport->verification_code)) {
            $monthlyReport->verification_code = Str::random(32);
            $monthlyReport->save();
        }

        return view('reports.archive-show', ['report' => $monthlyReport]);
    }

    /**
     * Halaman verifikasi keaslian laporan (Fase 3, publik tanpa login).
     * Dibuka dengan memindai QR di bawah laporan bulanan arsip.
     */
    public function verify(string $code): View|Response
    {
        $report = MonthlyReport::where('verification_code', $code)->first();

        if ($report === null) {
            return response()->view('reports.verify-not-found', ['code' => $code], 404);
        }

        return view('reports.verify', ['report' => $report]);
    }
}
