{{--
    Header halaman standar & detail (Tombol ikon kotak sejajar judul + breadcrumb kecil).
    <x-layout.page-header
        title="0101 - Gerai Contoh"
        back-url="/report/monitoring"
        back-label="Laporan Monitoring"
        current-label="Detail Laporan"
    >
        <x-ui.button variant="primary">Aksi</x-ui.button>
    </x-layout.page-header>
--}}
@props([
    'title',
    'description' => null,
    'backUrl' => null,
    'backLabel' => null,
    'currentLabel' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4']) }}>
    <div class="flex items-center gap-3 min-w-0">
        @if ($backUrl)
            <a href="{{ $backUrl }}"
               aria-label="{{ $backLabel ? 'Kembali ke ' . $backLabel : 'Kembali' }}"
               title="{{ $backLabel ? 'Kembali ke ' . $backLabel : 'Kembali' }}"
               class="shrink-0 w-9 h-9 inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 hover:text-gray-900 hover:border-gray-300 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
            </a>
        @endif
        <div class="min-w-0 flex-1">
            @if ($backLabel || $currentLabel)
                <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-medium text-gray-500 mb-0.5 truncate">
                    @if ($backUrl && $backLabel)
                        <a href="{{ $backUrl }}" class="hover:text-gray-800 transition-colors truncate">{{ $backLabel }}</a>
                    @elseif ($backLabel)
                        <span class="truncate">{{ $backLabel }}</span>
                    @endif
                    @if ($backLabel && $currentLabel)
                        <span class="text-gray-300 select-none">/</span>
                    @endif
                    @if ($currentLabel)
                        <span class="text-gray-400 truncate">{{ $currentLabel }}</span>
                    @endif
                </nav>
            @endif
            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                <h2 class="text-base sm:text-lg font-bold text-gray-900 tracking-tight truncate">{{ $title }}</h2>
                @isset($titleSuffix)
                    {{ $titleSuffix }}
                @endisset
            </div>
            @if ($description)
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">{{ $description }}</p>
            @endif
        </div>
    </div>
    @if (trim($slot) !== '')
        <div class="flex flex-wrap items-center gap-2 shrink-0">{{ $slot }}</div>
    @endif
</div>
