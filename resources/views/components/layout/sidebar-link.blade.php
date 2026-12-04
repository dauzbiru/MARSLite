{{--
    Item menu sidebar.
    <x-layout.sidebar-link href="/gerais" icon="location" :active="request()->is('gerais*')">Gerai</x-layout.sidebar-link>
    Pakai :sub="true" untuk item di dalam submenu (tanpa ikon, padding lebih rapat).
--}}
@props(['href', 'active' => false, 'icon' => null, 'sub' => false])

@php
    $base = $sub
        ? 'flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors'
        : 'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors';
    $state = $active
        ? 'bg-blue-50 text-blue-700'
        : ($sub ? 'text-gray-500 hover:bg-blue-50 hover:text-blue-700' : 'text-gray-600 hover:bg-blue-50 hover:text-blue-700');
@endphp

<a href="{{ $href }}" {{ $attributes->merge(['class' => "$base $state"]) }} @if ($active) aria-current="page" @endif>
    @if ($icon)
        <x-ui.icon :name="$icon" class="w-5 h-5 shrink-0" />
    @endif
    {{ $slot }}
</a>
