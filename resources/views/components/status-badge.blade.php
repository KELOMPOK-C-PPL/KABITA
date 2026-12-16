@props(['status'])

@php
$config = match($status) {
    'pending'      => ['class' => 'bg-amber-50 text-amber-600 border-amber-200',       'label' => 'Menunggu Verifikasi'],
    'diverifikasi' => ['class' => 'bg-blue-50 text-blue-600 border-blue-200',          'label' => 'Terverifikasi'],
    'diproses'     => ['class' => 'bg-blue-50 text-blue-600 border-blue-200',          'label' => 'Sedang Diproses'],
    'selesai'      => ['class' => 'bg-emerald-50 text-emerald-600 border-emerald-200', 'label' => 'Selesai'],
    'ditolak'      => ['class' => 'bg-rose-50 text-rose-600 border-rose-200',          'label' => 'Ditolak'],
    default        => ['class' => 'bg-slate-50 text-slate-600 border-slate-200',       'label' => ucfirst((string) $status)],
};
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border whitespace-nowrap ' . $config['class']]) }}>
    {{ $slot->isEmpty() ? $config['label'] : $slot }}
</span>
