@extends('layouts.admin')

@section('title', 'Laporan - ' . $report->gerai->nama_gerai)

@section('content')
@php
    $readOnlyDetail = auth()->user()->isReadOnly();
    $waTypeLabel = match ($prefix) {
        'pra-monitoring' => 'Pra Monitoring',
        're-monitoring' => 'Re Monitoring',
        default => 'Monitoring',
    };
    $reportListUrl = route('sync.index');
    $reportPermModule = match ($prefix) {
        'pra-monitoring' => 'report_pra_monitoring',
        're-monitoring' => 'report_re_monitoring',
        default => 'report_monitoring',
    };
    $canEditReportInfo = auth()->user()->canAction($reportPermModule, 'edit_info');
@endphp

<x-layout.page-header
    :title="$report->gerai->kode_gerai . ' - ' . $report->gerai->nama_gerai"
    :back-url="$reportListUrl"
    back-label="Riwayat & Sync"
    :current-label="'Detail Laporan ' . $waTypeLabel"
>
    <x-slot:titleSuffix>
        @if($report->is_pairing)
            <x-ui.badge variant="neutral">Pairing</x-ui.badge>
        @endif
        @if ($report->synced_at)
            <x-ui.badge variant="success">Tersinkron</x-ui.badge>
        @else
            <x-ui.badge variant="warning">Belum Sync</x-ui.badge>
        @endif
    </x-slot:titleSuffix>
    @unless ($readOnlyDetail)
        @include('monitoring.partials.show-actions')
    @endunless
</x-layout.page-header>

@if (! $readOnlyDetail)
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-4">
    <div class="px-4 sm:px-6 py-3 border-b border-gray-200 bg-gray-50">
        <h3 class="text-sm font-semibold text-gray-700">Informasi Laporan</h3>
    </div>
    <div class="overflow-x-auto">
    <table class="w-full">
        <tbody class="divide-y divide-gray-200">
            <tr>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm font-medium text-gray-500 w-1/3">Kode Gerai</td>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm text-gray-800">{{ $report->gerai->kode_gerai }}</td>
            </tr>
            <tr>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm font-medium text-gray-500">Nama Gerai</td>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm text-gray-800">{{ $report->gerai->nama_gerai }}</td>
            </tr>
            <tr>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm font-medium text-gray-500">Franchisee</td>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm text-gray-800">{{ $report->gerai->franchisee }}</td>
            </tr>
            <tr>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm font-medium text-gray-500">Lokasi Checkin</td>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm text-gray-800">{{ $report->location }}</td>
            </tr>
            <tr>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm font-medium text-gray-500">Checkin</td>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm text-gray-800 tabular-nums">
                    {{ $report->checkin_at->format('d-m-Y H:i:s') }}
                    @if ($canEditReportInfo)
                        <button type="button" onclick="openInfoEdit('checkin')" class="ml-2 align-middle text-gray-400 hover:text-blue-600 transition-colors cursor-pointer" title="Edit Checkin" aria-label="Edit Checkin">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm font-medium text-gray-500">Submit</td>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm text-gray-800 tabular-nums">
                    {{ $report->submit_at ? $report->submit_at->format('d-m-Y H:i:s') : '-' }}
                    @if ($canEditReportInfo)
                        <button type="button" onclick="openInfoEdit('submit')" class="ml-2 align-middle text-gray-400 hover:text-blue-600 transition-colors cursor-pointer" title="Edit Submit" aria-label="Edit Submit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm font-medium text-gray-500">Petugas</td>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm text-gray-800">{{ $report->petugas_display }}</td>
            </tr>
            @if (in_array($prefix, ['monitoring', 'pra-monitoring'], true))
            <tr>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm font-medium text-gray-500">Status</td>
                <td class="px-4 sm:px-6 py-3 text-xs sm:text-sm text-gray-800">
                    {{ $report->is_pairing ? 'Pairing' : 'Non-Pairing' }}
                    @if ($canEditReportInfo)
                        <button type="button" onclick="openInfoEdit('pairing')" class="ml-2 align-middle text-gray-400 hover:text-blue-600 transition-colors cursor-pointer" title="Edit Status Pairing" aria-label="Edit Status Pairing">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                    @endif
                </td>
            </tr>
            @endif
        </tbody>
    </table>
    </div>
</div>

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-4">
    <div class="px-4 sm:px-6 py-3 border-b border-gray-200 bg-gray-50">
        <h3 class="text-sm font-semibold text-gray-700">Total Nilai</h3>
    </div>
    <div class="p-4 sm:p-5 tabular-nums">
        <p class="text-2xl font-bold text-blue-600">{{ $totalScore }}</p>
        <p class="text-lg font-semibold {{ $totalGradeClass }}">Grade: {{ $totalGrade }}</p>
    </div>
</div>
@endif

@include('monitoring.partials.show-temuan')

@if (! $readOnlyDetail)
@forelse ($filteredCategories as $cat)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-4">
        <div class="px-4 sm:px-6 py-3 border-b border-gray-200 bg-gray-50">
            <h3 class="text-sm font-semibold text-gray-700">{{ $cat->name }}</h3>
        </div>

        @if ($cat->items->isNotEmpty())
            <div class="divide-y divide-gray-100">
                @foreach ($cat->items as $item)
                    @php
                        $r = $results->get($item->id);
                        $count = $item->criteria->count();
                        $interval = $item->bobot && $count > 1 ? $item->bobot / ($count - 1) : null;
                    @endphp
                    <div class="p-4 sm:p-5">
                        <p class="text-sm font-medium text-gray-800">{{ $loop->iteration }}. {{ $item->name }}</p>
                        <p class="text-xs text-gray-500 mt-1">
                            Nilai: <strong class="text-blue-600">{{ $r && $r->criterion ? $r->criterion->description : '-' }}</strong>
                            @if ($r && $r->criterion && $interval !== null)
                                @php $selectedIdx = $item->criteria->search(fn($c) => $c->id === $r->criterion_id) @endphp
                                @if ($selectedIdx !== false)
                                    <span class="text-gray-400 ml-1">({{ $item->bobot - ($interval * $selectedIdx) }})</span>
                                @endif
                            @endif
                        </p>
                        @if ($r && $r->notes)
                            <p class="text-xs text-gray-400 mt-0.5">Catatan: {{ $r->notes }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-4 text-sm text-gray-400 italic">Belum ada item.</div>
        @endif
    </div>
@empty
    <x-ui.empty-state title="Belum ada kategori penilaian." />
@endforelse
@endif

@include('monitoring.partials.show-modals')
@endsection

@if ($prefix !== 'evaluasi')
@push('scripts')
<script src="{{ asset('js/pages/monitoring-show.js') }}?v={{ filemtime(public_path('js/pages/monitoring-show.js')) }}"></script>
@endpush
@endif
