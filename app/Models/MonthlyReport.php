<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MonthlyReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_type',
        'period',
        'verification_code',
        'data',
        'total_penjualan',
        'total_pembelian',
        'total_transactions',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'total_penjualan' => 'decimal:2',
            'total_pembelian' => 'decimal:2',
            'total_transactions' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Kode verifikasi dibuat sekali saat arsip pertama kali dibuat.
        // Saat arsip di-generate ulang (update), kodenya tidak berubah
        // supaya QR yang sudah tercetak tetap valid.
        static::creating(function (MonthlyReport $report) {
            if (empty($report->verification_code)) {
                $report->verification_code = Str::random(32);
            }
        });
    }
}
