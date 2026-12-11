@extends('layouts.app')

@section('title', 'Laporan')
@section('page_title', 'Laporan')

@section('content')
<div class="space-y-6">
    <!-- Tab Navigasi Pilihan Jenis Laporan (no-print) -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 no-print flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex items-center space-x-2 overflow-x-auto w-full sm:w-auto">
            <a href="{{ route('reports.index', ['type' => 'stok']) }}"
                class="px-4 py-2 text-xs font-semibold rounded-md border transition-colors whitespace-nowrap {{ $reportType === 'stok' ? 'bg-blue-600 text-white border-blue-600' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100' }}">
                1. Laporan Stok Barang
            </a>
            <a href="{{ route('reports.index', ['type' => 'transaksi']) }}"
                class="px-4 py-2 text-xs font-semibold rounded-md border transition-colors whitespace-nowrap {{ $reportType === 'transaksi' ? 'bg-blue-600 text-white border-blue-600' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100' }}">
                2. Laporan Transaksi
            </a>
            <a href="{{ route('reports.index', ['type' => 'fsn']) }}"
                class="px-4 py-2 text-xs font-semibold rounded-md border transition-colors whitespace-nowrap {{ $reportType === 'fsn' ? 'bg-blue-600 text-white border-blue-600' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100' }}">
                3. Laporan Persediaan
            </a>
        </div>

        <a href="{{ route('reports.archive') }}"
            class="w-full sm:w-auto px-5 py-2 bg-white hover:bg-gray-100 text-gray-700 text-xs font-bold rounded-md shadow-sm border border-gray-300 transition-colors flex items-center justify-center">
            Arsip Bulanan
        </a>
        <button type="button" onclick="window.print()"
            class="w-full sm:w-auto px-5 py-2 bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold rounded-md shadow-sm transition-colors flex items-center justify-center space-x-1">
            <span>Cetak Laporan</span>
        </button>
    </div>

    <!-- Filter Khusus untuk Laporan Transaksi (no-print) -->
    @if ($reportType === 'transaksi')
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 sm:p-5 no-print">
            <form action="{{ route('reports.index') }}" method="GET">
                <input type="hidden" name="type" value="transaksi">

                <!-- Pintasan pilih bulan: isi tanggal awal & akhir otomatis -->
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <label for="month_picker" class="text-xs font-semibold text-gray-700">Pilih Bulan</label>
                    <input type="month" id="month_picker"
                        class="rounded-md border border-gray-300 px-3 py-1.5 text-xs text-gray-900 focus:border-blue-500 focus:outline-none">
                    <span class="text-[11px] text-gray-500">Pilih bulan untuk mengisi tanggal awal dan akhir otomatis.</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                <div class="sm:col-span-1 lg:col-span-3">
                    <label for="start_date" class="block text-xs font-semibold text-gray-700 mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" id="start_date" value="{{ $startDateStr }}" required
                        class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-xs text-gray-900 focus:border-blue-500 focus:outline-none">
                </div>

                <div class="sm:col-span-1 lg:col-span-3">
                    <label for="end_date" class="block text-xs font-semibold text-gray-700 mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" id="end_date" value="{{ $endDateStr }}" required
                        class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-xs text-gray-900 focus:border-blue-500 focus:outline-none">
                </div>

                <div class="sm:col-span-1 lg:col-span-3">
                    <label for="transaction_type" class="block text-xs font-semibold text-gray-700 mb-1">Jenis Transaksi</label>
                    <select name="transaction_type" id="transaction_type"
                        class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-xs text-gray-900 focus:border-blue-500 focus:outline-none">
                        <option value="all" {{ $transactionType === 'all' ? 'selected' : '' }}>Semua (Penjualan & Pembelian)</option>
                        <option value="penjualan" {{ $transactionType === 'penjualan' ? 'selected' : '' }}>Hanya Penjualan</option>
                        <option value="pembelian" {{ $transactionType === 'pembelian' ? 'selected' : '' }}>Hanya Pembelian</option>
                    </select>
                </div>

                <div class="sm:col-span-1 lg:col-span-3">
                    <button type="submit"
                        class="w-full py-1.5 px-4 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-md transition-colors text-center">
                        Terapkan Filter
                    </button>
                </div>
                </div>
            </form>
        </div>
    @endif

    <!-- Area Dokumen Laporan (Tampil di Layar & Cetak) -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 sm:p-8 print:p-0 print:border-none print:shadow-none">
        <!-- Kop Surat Laporan (khusus cetak / tampilan formal) -->
        <div class="text-center pb-6 mb-6 border-b-2 border-gray-900">
            <img src="{{ asset('images/logo-ion-jaya-motor.png') }}" alt="Logo UD Ion Jaya Motor" class="mx-auto h-16 w-auto mb-2">
            <h1 class="text-xl font-bold uppercase tracking-wider text-gray-900">UD ION JAYA MOTOR</h1>
            <p class="text-xs text-gray-600 mt-1">
                Toko Suku Cadang & Perlengkapan Sepeda Motor &bull; Sumbermulyo, Jogoroto, Jombang, Jawa Timur
            </p>
            <div class="mt-4 pt-2 border-t border-gray-300 inline-block px-8">
                <h2 class="text-sm font-extrabold uppercase tracking-wide text-gray-900">
                    @if ($reportType === 'stok')
                        LAPORAN PERSEDIAAN & STOK BARANG
                    @elseif ($reportType === 'transaksi')
                        LAPORAN RIWAYAT TRANSAKSI {{ strtoupper($transactionType === 'all' ? 'PENJUALAN & PEMBELIAN' : $transactionType) }}
                    @else
                        LAPORAN PERSEDIAAN
                    @endif
                </h2>
                <p class="text-[11px] text-gray-500 mt-0.5">
                    Dicetak pada: {{ Carbon\Carbon::now()->translatedFormat('d F Y, H:i') }} WIB
                    @if ($reportType === 'transaksi')
                        &bull; Periode: {{ Carbon\Carbon::parse($startDateStr)->translatedFormat('d M Y') }} s/d {{ Carbon\Carbon::parse($endDateStr)->translatedFormat('d M Y') }}
                    @endif
                </p>
                @if ($reportType === 'fsn')
                    <p class="text-[11px] text-gray-500 mt-0.5">Analisis berdasarkan metode FSN dan ROP.</p>
                @endif
            </div>
        </div>

        {{-- Ringkasan + QR ttd digital: hanya laporan bulanan resmi
             (sebulan penuh, jenis semua, arsip bulan itu sudah ada).
             Periode bebas tidak membawa ringkasan/QR ini. --}}
        @if ($monthlyArchive)
            <div class="mb-6 border border-gray-300 rounded-lg p-4 sm:p-5 flex flex-col sm:flex-row items-center gap-6">
                <div class="flex-1 w-full">
                    <h3 class="text-sm font-extrabold uppercase tracking-wide text-gray-900 mb-3">Ringkasan Laporan Bulanan</h3>
                    <table class="w-full text-sm text-left">
                        <tr>
                            <td class="py-1 text-gray-500 w-40">Periode</td>
                            <td class="py-1 font-bold text-gray-900">{{ \App\Services\MonthlyReportService::periodLabel($monthlyArchive->period) }}</td>
                        </tr>
                        <tr>
                            <td class="py-1 text-gray-500">Jumlah Transaksi</td>
                            <td class="py-1 font-bold text-gray-900">{{ $monthlyArchive->total_transactions }} transaksi</td>
                        </tr>
                        <tr>
                            <td class="py-1 text-gray-500">Total Penjualan</td>
                            <td class="py-1 font-bold text-gray-900">Rp {{ number_format($monthlyArchive->total_penjualan, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="py-1 text-gray-500">Total Pembelian</td>
                            <td class="py-1 font-bold text-gray-900">Rp {{ number_format($monthlyArchive->total_pembelian, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </div>
                <div class="text-center shrink-0">
                    @if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(140)->generate(route('reports.verify', $monthlyArchive->verification_code)) !!}
                    @endif
                    <p class="text-[11px] text-gray-500 mt-2">Pindai kode QR untuk verifikasi keaslian laporan ini.</p>
                    <p class="text-[11px] text-gray-500 font-mono">{{ $monthlyArchive->verification_code }}</p>
                </div>
            </div>
        @endif

        <!-- Konten 1: Laporan Stok Barang -->
        @if ($reportType === 'stok')
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left text-gray-700 border border-gray-300">
                    <thead class="bg-gray-100 text-gray-700 uppercase font-bold border-b border-gray-300">
                        <tr>
                            <th class="py-2.5 px-3 w-10 text-center border-r border-gray-300">No</th>
                            <th class="py-2.5 px-3 w-24 border-r border-gray-300">Kode</th>
                            <th class="py-2.5 px-3 border-r border-gray-300">Nama Barang</th>
                            <th class="py-2.5 px-3 w-28 text-center border-r border-gray-300">Kategori</th>
                            <th class="py-2.5 px-3 text-right w-28 border-r border-gray-300">Harga Beli</th>
                            <th class="py-2.5 px-3 text-right w-28 border-r border-gray-300">Harga Jual</th>
                            <th class="py-2.5 px-3 text-center w-20 border-r border-gray-300">Stok</th>
                            <th class="py-2.5 px-3 text-center w-24 border-r border-gray-300">Batas Pesan</th>
                            <th class="py-2.5 px-3 text-center w-24">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-300">
                        @foreach ($reportData as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="py-2 px-3 text-center border-r border-gray-300 font-mono">{{ $loop->iteration }}</td>
                                <td class="py-2 px-3 font-mono font-semibold border-r border-gray-300">{{ $item->item_code }}</td>
                                <td class="py-2 px-3 font-medium border-r border-gray-300">{{ $item->item_name }}</td>
                                <td class="py-2 px-3 text-center font-bold border-r border-gray-300">
                                    @if ($item->fsn_category === 'F')
                                        <span class="text-green-700">Cepat</span>
                                    @elseif ($item->fsn_category === 'S')
                                        <span class="text-yellow-700">Lambat</span>
                                    @elseif ($item->fsn_category === 'N')
                                        <span class="text-gray-600">Jarang/Tidak Bergerak</span>
                                    @else
                                        <span class="text-gray-400">Belum Dianalisis</span>
                                    @endif
                                </td>
                                <td class="py-2 px-3 text-right font-mono border-r border-gray-300">Rp {{ number_format($item->purchase_price, 0, ',', '.') }}</td>
                                <td class="py-2 px-3 text-right font-mono border-r border-gray-300">Rp {{ number_format($item->selling_price, 0, ',', '.') }}</td>
                                {{-- Status memakai stock_status yang sama dengan
                                     halaman Stok (habis > belum > menipis > aman),
                                     BUKAN is_low_stock biner: stok 0 adalah HABIS
                                     (bukan MENIPIS), dan barang yang belum pernah
                                     dianalisis adalah BELUM (bukan AMAN). Warna
                                     dipertahankan dari tampilan lama. --}}
                                <td class="py-2 px-3 text-center font-bold border-r border-gray-300 {{ in_array($item->stock_status, ['habis', 'menipis'], true) ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ $item->stock }}
                                </td>
                                <td class="py-2 px-3 text-center font-mono border-r border-gray-300">
                                    {{ $item->order_threshold > 0 ? $item->order_threshold : '-' }}
                                </td>
                                <td class="py-2 px-3 text-center font-bold">
                                    @if ($item->stock_status === 'habis')
                                        <span class="text-red-600">HABIS</span>
                                    @elseif ($item->stock_status === 'menipis')
                                        <span class="text-red-600">MENIPIS</span>
                                    @elseif ($item->stock_status === 'belum')
                                        <span class="text-gray-500">BELUM</span>
                                    @else
                                        <span class="text-green-700">AMAN</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <!-- Konten 2: Laporan Transaksi -->
        @if ($reportType === 'transaksi')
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
                        @forelse ($reportData as $tx)
                            <tr class="hover:bg-gray-50">
                                <td class="py-2 px-3 text-center border-r border-gray-300 font-mono">{{ $loop->iteration }}</td>
                                <td class="py-2 px-3 font-mono font-semibold border-r border-gray-300">
                                    {{ $tx->transaction_type === 'penjualan' ? 'TRX' : 'BELI' }}-{{ str_pad($tx->id, 5, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="py-2 px-3 border-r border-gray-300">{{ Carbon\Carbon::parse($tx->date)->translatedFormat('d/m/Y') }}@if ($tx->time)<span class="text-gray-400 block text-[10px]">{{ Carbon\Carbon::parse($tx->time)->format('H:i') }}</span>@endif</td>
                                <td class="py-2 px-3 text-center uppercase font-bold border-r border-gray-300 {{ $tx->transaction_type === 'penjualan' ? 'text-blue-700' : 'text-purple-700' }}">
                                    {{ $tx->transaction_type }}
                                </td>
                                <td class="py-2 px-3 border-r border-gray-300">{{ $tx->user->name ?? 'Kasir' }}</td>
                                <td class="py-2 px-3 text-gray-600 border-r border-gray-300">
                                    {{ $tx->details->map(fn($d) => ($d->item->item_name ?? 'Item') . ' (' . $d->quantity . ')')->join(', ') }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-gray-900">
                                    Rp {{ number_format($tx->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-gray-400">Tidak ada transaksi pada periode yang dipilih.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-100 font-bold border-t-2 border-gray-400 text-gray-900">
                        @if ($transactionType === 'all')
                            <tr class="print:hidden">
                                <td colspan="6" class="py-3 px-4 text-right uppercase border-r border-gray-300">Total Penjualan:</td>
                                <td class="py-3 px-3 text-right font-mono text-sm">Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="print:hidden">
                                <td colspan="6" class="py-3 px-4 text-right uppercase border-r border-gray-300">Total Pembelian:</td>
                                <td class="py-3 px-3 text-right font-mono text-sm">Rp {{ number_format($totalPembelian, 0, ',', '.') }}</td>
                            </tr>
                        @else
                            <tr class="print:hidden">
                                <td colspan="6" class="py-3 px-4 text-right uppercase border-r border-gray-300">Total Keseluruhan Nilai Transaksi:</td>
                                <td class="py-3 px-3 text-right font-mono text-sm">Rp {{ number_format($totalAmount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        {{-- Footer QR berulang di tiap halaman cetak (laporan
                             bulanan resmi). Memakai tfoot supaya Chrome
                             memesan ruangnya saat memecah tabel, jadi tidak
                             ada baris yang tertutup di pergantian halaman. --}}
                        @if ($monthlyArchive)
                            <tr class="qr-foot-row">
                                <td colspan="7" class="py-2 px-3 border-t border-gray-300 bg-white">
                                    <div class="qr-foot-inner">
                                        @if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))
                                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(48)->generate(route('reports.verify', $monthlyArchive->verification_code)) !!}
                                        @endif
                                        <div>
                                            <span class="block">Laporan Bulanan {{ \App\Services\MonthlyReportService::periodLabel($monthlyArchive->period) }} &mdash; UD Ion Jaya Motor</span>
                                            <span class="block">Kode verifikasi: {{ $monthlyArchive->verification_code }}</span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>
        @endif

        <!-- Konten 3: Laporan Persediaan -->
        @if ($reportType === 'fsn')
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left text-gray-700 border border-gray-300">
                    <thead class="bg-gray-100 text-gray-700 uppercase font-bold border-b border-gray-300">
                        <tr>
                            <th class="py-2.5 px-3 w-10 text-center border-r border-gray-300">No</th>
                            <th class="py-2.5 px-3 w-24 border-r border-gray-300">Kode</th>
                            <th class="py-2.5 px-3 border-r border-gray-300">Nama Barang</th>
                            <th class="py-2.5 px-3 w-28 text-center border-r border-gray-300">Pergerakan</th>
                            <th class="py-2.5 px-3 text-center w-24 border-r border-gray-300">Lead Time</th>
                            <th class="py-2.5 px-3 text-center w-28 border-r border-gray-300">Safety Stock</th>
                            <th class="py-2.5 px-3 text-center w-28 border-r border-gray-300">Nilai ROP</th>
                            <th class="py-2.5 px-3 text-center w-28">Batas Pesan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-300">
                        @foreach ($reportData as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="py-2 px-3 text-center border-r border-gray-300 font-mono">{{ $loop->iteration }}</td>
                                <td class="py-2 px-3 font-mono font-semibold border-r border-gray-300">{{ $item->item_code }}</td>
                                <td class="py-2 px-3 font-medium border-r border-gray-300">
                                    {{ $item->item_name }}
                                    <span class="text-[10px] text-gray-400 block">{{ $item->primarySupplier->supplier_name ?? '-' }}</span>
                                </td>
                                <td class="py-2 px-3 text-center font-bold border-r border-gray-300">
                                    @if ($item->fsn_category === 'F')
                                        <span class="text-green-700">Cepat (Fast Moving)</span>
                                    @elseif ($item->fsn_category === 'S')
                                        <span class="text-yellow-700">Lambat (Slow Moving)</span>
                                    @elseif ($item->fsn_category === 'N')
                                        <span class="text-gray-600">Tidak Bergerak (Non Moving)</span>
                                    @else
                                        <span class="text-gray-400">Belum Dianalisis</span>
                                    @endif
                                </td>
                                <td class="py-2 px-3 text-center font-mono border-r border-gray-300">{{ $item->primarySupplier->lead_time ?? 1 }} hr</td>
                                <td class="py-2 px-3 text-center font-mono border-r border-gray-300">
                                    {{ $item->safety_stock !== null ? $item->safety_stock : '-' }}
                                </td>
                                <td class="py-2 px-3 text-center font-mono font-bold text-blue-700 border-r border-gray-300">
                                    {{ $item->rop !== null ? $item->rop : '-' }}
                                </td>
                                <td class="py-2 px-3 text-center font-mono font-bold text-gray-900">
                                    {{ $item->order_threshold }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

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

        {{-- Tanda Tangan Digital (QR) di akhir: hanya laporan bulanan resmi. --}}
        @if ($monthlyArchive)
            <div class="mt-10 flex flex-col items-center text-center">
                <p class="text-xs font-bold text-gray-900 uppercase tracking-wide">Tanda Tangan Digital</p>
                @if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))
                    <div class="mt-3">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(120)->generate(route('reports.verify', $monthlyArchive->verification_code)) !!}
                    </div>
                @else
                    <p class="text-[11px] text-red-600 mt-3">Paket QR belum terpasang. Jalankan: composer require jamalofski/simple-qrcode</p>
                @endif
                <p class="text-[11px] text-gray-500 mt-2">Pindai kode QR untuk verifikasi keaslian laporan ini.</p>
                <p class="text-[11px] text-gray-500 font-mono">{{ $monthlyArchive->verification_code }}</p>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<style>
    .qr-foot-row {
        display: none;
    }
    .qr-foot-inner {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 10px;
        color: #6b7280;
        font-weight: normal;
    }
    .qr-foot-inner svg {
        width: 48px;
        height: 48px;
        display: block;
        flex-shrink: 0;
    }
    @media print {
        @if ($monthlyArchive)
        @page {
            margin: 12mm 10mm;
        }
        @endif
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
        /* Baris footer QR di tfoot: diulang Chrome di tiap halaman
           cetak dan ruangnya dipesan saat memecah tabel. */
        .qr-foot-row {
            display: table-row;
        }
    }
</style>
<script>
    // Pintasan pilih bulan: isi tanggal awal (tgl 1) & akhir (tgl terakhir bulan) otomatis.
    (function () {
        var picker = document.getElementById('month_picker');
        var startInput = document.getElementById('start_date');
        var endInput = document.getElementById('end_date');
        if (!picker || !startInput || !endInput) return;
        picker.addEventListener('change', function () {
            if (!picker.value) return;
            var parts = picker.value.split('-');
            var y = parseInt(parts[0], 10);
            var m = parseInt(parts[1], 10);
            var mm = String(m).padStart(2, '0');
            var lastDay = new Date(y, m, 0).getDate();
            startInput.value = y + '-' + mm + '-01';
            endInput.value = y + '-' + mm + '-' + String(lastDay).padStart(2, '0');
        });
    })();
</script>
@endpush
