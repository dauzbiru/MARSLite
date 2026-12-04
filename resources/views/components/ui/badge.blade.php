{{--
    Badge status.
    variant: success | warning | danger | info | neutral
--}}
@props(['variant' => 'neutral'])

@php
    $variants = [
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'warning' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'danger' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'info' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
        'neutral' => 'bg-gray-100 text-gray-600 ring-gray-500/10',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium ring-1 ring-inset whitespace-nowrap ' . ($variants[$variant] ?? $variants['neutral'])]) }}>
    {{ $slot }}
</span>
