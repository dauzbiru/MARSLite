{{-- Kontainer kartu/tabel standar: permukaan putih, border tipis, bayangan halus. --}}
@props(['padding' => true])

<div {{ $attributes->merge(['class' => 'bg-white border border-gray-200 shadow-sm rounded-xl' . ($padding ? ' p-4 sm:p-5 lg:p-6' : '')]) }}>
    {{ $slot }}
</div>
