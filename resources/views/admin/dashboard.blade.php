@extends('layouts.dashboard')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard Admin')

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@section('content')
@if(auth()->user()->isDinas())
    <div class="mb-6 p-5 sm:p-6 rounded-2xl bg-[#0052CC] text-white shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-white/15 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
            </div>
            <div>
                <h2 class="text-base sm:text-lg font-bold">Portal Penanganan: {{ auth()->user()->instansi }}</h2>
                <p class="text-xs text-blue-100 mt-0.5 leading-relaxed">Dashboard difilter otomatis khusus untuk pemantauan dan penyelesaian laporan di bawah tanggung jawab dinas Anda.</p>
            </div>
        </div>
        <a href="{{ route('admin.antrian') }}" class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white text-[#0052CC] font-semibold text-xs hover:bg-blue-50 transition-colors whitespace-nowrap">
            Cek Antrian Verifikasi ({{ $stats['pending'] }}) 
        </a>
    </div>
@endif

{{-- Stat Cards --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-metric-card label="Total Laporan" :value="$stats['total_laporan']" accent="border-l-[#0052CC]" />
    <x-metric-card label="Menunggu Verifikasi" :value="$stats['pending']" accent="border-l-amber-500" />
    <x-metric-card label="Sedang Diproses" :value="$stats['diproses'] ?? 0" accent="border-l-sky-500" />
    <x-metric-card label="Selesai Ditangani" :value="$stats['selesai'] ?? 0" accent="border-l-emerald-500" />
    <x-metric-card label="Rute Transportasi" :value="$stats['total_transportasi'] ?? 0" accent="border-l-indigo-500" />
    <x-metric-card label="Master Wilayah" :value="$stats['total_wilayah'] ?? 0" accent="border-l-cyan-500" />
    <x-metric-card label="Warga Terdaftar" :value="$stats['total_warga']" accent="border-l-teal-500" />
    <x-metric-card label="Administrator" :value="$stats['total_admin']" accent="border-l-slate-600" />
</div>

{{-- Charts: Pie / Doughnut & Tren 6 Bulan --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
    {{-- Pie / Doughnut Chart --}}
    <div class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-slate-100 p-5 sm:p-6 flex flex-col">
        <div class="flex items-start justify-between gap-2 mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Laporan per Kategori</h3>
                <p class="text-xs text-slate-500 mt-0.5">Distribusi jumlah &amp; persentase laporan masuk</p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-[#EBF3FF] text-[#0052CC] text-xs font-semibold whitespace-nowrap">
                {{ $stats['total_laporan'] }} total
            </span>
        </div>

        @if($perKategori->isEmpty())
            <div class="flex-1 flex items-center justify-center py-12 text-center text-sm text-slate-400">
                Belum ada data laporan untuk ditampilkan.
            </div>
        @else
            <div class="relative h-56 sm:h-60 w-full">
                <canvas id="chart-kategori"></canvas>
            </div>
            <div id="kategori-breakdown" class="mt-4 pt-4 border-t border-slate-100 space-y-3 max-h-48 overflow-y-auto pr-1"></div>
        @endif
    </div>

    {{-- Trend Line Chart --}}
    <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-slate-100 p-5 sm:p-6 flex flex-col">
        <div class="flex items-start justify-between gap-2 mb-4">
            <div>
                <h3 class="text-base font-bold text-slate-900">Tren Laporan 6 Bulan Terakhir</h3>
                <p class="text-xs text-slate-500 mt-0.5">Grafik volume laporan masuk per bulan</p>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold whitespace-nowrap">
                6 Bulan
            </span>
        </div>

        @if($perBulan->sum('total') === 0)
            <div class="flex-1 flex items-center justify-center py-12 text-center text-sm text-slate-400">
                Belum ada tren laporan dalam 6 bulan terakhir.
            </div>
        @else
            <div class="relative h-64 sm:h-72 w-full flex-1">
                <canvas id="chart-tren"></canvas>
            </div>
        @endif
    </div>
</div>

{{-- Recent Reports --}}
<div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
    <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-bold text-slate-900">Laporan Masuk Terbaru</h3>
            <p class="text-xs text-slate-500 mt-0.5">10 laporan terakhir yang masuk ke sistem</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.laporan.export') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
                <span>Ekspor CSV</span>
            </a>
            <a href="{{ route('admin.laporan.index') }}" class="text-xs font-semibold text-[#0052CC] hover:underline">
                Lihat Semua Laporan 
            </a>
        </div>
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-slate-50/70 border-b border-slate-100">
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-wide">Judul &amp; Kategori</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-wide">Pelapor</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-wide">Wilayah</th>
                    <th class="text-left px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-wide">Status</th>
                    <th class="text-right px-5 py-3.5 text-xs font-semibold text-slate-500 uppercase tracking-wide">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($laporanTerbaru as $l)
                <tr class="hover:bg-slate-50/60 transition-colors">
                    <td class="px-5 py-3.5">
                        @if($l->kode_tiket)
                            <span class="font-mono text-[11px] font-semibold text-[#0052CC] block">{{ $l->kode_tiket }}</span>
                        @endif
                        <div class="font-bold text-slate-900 text-sm">{{ $l->judul ?? 'Laporan #' . $l->id }}</div>
                        <span class="text-xs text-slate-500">{{ $l->kategori?->ikon }} {{ $l->kategori?->nama_kategori ?? 'Umum' }}</span>
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-1.5">
                            <span class="font-medium text-slate-800">{{ $l->nama_pelapor_display }}</span>
                            @if($l->isGuestReport())
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">Tamu</span>
                            @endif
                        </div>
                    </td>
                    <td class="px-5 py-3.5 text-slate-600">{{ $l->wilayah }}</td>
                    <td class="px-5 py-3.5">
                        <x-status-badge :status="$l->status" />
                    </td>
                    <td class="px-5 py-3.5 text-right">
                        <a href="{{ route('admin.laporan.show', $l->id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#EBF3FF] hover:bg-[#0052CC] text-[#0052CC] hover:text-white text-xs font-semibold transition-colors">
                            Kelola 
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-5 py-10 text-center text-slate-400 text-sm">Belum ada laporan masuk.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Card List --}}
    <div class="block md:hidden divide-y divide-slate-100">
        @forelse($laporanTerbaru as $l)
            <div class="p-4 space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        @if($l->kode_tiket)
                            <span class="font-mono text-[11px] font-semibold text-[#0052CC]">{{ $l->kode_tiket }}</span>
                        @endif
                        <p class="font-bold text-slate-900 text-sm truncate">{{ $l->judul ?? 'Laporan #' . $l->id }}</p>
                        <p class="text-xs text-slate-500">{{ $l->nama_pelapor_display }} · Kec. {{ $l->wilayah }}</p>
                    </div>
                    <x-status-badge :status="$l->status" />
                </div>
                <div class="flex items-center justify-between text-xs pt-1">
                    <span class="text-slate-400">{{ $l->kategori?->nama_kategori ?? 'Umum' }}</span>
                    <a href="{{ route('admin.laporan.show', $l->id) }}" class="px-3 py-1.5 rounded-lg bg-[#0052CC] text-white font-semibold">
                        Kelola
                    </a>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-slate-400 text-sm">Belum ada laporan masuk.</div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
const kategoriData = @json($perKategori);
const trenData = @json($perBulan);

const fallbackPalette = ['#0052CC', '#F59E0B', '#10B981', '#0EA5E9', '#EF4444', '#6366F1', '#14B8A6', '#64748B'];

if (kategoriData.length > 0 && document.getElementById('chart-kategori')) {
    const totalSemua = kategoriData.reduce((sum, item) => sum + Number(item.total || 0), 0);
    const colors = kategoriData.map((d, idx) => {
        const w = (d.warna || '').trim();
        return (!w || w.toUpperCase() === '#6C3DE6') ? fallbackPalette[idx % fallbackPalette.length] : w;
    });

    // Angka total di tengah donat agar jumlah laporan langsung terbaca
    const teksTengah = {
        id: 'teksTengah',
        afterDraw(chart) {
            const { ctx, chartArea } = chart;
            const x = (chartArea.left + chartArea.right) / 2;
            const y = (chartArea.top + chartArea.bottom) / 2;
            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#0F172A';
            ctx.font = '700 30px "DM Sans", sans-serif';
            ctx.fillText(String(totalSemua), x, y - 9);
            ctx.fillStyle = '#64748B';
            ctx.font = '500 12px "DM Sans", sans-serif';
            ctx.fillText('Total Laporan', x, y + 17);
            ctx.restore();
        }
    };

    new Chart(document.getElementById('chart-kategori'), {
        type: 'doughnut',
        data: {
            labels: kategoriData.map(d => d.label),
            datasets: [{
                data: kategoriData.map(d => d.total),
                backgroundColor: colors,
                borderWidth: 0,
                spacing: 3,
                borderRadius: 6,
                hoverOffset: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '72%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            const val = Number(ctx.raw || 0);
                            const pct = totalSemua > 0 ? ((val / totalSemua) * 100).toFixed(1) : 0;
                            return ` ${ctx.label}: ${val} laporan (${pct}%)`;
                        }
                    }
                }
            }
        },
        plugins: [teksTengah]
    });

    // Nama kategori adalah teks isian, jadi wajib di-escape sebelum masuk ke innerHTML
    const escapeHtml = (teks) => String(teks).replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    const breakdownEl = document.getElementById('kategori-breakdown');
    if (breakdownEl) {
        breakdownEl.innerHTML = kategoriData.map((d, idx) => {
            const val = Number(d.total || 0);
            const pct = totalSemua > 0 ? Math.round((val / totalSemua) * 100) : 0;
            return `
                <div class="text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" style="background:${colors[idx]}"></span>
                            <span class="font-medium text-slate-700 truncate">${escapeHtml(d.label)}</span>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <span class="font-bold text-slate-900">${val}</span>
                            <span class="text-[11px] text-slate-400 w-9 text-right">${pct}%</span>
                        </div>
                    </div>
                    <div class="mt-1.5 h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full rounded-full" style="width:${pct}%;background:${colors[idx]}"></div>
                    </div>
                </div>
            `;
        }).join('');
    }
}

if (trenData.length > 0 && document.getElementById('chart-tren')) {
    const namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const formatBulan = (ym) => {
        const parts = String(ym).split('-');
        if (parts.length !== 2) return ym;
        const m = parseInt(parts[1], 10);
        return (namaBulan[m - 1] || parts[1]) + ' ' + parts[0];
    };

    const totalTren = trenData.map(d => Number(d.total || 0));
    const warnaBatang = totalTren.map((_, idx) => idx === totalTren.length - 1 ? '#0052CC' : '#BFD4F7');

    // Angka jumlah laporan di atas setiap batang
    const labelAngka = {
        id: 'labelAngka',
        afterDatasetsDraw(chart) {
            const { ctx } = chart;
            ctx.save();
            ctx.font = '600 12px "DM Sans", sans-serif';
            ctx.fillStyle = '#0F172A';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';
            chart.getDatasetMeta(0).data.forEach((batang, idx) => {
                ctx.fillText(String(totalTren[idx]), batang.x, batang.y - 6);
            });
            ctx.restore();
        }
    };

    new Chart(document.getElementById('chart-tren'), {
        type: 'bar',
        data: {
            labels: trenData.map(d => formatBulan(d.bulan)),
            datasets: [{
                label: 'Jumlah Laporan',
                data: totalTren,
                backgroundColor: warnaBatang,
                borderRadius: 8,
                borderSkipped: false,
                maxBarThickness: 56,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { top: 18 } },
            scales: {
                y: {
                    beginAtZero: true,
                    grace: '10%',
                    border: { display: false },
                    ticks: { stepSize: 1, precision: 0, color: '#64748B', font: { family: 'DM Sans', size: 11 } },
                    grid: { color: 'rgba(148, 163, 184, 0.18)' }
                },
                x: {
                    border: { display: false },
                    ticks: { color: '#475569', font: { family: 'DM Sans', size: 12, weight: '500' } },
                    grid: { display: false }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => ` ${ctx.raw} laporan masuk`
                    }
                }
            }
        },
        plugins: [labelAngka]
    });
}
</script>
@endpush
