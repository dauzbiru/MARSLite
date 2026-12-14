@extends('layouts.admin')

@php
    $temuanLabel = match($prefix) {
        'pra-monitoring' => 'Temuan Pra-Monitoring',
        're-monitoring' => 'Temuan Re-Monitoring',
        'evaluasi' => 'Temuan Evaluasi',
        default => 'Temuan Monitoring',
    };
@endphp

@section('title', $temuanLabel . ' - ' . $report->gerai->nama_gerai)

@section('content')
<div class="w-full">
    {{-- Header --}}
    <x-layout.page-header
        :title="$temuanLabel"
        :back-url="'/' . $prefix . '/' . $report->id . '/assessment'"
        back-label="Penilaian"
        :current-label="$report->gerai->kode_gerai . ' - ' . $report->gerai->nama_gerai"
    >
        <x-slot:titleSuffix>
            @if($report->is_pairing)
                <x-ui.badge variant="neutral" class="shrink-0">Pairing</x-ui.badge>
            @endif
            <span id="autosaveStatus" class="hidden shrink-0 whitespace-nowrap text-[10px] font-medium px-1.5 py-0.5 rounded border" aria-live="polite" aria-atomic="true"></span>
        </x-slot:titleSuffix>
    </x-layout.page-header>

    <form method="POST" action="/{{ $prefix }}/{{ $report->id }}/temuan" enctype="multipart/form-data">
        @csrf
        {{-- Major & Minor --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-3">
            <button type="button" class="dropdown-header w-full px-4 py-3.5 flex items-center justify-between cursor-pointer active:bg-gray-50 text-left" onclick="toggleDropdown(this)">
                <h3 class="text-sm font-semibold text-gray-800">Major & Minor</h3>
                <svg class="dropdown-chevron w-4 h-4 text-gray-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div class="dropdown-body px-4 pb-4 space-y-3 hidden">
                <div>
                    <label for="temuanMajor" class="block text-xs font-medium text-gray-500 mb-1">Major</label>
                    <textarea id="temuanMajor" name="major" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" oninput="autoGrow(this)">{{ old('major', $report->major ?? '-') }}</textarea>
                </div>
                <div>
                    <label for="temuanMinor" class="block text-xs font-medium text-gray-500 mb-1">Minor</label>
                    <textarea id="temuanMinor" name="minor" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" oninput="autoGrow(this)">{{ old('minor', $report->minor ?? '-') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Pengisian Temuan --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-3">
            <button type="button" class="dropdown-header w-full px-4 py-3.5 flex items-center justify-between cursor-pointer active:bg-gray-50 text-left" onclick="toggleDropdown(this)">
                <h3 class="text-sm font-semibold text-gray-800">Pengisian Temuan</h3>
                <svg class="dropdown-chevron w-4 h-4 text-gray-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div class="dropdown-body px-4 pb-4 space-y-3 hidden">
                @if ($prefix === 'pra-monitoring')
                <div>
                    <label for="temuanPengawas" class="block text-xs font-medium text-gray-500 mb-1">Pengawas</label>
                    <textarea id="temuanPengawas" name="pengawas" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="PS&#10;PS" oninput="autoGrow(this)">{{ old('pengawas', $report->pengawas ?? '') }}</textarea>
                </div>
                <div class="mars-mobile-single-grid grid grid-cols-2 gap-3">
                    <div>
                        <label for="temuanRataRataAj" class="block text-xs font-medium text-gray-500 mb-1">Rata-rata AJ</label>
                        <textarea id="temuanRataRataAj" name="rata_rata_aj" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="250" oninput="autoGrow(this)">{{ old('rata_rata_aj', $report->rata_rata_aj ?? '') }}</textarea>
                    </div>
                    <div>
                        <label for="temuanMesinOzon" class="block text-xs font-medium text-gray-500 mb-1">Mesin Ozon</label>
                        <textarea id="temuanMesinOzon" name="mesin_ozon" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="D 123" oninput="autoGrow(this)">{{ old('mesin_ozon', $report->mesin_ozon ?? '') }}</textarea>
                    </div>
                </div>
                @else
                <div class="mars-mobile-single-grid grid grid-cols-2 gap-3">
                    <div>
                        <label for="temuanPengawas" class="block text-xs font-medium text-gray-500 mb-1">Pengawas</label>
                        <textarea id="temuanPengawas" name="pengawas" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="PS&#10;PS" oninput="autoGrow(this)">{{ old('pengawas', $report->pengawas ?? '') }}</textarea>
                    </div>
                    <div>
                        <label for="temuanRataRataAj" class="block text-xs font-medium text-gray-500 mb-1">Rata-rata AJ</label>
                        <textarea id="temuanRataRataAj" name="rata_rata_aj" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="250" oninput="autoGrow(this)">{{ old('rata_rata_aj', $report->rata_rata_aj ?? '') }}</textarea>
                    </div>
                    <div>
                        <label for="temuanTds" class="block text-xs font-medium text-gray-500 mb-1">TDS</label>
                        <textarea id="temuanTds" name="tds" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="90/30" oninput="autoGrow(this)">{{ old('tds', $report->tds ?? '') }}</textarea>
                    </div>
                    <div>
                        <label for="temuanMesinOzon" class="block text-xs font-medium text-gray-500 mb-1">Mesin Ozon</label>
                        <textarea id="temuanMesinOzon" name="mesin_ozon" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="D 123" oninput="autoGrow(this)">{{ old('mesin_ozon', $report->mesin_ozon ?? '') }}</textarea>
                    </div>
                </div>
                @endif
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <label for="peringatanAwal" class="text-xs font-medium text-gray-500">Peringatan Awal</label>
                        <button type="button" id="btnCekTypo" onclick="cekTypo()" class="text-[10px] font-medium text-gray-700 bg-white border border-gray-300 rounded px-1.5 py-0.5 hover:bg-gray-50 cursor-pointer transition-colors">Lengkapi &amp; Cek Typo</button>
                        <span id="typoSpinner" class="hidden text-[10px] text-gray-500">AI memproses, mohon tunggu 3–10 detik...</span>
                    </div>
                    <textarea name="peringatan_awal" id="peringatanAwal" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" oninput="autoGrow(this)">{{ old('peringatan_awal', $report->peringatan_awal ?? '') }}</textarea>
                </div>
                <div>
                    <label for="temuanNote" class="block text-xs font-medium text-gray-500 mb-1">Note</label>
                    <textarea id="temuanNote" name="note" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" oninput="autoGrow(this)">{{ old('note', $report->note ?? '') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Checklist Tampilan Gerai --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-3">
            <button type="button" class="dropdown-header w-full px-4 py-3.5 flex items-center justify-between cursor-pointer active:bg-gray-50 text-left" onclick="toggleDropdown(this)">
                <h3 class="text-sm font-semibold text-gray-800">Checklist Tampilan Gerai</h3>
                <svg class="dropdown-chevron w-4 h-4 text-gray-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div class="dropdown-body px-4 pb-4 space-y-3 hidden">
                <div>
                    <label for="kondisiCat" class="block text-xs font-medium text-gray-500 mb-1">Kondisi Cat</label>
                    <textarea id="kondisiCat" name="kondisi_cat" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" oninput="autoGrow(this)">{{ old('kondisi_cat', $report->kondisi_cat ?? 'Baik') }}</textarea>
                </div>
                <div>
                    <label for="kondisiAwning" class="block text-xs font-medium text-gray-500 mb-1">Kondisi Awning</label>
                    <textarea id="kondisiAwning" name="kondisi_awning" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" oninput="autoGrow(this)">{{ old('kondisi_awning', $report->kondisi_awning ?? 'Baik') }}</textarea>
                </div>
                <div>
                    <label for="kondisiVinyl" class="block text-xs font-medium text-gray-500 mb-1">Kondisi Vinyl Reklame Dinding/Jalan</label>
                    <textarea id="kondisiVinyl" name="kondisi_vinyl" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" oninput="autoGrow(this)">{{ old('kondisi_vinyl', $report->kondisi_vinyl ?? 'Baik') }}</textarea>
                </div>
                <div>
                    <label for="kondisiStikerKaca" class="block text-xs font-medium text-gray-500 mb-1">Kondisi Stiker Kaca</label>
                    <textarea id="kondisiStikerKaca" name="kondisi_stiker_kaca" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" oninput="autoGrow(this)">{{ old('kondisi_stiker_kaca', $report->kondisi_stiker_kaca ?? 'Baik') }}</textarea>
                </div>
            </div>
        </div>

        @if (!empty($groupLabels) && $prefix !== 'pra-monitoring')
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-3">
            <button type="button" class="dropdown-header w-full px-4 py-3.5 flex items-center justify-between cursor-pointer active:bg-gray-50 text-left" onclick="toggleDropdown(this)">
                <h3 class="text-sm font-semibold text-gray-800">Penjelasan Formulir 2</h3>
                <svg class="dropdown-chevron w-4 h-4 text-gray-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div class="dropdown-body px-4 pb-4 space-y-3 hidden">
                @foreach ($groupLabels as $i => $label)
                    <div>
                        <label for="penjelasan2-{{ $i }}" class="block text-xs font-medium text-gray-500 mb-1">{{ $label }}</label>
                        <div class="relative">
                            <textarea id="penjelasan2-{{ $i }}" name="penjelasan_isi[{{ $label }}]" rows="1" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none overflow-hidden" placeholder="Ketik atau pilih penjelasan..." oninput="autoGrow(this)">{{ $penjelasanIsiByLabel[$label] ?? '' }}</textarea>
                            <ul class="suggest-list hidden absolute z-30 left-0 right-0 bg-white border border-gray-200 rounded-xl shadow-lg max-h-[200px] overflow-y-auto list-none p-0 m-0 mt-1"></ul>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        @if (count($zeroScoreItems) > 0)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-3">
            <button type="button" class="dropdown-header w-full px-4 py-3.5 flex items-center justify-between cursor-pointer active:bg-gray-50 text-left" onclick="toggleDropdown(this)">
                <h3 class="text-sm font-semibold text-gray-800">{{ $prefix === 'pra-monitoring' ? 'Penjelasan' : 'Penjelasan Formulir 3' }}</h3>
                <svg class="dropdown-chevron w-4 h-4 text-gray-400 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div class="dropdown-body px-4 pb-4 space-y-3 hidden">
                @foreach ($zeroScoreItems as $item)
                <div>
                    <label for="penjelasan3-{{ $item['id'] }}" class="block text-xs font-medium text-gray-500 mb-1">{{ $item['name'] }}</label>
                    <div class="relative" data-formulir="3">
                        <textarea id="penjelasan3-{{ $item['id'] }}" name="penjelasan_isi_3[{{ $item['id'] }}]" rows="1" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-none overflow-hidden" placeholder="Ketik atau pilih penjelasan..." oninput="autoGrow(this)">{{ $report->penjelasan_isi_3[$item['id']] ?? '' }}</textarea>
                        <ul class="suggest-list hidden absolute z-30 left-0 right-0 bg-white border border-gray-200 rounded-xl shadow-lg max-h-[200px] overflow-y-auto list-none p-0 m-0 mt-1"></ul>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- TTD --}}
        <div class="mars-mobile-single-grid grid grid-cols-2 gap-3 mb-5">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-4 py-3 bg-gray-50 border-b border-gray-100 text-center">
                    <h3 class="text-xs font-semibold text-gray-700">Tanda Tangan Petugas</h3>
                </div>
                <div class="p-4 text-center">
                    <label class="inline-block cursor-pointer">
                        <input type="file" name="ttd_petugas" accept="image/jpeg,image/png" class="hidden" onchange="compressImage(this)">
                        <span class="inline-block px-3 py-1.5 rounded-lg text-xs font-medium bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Pilih File</span>
                    </label>
                    <div class="mt-2 flex justify-center preview-container {{ $report->ttd_petugas ? '' : 'hidden' }}">
                        <img src="{{ $report->ttd_petugas ? asset('storage/' . $report->ttd_petugas) : '' }}" alt="Tanda tangan petugas" class="h-16 rounded-lg border preview-img">
                    </div>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-4 py-3 bg-gray-50 border-b border-gray-100 text-center">
                    <h3 class="text-xs font-semibold text-gray-700">Tanda Tangan Pimpinan</h3>
                </div>
                <div class="p-4 text-center">
                    <label class="inline-block cursor-pointer">
                        <input type="file" name="ttd_pimpinan" accept="image/jpeg,image/png" class="hidden" onchange="compressImage(this)">
                        <span class="inline-block px-3 py-1.5 rounded-lg text-xs font-medium bg-white border border-gray-300 text-gray-700 hover:bg-gray-50">Pilih File</span>
                    </label>
                    <div class="mt-2 flex justify-center preview-container {{ $report->ttd_pimpinan ? '' : 'hidden' }}">
                        <img src="{{ $report->ttd_pimpinan ? asset('storage/' . $report->ttd_pimpinan) : '' }}" alt="Tanda tangan pimpinan" class="h-16 rounded-lg border preview-img">
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition cursor-pointer">Simpan</button>
    </form>
</div>

@php
    $temuanPagePayload = [
        'prefix' => $prefix,
        'reportId' => $report->id,
        'penjelasanItems2' => $penjelasanItems->map(fn($i) => ['kondisi' => $i->kondisi, 'penjelasan' => $i->penjelasan])->values(),
        'penjelasanItems3' => $penjelasanItems3->map(fn($i) => ['kondisi' => $i->kondisi, 'penjelasan' => $i->penjelasan])->values(),
    ];
@endphp
<script type="application/json" id="monitoringTemuanData">@json($temuanPagePayload)</script>
@endsection

@push('scripts')
<script src="{{ asset('js/pages/monitoring-temuan.js') }}?v={{ filemtime(public_path('js/pages/monitoring-temuan.js')) }}"></script>
@endpush
