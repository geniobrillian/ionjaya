<?php

namespace App\Services;

use App\Models\Item;
use App\Models\MonthlyReport;
use App\Models\Transaction;
use Carbon\Carbon;
use InvalidArgumentException;

class MonthlyReportService
{
    /**
     * Generate (atau generate ulang) arsip laporan transaksi untuk satu bulan.
     * Periode format YYYY-MM. Kalau arsip bulan itu sudah ada, isinya diganti
     * dengan hasil generate terbaru.
     */
    public function generate(string $period): MonthlyReport
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw new InvalidArgumentException('Periode harus format YYYY-MM, contoh: 2026-11.');
        }

        // Bulan yang belum terjadi tidak boleh diarsipkan: hasilnya
        // pasti arsip kosong ber-QR untuk bulan masa depan. Bulan
        // berjalan dan bulan lampau tetap boleh, termasuk bulan
        // lampau yang memang kosong transaksinya. Perbandingan
        // string YYYY-MM aman karena urut leksikografis sama
        // dengan urut kronologis.
        if ($period > self::currentMonth()) {
            throw new InvalidArgumentException(
                'Arsip bulan ' . self::periodLabel($period)
                . ' tidak dapat dibuat karena bulan tersebut belum terjadi. '
                . 'Arsip transaksi hanya bisa dibuat untuk bulan berjalan ('
                . self::periodLabel(self::currentMonth()) . ') atau bulan yang sudah lewat.'
            );
        }

        $start = Carbon::createFromFormat('Y-m', $period)->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m', $period)->endOfMonth()->toDateString();

        $transactions = Transaction::with(['user', 'details.item'])
            ->whereBetween('date', [$start, $end])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $snapshot = $transactions->map(function (Transaction $tx) {
            return [
                'no_nota' => ($tx->transaction_type === 'penjualan' ? 'TRX' : 'BELI') . '-' . str_pad($tx->id, 5, '0', STR_PAD_LEFT),
                'date' => $tx->date?->toDateString(),
                'time' => $tx->time ? Carbon::parse($tx->time)->format('H:i') : null,
                'type' => $tx->transaction_type,
                'kasir' => $tx->user->name ?? 'Kasir',
                'items' => $tx->details->map(fn ($d) => ($d->item->item_name ?? 'Item') . ' (' . $d->quantity . ')')->join(', '),
                'total' => (float) $tx->total,
            ];
        })->values()->all();

        $report = MonthlyReport::updateOrCreate(
            ['report_type' => 'transaksi', 'period' => $period],
            [
                'data' => $snapshot,
                'total_penjualan' => $transactions->where('transaction_type', 'penjualan')->sum('total'),
                'total_pembelian' => $transactions->where('transaction_type', 'pembelian')->sum('total'),
                'total_transactions' => $transactions->count(),
            ]
        );

        // Generate ulang selalu mencap waktu, walau isinya kebetulan
        // sama persis dengan sebelumnya (kalau tidak, updated_at tidak
        // bergerak dan terlihat seperti generate-nya gagal).
        $report->touch();

        return $report;
    }

    /**
     * Generate arsip snapshot Laporan Stok Barang untuk satu bulan.
     * Isinya potret kondisi stok saat generate dijalankan (kode, nama,
     * kategori, harga, stok, batas pesan, status), disimpan sebagai
     * ringkasan + baris di kolom data. Berbeda dengan transaksi yang
     * berupa riwayat, snapshot tidak bisa dibuat untuk bulan yang
     * sudah lewat (lihat assertSnapshotPeriod).
     */
    public function generateStok(string $period, bool $fromScheduler = false): MonthlyReport
    {
        $this->assertSnapshotPeriod($period, $fromScheduler);

        $items = Item::orderBy('item_name')->get();

        $rows = $items->map(fn (Item $item) => [
            'code' => $item->item_code,
            'name' => $item->item_name,
            'category' => $item->fsn_category,
            'purchase_price' => (float) $item->purchase_price,
            'selling_price' => (float) $item->selling_price,
            'stock' => (int) $item->stock,
            'order_threshold' => $item->order_threshold,
            'status' => $item->stock_status,
        ])->values()->all();

        $summary = [
            'total_items' => $items->count(),
            'total_units' => (int) $items->sum('stock'),
            'total_value' => (float) $items->sum(fn (Item $item) => $item->stock * (float) $item->purchase_price),
            'habis' => $items->filter(fn (Item $item) => $item->stock_status === 'habis')->count(),
            'menipis' => $items->filter(fn (Item $item) => $item->stock_status === 'menipis')->count(),
            'aman' => $items->filter(fn (Item $item) => $item->stock_status === 'aman')->count(),
            'belum' => $items->filter(fn (Item $item) => $item->stock_status === 'belum')->count(),
        ];

        $report = MonthlyReport::updateOrCreate(
            ['report_type' => 'stok', 'period' => $period],
            ['data' => ['summary' => $summary, 'rows' => $rows]]
        );

        $report->touch();

        return $report;
    }

    /**
     * Generate arsip snapshot Laporan Persediaan untuk satu bulan.
     * Isinya potret hasil analisis FSN & ROP yang terakhir diterapkan
     * (pergerakan, lead time, safety stock, ROP, batas pesan), disimpan
     * sebagai ringkasan + baris di kolom data.
     */
    public function generatePersediaan(string $period, bool $fromScheduler = false): MonthlyReport
    {
        $this->assertSnapshotPeriod($period, $fromScheduler);

        $items = Item::with('suppliers')
            ->orderByRaw("CASE WHEN fsn_category = 'F' THEN 1 WHEN fsn_category = 'S' THEN 2 WHEN fsn_category = 'N' THEN 3 ELSE 4 END")
            ->orderBy('item_name')
            ->get();

        $rows = $items->map(fn (Item $item) => [
            'code' => $item->item_code,
            'name' => $item->item_name,
            'supplier' => $item->primarySupplier->supplier_name ?? null,
            'category' => $item->fsn_category,
            'lead_time' => (int) ($item->primarySupplier->lead_time ?? 1),
            'safety_stock' => $item->safety_stock !== null ? (int) $item->safety_stock : null,
            'rop' => $item->rop !== null ? (int) $item->rop : null,
            'order_threshold' => $item->order_threshold,
        ])->values()->all();

        $summary = [
            'total_items' => $items->count(),
            'fast' => $items->where('fsn_category', 'F')->count(),
            'slow' => $items->where('fsn_category', 'S')->count(),
            'non' => $items->where('fsn_category', 'N')->count(),
            'belum' => $items->whereNull('fsn_category')->count(),
        ];

        $report = MonthlyReport::updateOrCreate(
            ['report_type' => 'persediaan', 'period' => $period],
            ['data' => ['summary' => $summary, 'rows' => $rows]]
        );

        $report->touch();

        return $report;
    }

    /**
     * Pengaman arsip snapshot (Stok & Persediaan). Snapshot adalah potret
     * kondisi saat ini, jadi hanya boleh dibuat untuk bulan berjalan.
     * Satu-satunya pengecualian: scheduler tepat tanggal 1 mengarsipkan
     * bulan yang baru berakhir, saat kondisinya masih kondisi akhir
     * bulan itu. Lewat dari tanggal 1, arsip snapshot bulan lalu tidak
     * bisa dibuat atau di-generate ulang, termasuk lewat perintah
     * manual, supaya isi yang diverifikasi QR tidak berubah belakangan
     * dan tidak ada arsip berlabel bulan lalu berisi kondisi hari ini.
     */
    private function assertSnapshotPeriod(string $period, bool $fromScheduler): void
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw new InvalidArgumentException('Periode harus format YYYY-MM, contoh: 2026-11.');
        }

        if ($period === self::currentMonth()) {
            return;
        }

        if ($fromScheduler && $period === self::previousMonth() && Carbon::now()->day === 1) {
            return;
        }

        if ($period === self::previousMonth()) {
            throw new InvalidArgumentException(
                'Arsip snapshot Stok/Persediaan bulan '
                . self::periodLabel($period)
                . ' hanya lahir tepat tanggal 1 lewat scheduler, saat kondisinya masih kondisi akhir bulan itu. '
                . 'Sekarang sudah tanggal ' . Carbon::now()->day . ', jadi arsip bulan lalu terkunci dan tidak bisa dibuat belakangan.'
            );
        }

        throw new InvalidArgumentException(
            'Arsip snapshot Stok/Persediaan hanya bisa dibuat untuk bulan berjalan ('
            . self::periodLabel(self::currentMonth()) . '). Kondisi bulan '
            . self::periodLabel($period)
            . ' tidak dapat direkonstruksi, dan arsip bulan yang sudah lewat terkunci.'
        );
    }

    /** Label periode dalam Bahasa Indonesia, contoh: "November 2026". */
    public static function periodLabel(string $period): string
    {
        return Carbon::createFromFormat('Y-m', $period)->translatedFormat('F Y');
    }

    /** Periode bulan ini, format YYYY-MM. */
    public static function currentMonth(): string
    {
        return Carbon::now()->format('Y-m');
    }

    /** Periode bulan lalu, format YYYY-MM. */
    public static function previousMonth(): string
    {
        return Carbon::now()->subMonth()->format('Y-m');
    }

    /** Nama tampilan jenis laporan arsip. */
    public static function reportTypeLabel(string $reportType): string
    {
        return match ($reportType) {
            'stok' => 'Laporan Stok Barang',
            'persediaan' => 'Laporan Persediaan',
            default => 'Laporan Riwayat Transaksi Penjualan & Pembelian',
        };
    }
}
