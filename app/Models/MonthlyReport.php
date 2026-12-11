<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_type',
        'period',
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
}
