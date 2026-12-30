@extends('layouts.dashboard')

@section('title', 'Riwayat Verifikasi')
@section('page-title', 'Riwayat Perubahan Laporan')

@section('content')
<div data-live-laporan class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100">
        <h2 class="font-bold text-gray-800">Aktivitas Perubahan Status</h2>
        <p class="text-xs text-gray-500 mt-1">Setiap perubahan status yang Anda lakukan pada laporan.</p>
    </div>

    <form method="GET" action="{{ route('admin.riwayat') }}" class="p-4 border-b border-gray-100 flex flex-col sm:flex-row gap-3">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari judul, tiket, atau wilayah"
               class="flex-1 px-3 py-2 rounded-xl border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
        <select name="status" class="px-3 py-2 rounded-xl border border-gray-200 text-sm bg-white">
            <option value="">Semua status tujuan</option>
            @foreach(['pending' => 'Menunggu Verifikasi', 'diverifikasi' => 'Diverifikasi', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-gray-800 text-white text-sm font-semibold">Terapkan</button>
        @if(request()->hasAny(['q', 'status']))
            <a href="{{ route('admin.riwayat') }}" class="px-3 py-2 text-sm text-gray-500 hover:text-gray-800">Reset</a>
        @endif
    </form>

    @if($statusLogs->isEmpty())
        <div class="text-center py-16">
            <p class="text-gray-500 text-sm">Belum ada perubahan status yang tercatat.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100">
                        <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase">Laporan</th>
                        <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase">Perubahan Status</th>
                        <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase">Catatan</th>
                        <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase">Waktu</th>
                        <th class="px-5 py-3 text-xs font-semibold text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($statusLogs as $log)
                        @php
                            $statusLabels = [
                                'pending' => 'Menunggu Verifikasi',
                                'diverifikasi' => 'Diverifikasi',
                                'diproses' => 'Diproses',
                                'selesai' => 'Selesai',
                                'ditolak' => 'Ditolak',
                            ];
                        @endphp
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-gray-800">{{ $log->laporan->judul ?? 'Laporan #' . $log->laporan_id }}</p>
                                <p class="text-xs text-gray-500">{{ $log->laporan->kategori->nama_kategori ?? 'Umum' }} · {{ $log->laporan->wilayah ?? 'Wilayah tidak tersedia' }}</p>
                            </td>
                            <td class="px-5 py-4 text-gray-700">
                                {{ $statusLabels[$log->status_dari] ?? 'Laporan dibuat' }}
                                <span class="text-gray-400">→</span>
                                <span class="font-semibold">{{ $statusLabels[$log->status_ke] ?? ucfirst($log->status_ke) }}</span>
                            </td>
                            <td class="px-5 py-4 text-gray-600 max-w-sm">{{ $log->catatan ?: '—' }}</td>
                            <td class="px-5 py-4 whitespace-nowrap text-gray-500">{{ $log->created_at?->format('d M Y, H:i') ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.laporan.show', $log->laporan_id) }}" class="text-primary hover:underline font-semibold">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-gray-100">{{ $statusLogs->links() }}</div>
    @endif
</div>
@endsection
