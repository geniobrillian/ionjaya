@extends('layouts.app')

@section('title', 'Arsip Laporan Transaksi')
@section('page_title', 'Arsip Laporan Transaksi')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 no-print flex flex-col sm:flex-row items-center justify-between gap-4">
        <a href="{{ route('reports.archive') }}" class="text-xs text-blue-600 hover:text-blue-800 font-semibold">&larr; Kembali ke Arsip Bulanan</a>
        <button type="button" onclick="window.print()"
            class="w-full sm:w-auto px-5 py-2 bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold rounded-md shadow-sm transition-colors">
            Cetak Laporan
        </button>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 sm:p-8 print:p-0 print:border-none print:shadow-none">
        <!-- Kop Surat Laporan -->
        <div class="text-center pb-6 mb-6 border-b-2 border-gray-900">
            <img src="{{ asset('images/logo-ion-jaya-motor.png') }}" alt="Logo UD Ion Jaya Motor" class="mx-auto h-16 w-auto mb-2">
            <h1 class="text-xl font-bold uppercase tracking-wider text-gray-900">UD ION JAYA MOTOR</h1>
            <p class="text-xs text-gray-600 mt-1">
                Toko Suku Cadang & Perlengkapan Sepeda Motor &bull; Jombang, Jawa Timur
            </p>
            <div class="mt-4 pt-2 border-t border-gray-300 inline-block px-8">
                <h2 class="text-sm font-extrabold uppercase tracking-wide text-gray-900">
                    LAPORAN RIWAYAT TRANSAKSI PENJUALAN &amp; PEMBELIAN
                </h2>
                <p class="text-[11px] text-gray-500 mt-0.5">
                    Periode: {{ \App\Services\MonthlyReportService::periodLabel($report->period) }}
                    &bull; Arsip dibuat: {{ $report->updated_at->translatedFormat('d F Y, H:i') }} WIB
                </p>
            </div>
        </div>

        <!-- Ringkasan Laporan Bulanan (halaman pertama) -->
        <div class="mb-6 border border-gray-300 rounded-lg p-4 sm:p-5 flex flex-col sm:flex-row items-center gap-6">
            <div class="flex-1 w-full">
                <h3 class="text-sm font-extrabold uppercase tracking-wide text-gray-900 mb-3">Ringkasan Laporan Bulanan</h3>
                <table class="w-full text-sm text-left">
                    <tr>
                        <td class="py-1 text-gray-500 w-40">Periode</td>
                        <td class="py-1 font-bold text-gray-900">{{ \App\Services\MonthlyReportService::periodLabel($report->period) }}</td>
                    </tr>
                    <tr>
                        <td class="py-1 text-gray-500">Jumlah Transaksi</td>
                        <td class="py-1 font-bold text-gray-900">{{ $report->total_transactions }} transaksi</td>
                    </tr>
                    <tr>
                        <td class="py-1 text-gray-500">Total Penjualan</td>
                        <td class="py-1 font-bold text-gray-900">Rp {{ number_format($report->total_penjualan, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="py-1 text-gray-500">Total Pembelian</td>
                        <td class="py-1 font-bold text-gray-900">Rp {{ number_format($report->total_pembelian, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </div>
            <div class="text-center shrink-0">
                @if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(140)->generate(route('reports.verify', $report->verification_code)) !!}
                @endif
                <p class="text-[11px] text-gray-500 mt-2">Pindai kode QR untuk verifikasi keaslian laporan ini.</p>
                <p class="text-[11px] text-gray-500 font-mono">{{ $report->verification_code }}</p>
            </div>
        </div>

        <!-- Tabel transaksi dari snapshot arsip -->
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left text-gray-700 border border-gray-300">
                <thead class="bg-gray-100 text-gray-700 uppercase font-bold border-b border-gray-300">
                    <tr>
                        <th class="py-2.5 px-3 w-10 text-center border-r border-gray-300">No</th>
                        <th class="py-2.5 px-3 w-28 border-r border-gray-300">No Nota</th>
                        <th class="py-2.5 px-3 w-24 border-r border-gray-300">Tanggal &amp; Jam</th>
                        <th class="py-2.5 px-3 w-24 text-center border-r border-gray-300">Jenis</th>
                        <th class="py-2.5 px-3 w-28 border-r border-gray-300">Kasir/Petugas</th>
                        <th class="py-2.5 px-3 border-r border-gray-300">Rincian Barang</th>
                        <th class="py-2.5 px-3 text-right w-36">Total Transaksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300">
                    @forelse ($report->data as $tx)
                        <tr class="hover:bg-gray-50">
                            <td class="py-2 px-3 text-center border-r border-gray-300 font-mono">{{ $loop->iteration }}</td>
                            <td class="py-2 px-3 font-mono font-semibold border-r border-gray-300">{{ $tx['no_nota'] }}</td>
                            <td class="py-2 px-3 border-r border-gray-300">{{ Carbon\Carbon::parse($tx['date'])->translatedFormat('d/m/Y') }}@if ($tx['time'])<span class="text-gray-400 block text-[10px]">{{ $tx['time'] }}</span>@endif</td>
                            <td class="py-2 px-3 text-center uppercase font-bold border-r border-gray-300 {{ $tx['type'] === 'penjualan' ? 'text-blue-700' : 'text-purple-700' }}">{{ $tx['type'] }}</td>
                            <td class="py-2 px-3 border-r border-gray-300">{{ $tx['kasir'] }}</td>
                            <td class="py-2 px-3 text-gray-600 border-r border-gray-300">{{ $tx['items'] }}</td>
                            <td class="py-2 px-3 text-right font-mono font-bold text-gray-900">Rp {{ number_format($tx['total'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-gray-400">Tidak ada transaksi pada bulan ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="bg-gray-100 font-bold border-t-2 border-gray-400 text-gray-900">
                    <tr>
                        <td colspan="6" class="py-3 px-4 text-right uppercase border-r border-gray-300">Total Penjualan:</td>
                        <td class="py-3 px-3 text-right font-mono text-sm">Rp {{ number_format($report->total_penjualan, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="6" class="py-3 px-4 text-right uppercase border-r border-gray-300">Total Pembelian:</td>
                        <td class="py-3 px-3 text-right font-mono text-sm">Rp {{ number_format($report->total_pembelian, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Tanda Tangan Laporan Saat Dicetak -->
        <div class="mt-12 hidden print:grid grid-cols-2 gap-8 text-center text-xs text-gray-800">
            <div>
                <p>Mengetahui,</p>
                <p class="font-bold mt-1">Pemilik UD Ion Jaya Motor</p>
                <div class="h-16"></div>
                <p class="font-bold underline">( .................................................. )</p>
            </div>
            <div>
                <p>Jombang, {{ Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
                <p class="font-bold mt-1">Petugas / Kasir</p>
                <div class="h-16"></div>
                <p class="font-bold underline">{{ Auth::user()->name }}</p>
            </div>
        </div>

        <!-- Tanda Tangan Digital (QR) - hanya laporan bulanan arsip -->
        <div class="mt-10 flex flex-col items-center text-center">
            <p class="text-xs font-bold text-gray-900 uppercase tracking-wide">Tanda Tangan Digital</p>
            @if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))
                <div class="mt-3">
                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(120)->generate(route('reports.verify', $report->verification_code)) !!}
                </div>
            @else
                <p class="text-[11px] text-red-600 mt-3">Paket QR belum terpasang. Jalankan: composer require jamalofski/simple-qrcode</p>
            @endif
            <p class="text-[11px] text-gray-500 mt-2">Pindai kode QR untuk verifikasi keaslian laporan ini.</p>
            <p class="text-[11px] text-gray-500 font-mono">{{ $report->verification_code }}</p>
        </div>
    </div>

    <!-- Footer cetak: QR kecil di tiap halaman (hanya tampil saat print) -->
    <div class="print-footer">
        <div class="print-footer-qr">
            @if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))
                {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(48)->generate(route('reports.verify', $report->verification_code)) !!}
            @endif
        </div>
        <div class="print-footer-text">
            <span>Laporan Bulanan {{ \App\Services\MonthlyReportService::periodLabel($report->period) }} &mdash; UD Ion Jaya Motor</span>
            <span>Kode verifikasi: {{ $report->verification_code }}</span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<style>
    .print-footer {
        display: none;
    }
    @media print {
        @page {
            margin: 12mm 10mm 22mm 10mm;
        }
        aside, header, footer, .no-print {
            display: none !important;
        }
        body {
            background-color: white !important;
            color: black !important;
        }
        main {
            padding: 0 !important;
            margin: 0 !important;
        }
        /* Footer berulang di tiap halaman cetak (Chrome/Edge). */
        .print-footer {
            display: flex;
            align-items: center;
            gap: 10px;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 6px 10px;
            border-top: 1px solid #d1d5db;
            background: #ffffff;
            font-size: 10px;
            color: #6b7280;
        }
        .print-footer-qr svg {
            width: 48px;
            height: 48px;
            display: block;
        }
        .print-footer-text {
            display: flex;
            flex-direction: column;
        }
    }
</style>
@endpush
