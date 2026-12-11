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
                <td>Laporan Riwayat Transaksi Penjualan &amp; Pembelian</td>
            </tr>
            <tr>
                <td>Periode</td>
                <td>{{ \App\Services\MonthlyReportService::periodLabel($report->period) }}</td>
            </tr>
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
