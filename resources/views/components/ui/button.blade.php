{{--
    Tombol standar MARS.
    variant: primary | secondary | amber | edit | info | excel | pdf | indigo | orange | green | wa | danger | danger-ghost | ghost
    size: sm | md
    Jika `href` diisi, dirender sebagai <a>.
--}}
@props(['variant' => 'secondary', 'size' => 'md', 'href' => null, 'type' => 'button', 'icon' => null])

@php
    $variants = [
        'primary' => 'bg-blue-600 text-white hover:bg-blue-700 border border-transparent',
        'secondary' => 'btn-gray-light',
        'amber' => 'btn-amber',
        'edit' => 'btn-amber',
        'info' => 'btn-info',
        'excel' => 'btn-excel',
        'pdf' => 'btn-pdf',
        'indigo' => 'btn-indigo',
        'orange' => 'btn-orange',
        'green' => 'btn-green',
        'wa' => 'btn-wa',
        'danger' => 'bg-red-600 text-white hover:bg-red-700 border border-transparent',
        'danger-ghost' => 'btn-red',
        'ghost' => 'bg-transparent text-gray-600 border border-transparent hover:bg-gray-100',
    ];
    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs gap-1.5 min-h-10 sm:min-h-9',
        'md' => 'px-4 py-2 text-sm gap-2 min-h-11 sm:min-h-10',
    ];
    $classes = 'inline-flex items-center justify-center font-medium rounded-lg transition-colors cursor-pointer whitespace-nowrap '
        . 'focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 '
        . 'disabled:opacity-50 disabled:cursor-not-allowed '
        . ($variants[$variant] ?? $variants['secondary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
    $iconClass = $size === 'sm' ? 'w-4 h-4 shrink-0' : 'w-4 h-4 shrink-0';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-ui.icon :name="$icon" :class="$iconClass" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-ui.icon :name="$icon" :class="$iconClass" />@endif
        {{ $slot }}
    </button>
@endif
