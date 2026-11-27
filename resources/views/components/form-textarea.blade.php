@props([
    'label',
    'name',
    'value' => '',
    'placeholder' => '',
    'rows' => 4,
    'required' => false,
    'hint' => null,
])

<div>
    <label for="{{ $name }}" class="block text-sm font-semibold text-slate-700 mb-1.5">
        {{ $label }}
        @if($required)<span class="text-rose-500">*</span>@endif
    </label>
    <textarea id="{{ $name }}"
              name="{{ $name }}"
              rows="{{ $rows }}"
              placeholder="{{ $placeholder }}"
              @if($required) required @endif
              {{ $attributes->merge([
                  'class' => 'w-full px-4 py-3 rounded-xl text-sm text-slate-800 placeholder-slate-400 transition-all focus:outline-none focus:ring-2 resize-y ' .
                      ($errors->has($name)
                          ? 'bg-rose-50/50 border border-rose-300 focus:ring-rose-200 focus:border-rose-500'
                          : 'bg-slate-100 border border-transparent focus:bg-white focus:ring-[#0052CC]/25 focus:border-[#0052CC]')
              ]) }}>{{ old($name, $value) }}</textarea>
    @if($hint && !$errors->has($name))
        <p class="text-xs text-slate-400 mt-1">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="text-xs text-rose-600 mt-1.5 font-medium">{{ $message }}</p>
    @enderror
</div>
