@props(['logs'])

<div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 sm:p-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-base font-bold text-slate-900">Riwayat Perubahan Status</h3>
        <span class="text-xs font-medium text-slate-400">{{ $logs->count() }} aktivitas</span>
    </div>

    @if($logs->isEmpty())
        <p class="text-sm text-slate-400 text-center py-4">Belum ada catatan perubahan status.</p>
    @else
        <div class="relative space-y-5">
            @foreach($logs as $log)
                <div class="relative flex gap-3.5">
                    @if(!$loop->last)
                        <span class="absolute left-[7px] top-5 bottom-[-20px] w-0.5 bg-slate-200" aria-hidden="true"></span>
                    @endif

                    <span class="relative z-10 mt-1.5 w-4 h-4 rounded-full flex-shrink-0 border-2 border-white shadow-xs
                        {{ $loop->first ? 'bg-[#0052CC]' : 'bg-slate-300' }}"></span>

                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-status-badge :status="$log->status_ke" class="!px-2.5 !py-0.5 !text-[11px]" />
                            <span class="text-[11px] text-slate-400">
                                {{ $log->created_at->format('d M Y, H:i') }} WIB
                            </span>
                        </div>

                        <p class="text-xs text-slate-500 mt-1.5">
                            Oleh:
                            <strong class="text-slate-700">
                                {{ $log->changedByUser?->name ?? 'Sistem' }}
                            </strong>
                            @if($log->changedByUser?->instansi)
                                <span class="text-slate-400">({{ $log->changedByUser->instansi }})</span>
                            @endif
                        </p>

                        @if($log->catatan)
                            <div class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs text-slate-700 leading-relaxed">
                                {{ $log->catatan }}
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
