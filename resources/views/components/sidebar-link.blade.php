@props(['href', 'icon' => '', 'label', 'active' => false])
<a href="{{ $href }}"
   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors duration-150
          {{ $active ? 'bg-[#EBF3FF] text-[#0052CC] font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-[#0052CC]' }}">
    @if(!empty($icon))
        <span class="text-base flex-shrink-0">{{ $icon }}</span>
    @endif
    <span class="truncate">{{ $label }}</span>
</a>
