<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Laporan | UD Ion Jaya Motor</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; background: #f3f4f6; color: #111827; margin: 0; padding: 24px; }
        .card { max-width: 560px; margin: 40px auto; background: #fff; border-radius: 12px; border: 1px solid #e5e7eb; padding: 32px 28px; text-align: center; box-shadow: 0 4px 16px rgba(0,0,0,.06); }
        .badge { display: inline-block; background: #15803d; color: #fff; font-weight: bold; font-size: 14px; padding: 8px 18px; border-radius: 999px; letter-spacing: 1px; }
        h1 { font-size: 20px; margin: 18px 0 4px; }
        .shop { color: #6b7280; font-size: 13px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; text-align: left; font-size: 14px; }
        td { padding: 8px 4px; border-bottom: 1px solid #e5e7eb; }
        td:first-child { color: #6b7280; width: 45%; }
        td:last-child { font-weight: bold; }
        .code { font-family: monospace; font-size: 12px; color: #6b7280; word-break: break-all; margin-top: 16px; }
        .note { font-size: 12px; color: #6b7280; margin-top: 8px; }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">TERVERIFIKASI</span>
        <h1>Laporan Ini Asli</h1>
        <p class="shop">UD Ion Jaya Motor &bull; Sumbermulyo, Jogoroto, Jombang, Jawa Timur</p>
        <p style="font-size:14px;">Laporan bulanan berikut tercatat di sistem dan keasliannya terverifikasi.</p>
        <table>
            <tr>
                <td>Jenis Laporan</td>
                <td>{{ \App\Services\MonthlyReportService::reportTypeLabel($report->report_type) }}</td>
            </tr>
            <tr>
                <td>Periode</td>
                <td>{{ \App\Services\MonthlyReportService::periodLabel($report->period) }}</td>
            </tr>
            @if ($report->report_type === 'stok')
                @php $summary = $report->data['summary'] ?? []; @endphp
                <tr>
                    <td>Jumlah Jenis Barang</td>
                    <td>{{ $summary['total_items'] ?? 0 }} jenis</td>
                </tr>
                <tr>
                    <td>Total Unit Stok</td>
                    <td>{{ number_format($summary['total_units'] ?? 0, 0, ',', '.') }} unit</td>
                </tr>
                <tr>
                    <td>Total Nilai Stok</td>
                    <td>Rp {{ number_format($summary['total_value'] ?? 0, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td>Barang Habis</td>
                    <td>{{ $summary['habis'] ?? 0 }} jenis</td>
                </tr>
                <tr>
                    <td>Barang Menipis</td>
                    <td>{{ $summary['menipis'] ?? 0 }} jenis</td>
                </tr>
            @elseif ($report->report_type === 'persediaan')
                @php $summary = $report->data['summary'] ?? []; @endphp
                <tr>
                    <td>Jumlah Jenis Barang</td>
                    <td>{{ $summary['total_items'] ?? 0 }} jenis</td>
                </tr>
                <tr>
                    <td>Cepat (Fast Moving)</td>
                    <td>{{ $summary['fast'] ?? 0 }} jenis</td>
                </tr>
                <tr>
                    <td>Lambat (Slow Moving)</td>
                    <td>{{ $summary['slow'] ?? 0 }} jenis</td>
                </tr>
                <tr>
                    <td>Tidak Bergerak (Non Moving)</td>
                    <td>{{ $summary['non'] ?? 0 }} jenis</td>
                </tr>
                <tr>
                    <td>Belum Dianalisis</td>
                    <td>{{ $summary['belum'] ?? 0 }} jenis</td>
                </tr>
            @else
                <tr>
                    <td>Jumlah Transaksi</td>
                    <td>{{ $report->total_transactions }} transaksi</td>
                </tr>
                <tr>
                    <td>Total Penjualan</td>
                    <td>Rp {{ number_format($report->total_penjualan, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td>Total Pembelian</td>
                    <td>Rp {{ number_format($report->total_pembelian, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr>
                <td>Arsip Dibuat</td>
                <td>{{ $report->updated_at->translatedFormat('d F Y, H:i') }} WIB</td>
            </tr>
        </table>
        <p class="code">Kode verifikasi: {{ $report->verification_code }}</p>
        <p class="note">Halaman ini membuktikan laporan tersebut benar berasal dari sistem UD Ion Jaya Motor.</p>
    </div>
</body>
</html>
