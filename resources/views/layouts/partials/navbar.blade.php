{{-- Navbar atas MARSLite: burger, judul, kamera temuan (halaman penilaian), Buat Laporan. --}}
@php
    $createReportLinks = [
        ['/monitoring', 'Monitoring'],
        ['/pra-monitoring', 'Pra-Monitoring'],
        ['/re-monitoring', 'Re-Monitoring'],
    ];
@endphp
<header class="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-gray-200 shadow-sm h-14 flex items-center px-4 lg:px-6 gap-2 sm:gap-3 shrink-0">
    <button onclick="toggleSidebar()" aria-label="Buka navigasi" aria-expanded="false" aria-controls="sidebar" id="burgerBtn"
        class="text-gray-600 hover:text-gray-800 shrink-0 relative w-6 h-6 transition-opacity duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded">
        <span class="absolute left-0 top-0 w-full h-[2px] bg-current rounded transition-transform duration-300" id="burgerTop"></span>
        <span class="absolute left-0 top-1/2 -mt-[1px] w-full h-[2px] bg-current rounded transition-opacity duration-300" id="burgerMid"></span>
        <span class="absolute left-0 bottom-0 w-full h-[2px] bg-current rounded transition-transform duration-300" id="burgerBot"></span>
    </button>

    <h1 id="navbarMars" class="min-w-0 flex items-center gap-2 text-lg font-semibold text-gray-900 tracking-tight truncate transition-all duration-300">
        MARSLite
        <small class="text-xs font-normal text-gray-400 hidden sm:inline">Formulir Cadangan</small>
    </h1>

    <div class="ml-auto flex items-center gap-2 shrink-0">
        @if ($isAssessmentPage && $assessmentId && $assessmentType && ! $assessmentSubmitted)
            <button type="button" onclick="openTemuanGeraiModal()" aria-label="Foto Temuan Gerai" title="Foto Temuan Gerai"
                class="relative p-1.5 rounded-md text-gray-500 hover:text-blue-700 hover:bg-gray-100">
                <x-ui.icon name="camera" class="w-5 h-5" />
            </button>
        @endif

        @unless ($isAssessmentPage)
            @include('layouts.partials.notif-dropdown')

            <div class="relative" id="buatLaporanWrapper">
                <button type="button" onclick="toggleBuatLaporan()" aria-label="Buat laporan"
                    class="flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40">
                    <x-ui.icon name="plus" class="w-4 h-4" />
                    <span class="hidden sm:inline">Buat Laporan</span>
                </button>
                <div id="buatLaporanDropdown" class="hidden absolute right-0 top-full mt-1 w-52 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-30">
                    @foreach ($createReportLinks as [$url, $label])
                        <a href="{{ $url }}" class="flex items-center gap-2 px-4 py-2.5 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700">
                            <x-ui.icon name="plus" class="w-4 h-4" />
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endunless
    </div>
</header>
