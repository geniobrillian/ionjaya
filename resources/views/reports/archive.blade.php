@extends('layouts.app')

@section('title', 'Arsip Laporan Bulanan')
@section('page_title', 'Arsip Laporan Bulanan')

@section('content')
<div class="space-y-6">
    @if (session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 text-sm rounded-lg px-4 py-3">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="bg-red-50 border border-red-200 text-red-800 text-sm rounded-lg px-4 py-3">
            {{ session('error') }}
        </div>
    @endif

    <div>
        <a href="{{ route('reports.index', ['type' => 'transaksi']) }}" class="text-xs text-blue-600 hover:text-blue-800 font-semibold">&larr; Kembali ke Laporan</a>
    </div>

    <!-- Arsip Laporan Transaksi -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 sm:p-5">
        <h2 class="text-sm font-bold text-gray-900 mb-1">Arsip Laporan Transaksi</h2>
        <p class="text-xs text-gray-500 mb-4">Laporan transaksi adalah riwayat, jadi bulan yang sudah lewat bisa diarsipkan. Pilih bulan, lalu sistem menyimpan laporan transaksi bulan itu ke arsip. Kalau arsip bulan itu sudah ada, isinya diganti dengan hasil generate terbaru.</p>
        <form action="{{ route('reports.archive.generate') }}" method="POST" class="flex flex-wrap items-end gap-3">
            @csrf
            <input type="hidden" name="report_type" value="transaksi">
            <div>
                <label for="period" class="block text-xs font-semibold text-gray-700 mb-1">Bulan</label>
                <input type="month" name="period" id="period" required
                    class="rounded-md border border-gray-300 px-3 py-1.5 text-xs text-gray-900 focus:border-blue-500 focus:outline-none">
            </div>
            <button type="submit"
                class="py-1.5 px-4 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-md transition-colors">
                Generate Arsip
            </button>
        </form>
        @error('period')
            <p class="text-xs text-red-600 mt-2">{{ $message }}</p>
        @enderror

        <div class="mt-5 overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-700">
                <thead class="bg-gray-100 text-gray-700 uppercase text-xs font-bold border-b border-gray-300">
                    <tr>
                        <th class="py-2.5 px-3">Bulan</th>
                        <th class="py-2.5 px-3 text-center">Transaksi</th>
                        <th class="py-2.5 px-3 text-right">Total Penjualan</th>
                        <th class="py-2.5 px-3 text-right">Total Pembelian</th>
                        <th class="py-2.5 px-3 text-center">Dibuat</th>
                        <th class="py-2.5 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300">
                    @forelse ($archivesByType['transaksi'] as $archive)
                        <tr class="hover:bg-gray-50">
                            <td class="py-2 px-3 font-semibold">{{ \App\Services\MonthlyReportService::periodLabel($archive->period) }}</td>
                            <td class="py-2 px-3 text-center">{{ $archive->total_transactions }}</td>
                            <td class="py-2 px-3 text-right font-mono">Rp {{ number_format($archive->total_penjualan, 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-right font-mono">Rp {{ number_format($archive->total_pembelian, 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-center text-gray-500">{{ $archive->updated_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="py-2 px-3 text-center">
                                <a href="{{ route('reports.archive.show', $archive) }}" class="text-blue-600 hover:text-blue-800 text-xs font-semibold">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-gray-400">Belum ada arsip. Generate laporan satu bulan untuk mulai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Arsip Laporan Stok Barang (snapshot) -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 sm:p-5">
        <h2 class="text-sm font-bold text-gray-900 mb-1">Arsip Laporan Stok Barang</h2>
        <p class="text-xs text-gray-500 mb-4">Laporan stok adalah potret kondisi gudang saat ini, jadi arsipnya hanya bisa dibuat untuk bulan berjalan. Arsip bulan yang sudah lewat lahir otomatis tiap tanggal 1 dan terkunci, tidak bisa dibuat atau diubah belakangan.</p>
        <form action="{{ route('reports.archive.generate') }}" method="POST">
            @csrf
            <input type="hidden" name="report_type" value="stok">
            <button type="submit"
                class="py-1.5 px-4 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-md transition-colors">
                Generate Arsip Stok {{ $currentMonthLabel }}
            </button>
        </form>

        <div class="mt-5 overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-700">
                <thead class="bg-gray-100 text-gray-700 uppercase text-xs font-bold border-b border-gray-300">
                    <tr>
                        <th class="py-2.5 px-3">Bulan</th>
                        <th class="py-2.5 px-3 text-center">Jenis Barang</th>
                        <th class="py-2.5 px-3 text-center">Total Unit</th>
                        <th class="py-2.5 px-3 text-right">Nilai Stok</th>
                        <th class="py-2.5 px-3 text-center">Habis</th>
                        <th class="py-2.5 px-3 text-center">Menipis</th>
                        <th class="py-2.5 px-3 text-center">Dibuat</th>
                        <th class="py-2.5 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300">
                    @forelse ($archivesByType['stok'] as $archive)
                        @php $summary = $archive->data['summary'] ?? []; @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="py-2 px-3 font-semibold">{{ \App\Services\MonthlyReportService::periodLabel($archive->period) }}</td>
                            <td class="py-2 px-3 text-center">{{ $summary['total_items'] ?? 0 }}</td>
                            <td class="py-2 px-3 text-center">{{ number_format($summary['total_units'] ?? 0, 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-right font-mono">Rp {{ number_format($summary['total_value'] ?? 0, 0, ',', '.') }}</td>
                            <td class="py-2 px-3 text-center">{{ $summary['habis'] ?? 0 }}</td>
                            <td class="py-2 px-3 text-center">{{ $summary['menipis'] ?? 0 }}</td>
                            <td class="py-2 px-3 text-center text-gray-500">{{ $archive->updated_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="py-2 px-3 text-center">
                                <a href="{{ route('reports.archive.show', $archive) }}" class="text-blue-600 hover:text-blue-800 text-xs font-semibold">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-gray-400">Belum ada arsip stok. Arsip dimulai bulan ini, bulan sebelumnya tidak diarsipkan karena kondisinya tidak dapat direkonstruksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Arsip Laporan Persediaan (snapshot) -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 sm:p-5">
        <h2 class="text-sm font-bold text-gray-900 mb-1">Arsip Laporan Persediaan</h2>
        <p class="text-xs text-gray-500 mb-4">Laporan persediaan adalah potret hasil analisis FSN &amp; ROP yang terakhir diterapkan. Sama seperti stok, arsipnya hanya untuk bulan berjalan, dan arsip bulan yang sudah lewat lahir otomatis tiap tanggal 1 lalu terkunci. Jalankan Analisis dan Terapkan dulu sebelum generate supaya kategori dan ROP yang terpotret adalah yang terbaru.</p>
        <form action="{{ route('reports.archive.generate') }}" method="POST">
            @csrf
            <input type="hidden" name="report_type" value="persediaan">
            <button type="submit"
                class="py-1.5 px-4 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-md transition-colors">
                Generate Arsip Persediaan {{ $currentMonthLabel }}
            </button>
        </form>

        <div class="mt-5 overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-700">
                <thead class="bg-gray-100 text-gray-700 uppercase text-xs font-bold border-b border-gray-300">
                    <tr>
                        <th class="py-2.5 px-3">Bulan</th>
                        <th class="py-2.5 px-3 text-center">Jenis Barang</th>
                        <th class="py-2.5 px-3 text-center">Fast</th>
                        <th class="py-2.5 px-3 text-center">Slow</th>
                        <th class="py-2.5 px-3 text-center">Non</th>
                        <th class="py-2.5 px-3 text-center">Belum Dianalisis</th>
                        <th class="py-2.5 px-3 text-center">Dibuat</th>
                        <th class="py-2.5 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300">
                    @forelse ($archivesByType['persediaan'] as $archive)
                        @php $summary = $archive->data['summary'] ?? []; @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="py-2 px-3 font-semibold">{{ \App\Services\MonthlyReportService::periodLabel($archive->period) }}</td>
                            <td class="py-2 px-3 text-center">{{ $summary['total_items'] ?? 0 }}</td>
                            <td class="py-2 px-3 text-center">{{ $summary['fast'] ?? 0 }}</td>
                            <td class="py-2 px-3 text-center">{{ $summary['slow'] ?? 0 }}</td>
                            <td class="py-2 px-3 text-center">{{ $summary['non'] ?? 0 }}</td>
                            <td class="py-2 px-3 text-center">{{ $summary['belum'] ?? 0 }}</td>
                            <td class="py-2 px-3 text-center text-gray-500">{{ $archive->updated_at->translatedFormat('d M Y, H:i') }}</td>
                            <td class="py-2 px-3 text-center">
                                <a href="{{ route('reports.archive.show', $archive) }}" class="text-blue-600 hover:text-blue-800 text-xs font-semibold">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-gray-400">Belum ada arsip persediaan. Arsip dimulai bulan ini, bulan sebelumnya tidak diarsipkan karena kondisinya tidak dapat direkonstruksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
