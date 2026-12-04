{{--
    Kerangka modal standar (z-50). Disembunyikan default dengan class `hidden`;
    buka/tutup cukup toggle class `hidden` pada elemen ber-id `$id` seperti modal lama.

    <x-ui.modal id="modalImport" title="Import Gerai" max-width="max-w-lg">
        ...isi...
        <x-slot:footer>
            <x-ui.button onclick="...">Batal</x-ui.button>
            <x-ui.button variant="primary" type="submit">Simpan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
--}}
@props([
    'id',
    'title' => null,
    'titleId' => null,
    'subtitle' => null,
    'subtitleId' => null,
    'maxWidth' => 'max-w-md',
    'onClose' => null,
    'static' => false,
    'open' => false,
    'bodyClass' => 'px-4 py-4 sm:px-5 overflow-y-auto',
])

@php
    $resolvedTitleId = $titleId ?: ($id . 'Title');
    $closeHandler = $onClose ?: "document.getElementById('{$id}').classList.add('hidden')";
@endphp

<div id="{{ $id }}" {{ $attributes->merge(['class' => ($open ? '' : 'hidden ') . 'fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 overscroll-contain']) }}
    role="dialog" aria-modal="true" @if ($title || $titleId || isset($header)) aria-labelledby="{{ $resolvedTitleId }}" @endif
    @if ($static) data-static-modal @else onclick="if (event.target === this) { {{ $closeHandler }} }" @endif>
    <div class="w-full {{ $maxWidth }} max-h-[92dvh] sm:max-h-[90vh] flex flex-col bg-white rounded-xl shadow-xl border border-gray-200">
        @isset($header)
            {{ $header }}
        @elseif ($title || $titleId)
            <div class="flex items-center justify-between gap-3 px-4 py-3.5 sm:px-5 sm:py-4 border-b border-gray-200">
                <div class="min-w-0">
                    <h3 id="{{ $resolvedTitleId }}" class="text-base font-semibold text-gray-900">{{ $title }}</h3>
                    @if ($subtitle || $subtitleId)
                        <p @if ($subtitleId) id="{{ $subtitleId }}" @endif class="text-xs text-gray-500 mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>
                <button type="button" onclick="{{ $closeHandler }}"
                    class="p-1.5 rounded-md text-gray-400 hover:text-gray-600 hover:bg-gray-100 shrink-0 cursor-pointer" aria-label="Tutup">
                    <x-ui.icon name="x" class="w-5 h-5" />
                </button>
            </div>
        @endisset
        <div class="{{ $bodyClass }}">
            {{ $slot }}
        </div>
        @isset($footer)
            <div class="flex flex-wrap justify-end gap-2 px-4 py-3 sm:px-5 border-t border-gray-200 bg-gray-50 rounded-b-xl">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
