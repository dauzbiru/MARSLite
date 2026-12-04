@extends('layouts.admin')

@section('title', 'Checkin - ' . $gerai->nama_gerai)

@push('head')
<link rel="stylesheet" href="https://api.tomtom.com/maps-sdk-for-web/cdn/6.x/6.25.0/maps/maps.css" />
@endpush

@section('content')
<x-layout.page-header
    :title="$gerai->kode_gerai . ' - ' . $gerai->nama_gerai"
    :back-url="'/' . $prefix"
    back-label="Pilih Gerai"
    current-label="Check-in"
/>
<div class="w-full bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="px-4 sm:px-6 py-3.5 border-b border-gray-200 bg-gray-50/60">
        <h2 class="text-sm sm:text-base font-semibold text-gray-800">Check-in Gerai</h2>
    </div>

    <div class="px-4 sm:px-6 py-4">
        <div class="mb-4 p-3 bg-gray-50 rounded-lg">
            <p class="text-sm text-gray-700"><strong>Gerai:</strong> {{ $gerai->kode_gerai }} - {{ $gerai->nama_gerai }}</p>
            @if ($gerai->franchisee)<p class="text-sm text-gray-700 mt-1"><strong>Franchisee:</strong> {{ $gerai->franchisee }}</p>@endif
        </div>

        <form method="POST" action="/{{ $prefix }}/checkin/{{ $gerai->id }}" id="checkinForm" data-server-wib="{{ now()->format('Y-m-d H:i:s') }}">
            @csrf
            <input type="hidden" name="pairing" id="pairingField" value="{{ request('pairing') === '1' ? '1' : '0' }}">
            <input type="hidden" name="tz_offset" id="tzOffsetField" value="">
            <input type="hidden" name="latitude" id="latitudeField" value="">
            <input type="hidden" name="longitude" id="longitudeField" value="">

            <div class="mb-4">
                <label for="location" class="block text-sm font-medium text-gray-700 mb-1">Lokasi Checkin</label>
                <div id="map" class="relative z-10 w-full h-48 md:h-72 rounded-lg border border-gray-300 mb-2"></div>
                <div class="mars-mobile-stack flex gap-2">
                    <input type="text" name="location" id="location" required readonly
                        class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-blue-400 bg-gray-50"
                        placeholder="Mendeteksi lokasi...">
                    <button type="button" id="refreshLocation" class="px-3 py-2 text-sm font-medium rounded-lg whitespace-nowrap bg-blue-600 text-white hover:bg-blue-700 cursor-pointer">
                        Refresh
                    </button>
                </div>
                <p id="locationStatus" class="text-xs text-gray-400 mt-1"></p>
                @error('location')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mars-mobile-single-grid grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label for="tanggalInput" class="block text-sm font-medium text-gray-700 mb-1">Tanggal <span class="text-[10px] text-gray-400">(waktu setempat)</span></label>
                    <input type="date" name="checkin_at" id="tanggalInput" value="{{ now()->format('Y-m-d') }}" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-blue-400">
                </div>
                <div>
                    <label for="jamInput" class="block text-sm font-medium text-gray-700 mb-1">Jam</label>
                    <input type="text" id="jamInput" value="{{ now()->format('H:i:s') }}" readonly
                        class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm bg-gray-50 text-gray-600">
                </div>
            </div>

            @if ($prefix === 'monitoring' && $periods->isNotEmpty())
            <div class="mb-4">
                <label for="periode_label" class="block text-sm font-medium text-gray-700 mb-1">Periode Semester</label>
                <select name="periode_label" id="periode_label"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-blue-400">
                    <option value="">Pilih Periode</option>
                    @foreach ($periods as $p)
                        <option value="{{ $p->label }}" {{ $loop->last ? 'selected' : '' }}>
                            {{ $p->label }}
                        </option>
                    @endforeach
                </select>
                @error('periode_label')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>
            @elseif ($prefix === 'monitoring')
            <div class="mb-4 p-3 bg-amber-50 border border-amber-200 rounded-lg">
                <div class="mars-mobile-stack flex gap-2">
                    <svg class="w-5 h-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
                    <div>
                        <p class="text-sm font-semibold text-amber-800">Periode belum tersedia</p>
                        <p class="text-xs text-amber-700 mt-0.5">Periode semester tahun ini belum dibuat. Hubungi administrator untuk menambah periode di menu Periode Semester sebelum melakukan check-in.</p>
                    </div>
                </div>
            </div>
            @error('periode_label')
                <p class="text-xs text-red-500 mt-1 mb-4">{{ $message }}</p>
            @enderror
            @endif

            <button type="submit" @if($prefix === 'monitoring' && $periods->isEmpty()) disabled title="Periode belum tersedia" class="w-full px-4 py-2.5 text-sm font-medium rounded-lg bg-gray-300 text-gray-500 cursor-not-allowed" @else class="w-full px-4 py-2.5 text-sm font-medium rounded-lg active:scale-[0.98] transition-all bg-blue-600 text-white hover:bg-blue-700 cursor-pointer" @endif>
                Checkin
            </button>
        </form>
    </div>
</div>
@endsection

@php
    $checkinPayload = [
        'tomtomKey' => $tomtomKey ?? '',
        'existingPeriods' => $existingPeriods ?? [],
    ];
@endphp
<script type="application/json" id="monitoringCheckinData">@json($checkinPayload)</script>

@push('scripts')
<script src="https://api.tomtom.com/maps-sdk-for-web/cdn/6.x/6.25.0/maps/maps-web.min.js"></script>
<script src="https://api.tomtom.com/maps-sdk-for-web/cdn/6.x/6.25.0/services/services-web.min.js"></script>
<script src="{{ asset('js/pages/monitoring-checkin.js') }}?v={{ filemtime(public_path('js/pages/monitoring-checkin.js')) }}"></script>
@endpush


