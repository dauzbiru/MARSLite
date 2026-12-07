@extends('layouts.admin')

@section('title', 'Buat Laporan - Pilih Gerai')

@section('content')
<div class="bg-white rounded-xl border border-gray-200 shadow-sm">
    <div class="mars-mobile-toolbar sticky top-14 bg-white z-20 px-4 sm:px-6 py-4 border-b border-gray-200 rounded-t-xl flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <h2 class="text-base sm:text-lg font-semibold text-gray-800">Buat {{ $prefix === 'pra-monitoring' ? 'Pra-Monitoring' : ($prefix === 're-monitoring' ? 'Re-Monitoring' : ($prefix === 'evaluasi' ? 'Evaluasi' : 'Monitoring')) }}</h2>
            @if ($prefix === 'monitoring' || $prefix === 'pra-monitoring')
            <span class="text-xs font-medium text-gray-500">Pairing</span>
            <button type="button" id="toggleAllGerai" onclick="toggleGeraiFilter()" role="switch" aria-checked="false" aria-label="Tampilkan semua gerai" class="relative inline-flex h-6 w-12 items-center rounded-full border-0 bg-gray-300 p-0 outline-none transition-colors cursor-pointer">
                <span id="toggleLabelOff" class="pointer-events-none absolute right-[7px] text-[10px] font-bold leading-6 text-white opacity-100 transition-opacity">OFF</span>
                <span id="toggleLabelOn" class="pointer-events-none absolute left-[7px] text-[10px] font-bold leading-6 text-white opacity-0 transition-opacity">ON</span>
                <span id="toggleDot" class="absolute left-0.5 inline-block h-5 w-5 rounded-full bg-white shadow transition-transform duration-200"></span>
            </button>
            @endif
        </div>
        <div class="mars-mobile-search relative flex items-center">
            <input type="text" id="searchGerai" data-mars-search placeholder="Cari gerai..." aria-label="Cari gerai"
                class="w-0 px-0 py-2 border-0 text-sm focus:outline-none transition-all duration-200 ease-in-out rounded-lg opacity-0 pointer-events-none sm:absolute sm:right-full sm:mr-2"
                autocomplete="off" oninput="filterGerai(this.value)">
            <button type="button" onclick="toggleSearch('searchGerai', this)" aria-label="Toggle pencarian" class="shrink-0 p-2 text-gray-500 hover:text-gray-700 rounded-lg hover:bg-gray-100 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </button>
            <ul id="selectGeraiSuggest" class="hidden mt-1 bg-white border border-gray-200 rounded-xl shadow-lg z-30 max-h-60 overflow-y-auto list-none p-0 w-64"></ul>
        </div>
    </div>

    <div class="p-4 md:p-0 md:max-h-[calc(100vh-200px)] md:overflow-auto">
        <table class="mars-table-medium w-full table-fixed mars-table-cards tabular-nums">
            <colgroup>
                <col class="w-[120px]">
                <col>
                <col>
            </colgroup>
            <thead>
                <tr class="bg-gray-50 text-left text-xs sm:text-sm font-medium text-gray-500 uppercase tracking-wider sticky top-0 z-10">
                    <th class="px-4 sm:px-6 py-3">Kode</th>
                    <th class="px-4 sm:px-6 py-3">Nama Gerai</th>
                    <th class="px-4 sm:px-6 py-3"></th>
                </tr>
            </thead>
            <tbody id="geraiTableBody" class="divide-y divide-gray-200">
                @forelse ($gerais as $g)
                    @if (isset($pendingByOthers[$g->id]))
                        <tr class="hover:bg-gray-50 bg-orange-50" data-active="{{ $g->is_active ? '1' : '0' }}" data-pending="1" data-pending-user="{{ $pendingByOthers[$g->id] }}" data-gerai-id="{{ $g->id }}">
                            <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm font-medium text-orange-400" data-label="Kode">{{ $g->kode_gerai }}</td>
                            <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm text-orange-400" data-label="Nama Gerai">{{ $g->nama_gerai }}</td>
                            <td class="px-4 sm:px-6 py-3 text-right"><span class="text-xs text-orange-500 font-medium pending-label">Sedang dikerjakan: {{ $pendingByOthers[$g->id] }}</span><span class="text-gray-400 normal-label hidden"><svg class="w-4 h-4 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg></span></td>
                        </tr>
                    @else
                        @if ($prefix === 'evaluasi')
                        <tr class="hover:bg-blue-50 active:bg-blue-200 cursor-pointer transition-colors {{ $g->is_active ? '' : 'opacity-50' }}" data-active="{{ $g->is_active ? '1' : '0' }}" tabindex="0" role="button" aria-label="Buat laporan evaluasi untuk {{ $g->kode_gerai }} - {{ $g->nama_gerai }}" onclick="showConfirm(@js('Buat laporan evaluasi untuk ' . $g->kode_gerai . ' - ' . $g->nama_gerai . '?'), function(){ marsPostEvaluasi(@js($g->id)); })" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                        @else
                        <tr class="hover:bg-blue-50 active:bg-blue-200 cursor-pointer transition-colors {{ $g->is_active ? '' : 'opacity-50' }}" data-active="{{ $g->is_active ? '1' : '0' }}" tabindex="0" role="link" aria-label="Buat laporan untuk {{ $g->kode_gerai }} - {{ $g->nama_gerai }}" onclick="window.location='/{{ $prefix }}/checkin/{{ $g->id }}'" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.location='/{{ $prefix }}/checkin/{{ $g->id }}';}">
                        @endif
                            <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm font-medium text-gray-800" data-label="Kode">{{ $g->kode_gerai }}</td>
                            <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm text-gray-600" data-label="Nama Gerai">{{ $g->nama_gerai }}</td>
                            <td class="px-4 sm:px-6 py-3 text-right text-gray-400"><svg class="w-4 h-4 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg></td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="3" class="px-4 sm:px-6 py-4">
                            <x-ui.empty-state title="Belum ada data gerai." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@php
    $selectGeraiPayload = [
        'prefix' => $prefix,
        'suggestData' => $gerais->map(fn($g) => [
            'search' => $g->kode_gerai . ' ' . $g->nama_gerai,
            'primary' => $g->kode_gerai,
            'secondary' => $g->nama_gerai,
        ])->values(),
    ];
@endphp
<script type="application/json" id="monitoringSelectGeraiData">@json($selectGeraiPayload)</script>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/monitoring-select-gerai.js') }}?v={{ filemtime(public_path('js/pages/monitoring-select-gerai.js')) }}"></script>
@endpush
