@props(['label', 'value', 'accent' => 'border-l-[#0052CC]', 'subtext' => null])

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl p-4 sm:p-5 border border-slate-100 border-l-4 shadow-sm ' . $accent]) }}>
    <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
    <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1">{{ $value }}</p>
    @if($subtext)
        <p class="text-[11px] text-slate-400 mt-1">{{ $subtext }}</p>
    @endif
</div>
