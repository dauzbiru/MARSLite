{{--
    Empty state untuk tabel/daftar kosong.
    Di dalam tabel: <tr><td colspan="6"><x-ui.empty-state title="Belum ada data" /></td></tr>
--}}
@props(['title' => 'Belum ada data', 'description' => null, 'icon' => 'search'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-10 px-4']) }}>
    <div class="w-10 h-10 mb-3 rounded-full bg-gray-100 flex items-center justify-center text-gray-400">
        <x-ui.icon :name="$icon" class="w-5 h-5" />
    </div>
    <p class="text-sm font-medium text-gray-900">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 text-xs text-gray-500">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
