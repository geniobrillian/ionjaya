<?php

namespace App\Services;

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

        return MonthlyReport::updateOrCreate(
            ['report_type' => 'transaksi', 'period' => $period],
            [
                'data' => $snapshot,
                'total_penjualan' => $transactions->where('transaction_type', 'penjualan')->sum('total'),
                'total_pembelian' => $transactions->where('transaction_type', 'pembelian')->sum('total'),
                'total_transactions' => $transactions->count(),
            ]
        );
    }

    /** Label periode dalam Bahasa Indonesia, contoh: "November 2026". */
    public static function periodLabel(string $period): string
    {
        return Carbon::createFromFormat('Y-m', $period)->translatedFormat('F Y');
    }

    /** Periode bulan lalu, format YYYY-MM. */
    public static function previousMonth(): string
    {
        return Carbon::now()->subMonth()->format('Y-m');
    }
}
