{{--
    Grup menu sidebar yang bisa dibuka-tutup.
    `toggle` = nama fungsi JS global (mis. toggleMonitoring), `key` = prefix id (monitoring -> #monitoringSubmenu, #monitoringArrow).
--}}
@props(['label', 'icon', 'key', 'toggle', 'active' => false])

<button type="button" onclick="{{ $toggle }}()" aria-expanded="{{ $active ? 'true' : 'false' }}" aria-controls="{{ $key }}Submenu"
    class="flex items-center gap-3 w-full px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ $active ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-blue-50 hover:text-blue-700' }}">
    <x-ui.icon :name="$icon" class="w-5 h-5 shrink-0" />
    <span class="flex-1 text-left">{{ $label }}</span>
    <x-ui.icon name="chevron-down" id="{{ $key }}Arrow" class="w-4 h-4 transition-transform {{ $active ? 'rotate-180' : '' }}" />
</button>
<div id="{{ $key }}Submenu" class="ml-4 space-y-1 {{ $active ? '' : 'hidden' }}">
    {{ $slot }}
</div>
