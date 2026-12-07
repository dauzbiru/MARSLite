@if ($report->major || $report->minor)
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-4">
        <div class="px-4 sm:px-6 py-3 border-b border-gray-200 bg-gray-50">
            <h3 class="text-sm font-semibold text-gray-700">{{ $prefix === 'evaluasi' ? 'Temuan Evaluasi' : ($prefix === 'pra-monitoring' ? 'Temuan Pra-Monitoring' : ($prefix === 're-monitoring' ? 'Temuan Re-Monitoring' : 'Temuan Monitoring')) }}</h3>
        </div>
        <div class="p-4 sm:p-5 space-y-3">
            @if ($report->major)
                <div>
                    <p class="text-xs font-medium text-gray-500">Major</p>
                    <p class="text-sm text-gray-800 whitespace-pre-wrap break-words">{{ $report->major }}</p>
                </div>
            @endif
            @if ($report->minor)
                <div>
                    <p class="text-xs font-medium text-gray-500">Minor</p>
                    <p class="text-sm text-gray-800 whitespace-pre-wrap break-words">{{ $report->minor }}</p>
                </div>
            @endif
            @if ($report->pengawas || $report->rata_rata_aj || ($report->tds && $prefix !== 'pra-monitoring') || $report->mesin_ozon || $report->peringatan_awal || $report->note || $report->kondisi_cat || $report->kondisi_awning || $report->kondisi_vinyl || $report->kondisi_stiker_kaca)
                <div class="text-sm text-gray-800">
                    <p class="text-xs font-medium text-gray-500 mb-1">Peringatan Awal:</p>
                    @if ($report->pengawas)
                        <div class="my-0 whitespace-pre-wrap break-words">{{ $report->pengawas }}</div>
                    @endif
                    @if ($report->rata_rata_aj)
                        <p class="my-0">Rerata AJ ± {{ $report->rata_rata_aj }} gln/hr</p>
                    @endif
                    @if ($report->tds && $prefix !== 'pra-monitoring')
                        @php $tdsDisplay = str_replace('/', ' ppm/', $report->tds) . (str_contains($report->tds, '/') ? '°C' : ''); @endphp
                        <p class="my-0">TDS: {{ $tdsDisplay }}</p>
                    @endif
                    @if ($report->mesin_ozon)
                        <p class="my-0">MO: {{ $report->mesin_ozon }}</p>
                    @endif
                    @if ($report->peringatan_awal)
                        <div class="mt-4 mb-0 whitespace-pre-wrap break-words">{{ $report->peringatan_awal }}</div>
                    @endif
                    @if ($report->note)
                        <p class="mt-4 mb-0">Note:</p>
                        <div class="my-0 whitespace-pre-wrap break-words">{{ collect(preg_split('/\r?\n/', $report->note))->filter(fn($l) => trim($l) !== '')->map(fn($l) => preg_replace('/^-(?=[^\s-])/', '- ', trim($l)))->implode("\n") }}</div>
                    @endif
                    @if ($report->kondisi_cat || $report->kondisi_awning || $report->kondisi_vinyl || $report->kondisi_stiker_kaca)
                        <p class="mt-4 mb-0">Checklist tampilan gerai:</p>
                        <p class="my-0">Kondisi cat: {{ $report->kondisi_cat ?: 'Baik' }}</p>
                        <p class="my-0">Kondisi awning: {{ $report->kondisi_awning ?: 'Baik' }}</p>
                        <p class="my-0">Kondisi vinyl reklame dinding/jalan: {{ $report->kondisi_vinyl ?: 'Baik' }}</p>
                        <p class="my-0">Kondisi stiker kaca: {{ $report->kondisi_stiker_kaca ?: 'Baik' }}</p>
                    @endif
                </div>
            @endif
            @php
                $penjelasanIsi = $report->penjelasan_isi ?? [];
            @endphp
            {{-- Role read-only (manajemen/trainer) hanya sampai "Checklist tampilan gerai". --}}
            @if (! $readOnlyDetail)
            @if ($prefix !== 'pra-monitoring' && !empty(array_filter($penjelasanIsi)))
                <div class="space-y-2 mb-4">
                    <p class="text-xs font-medium text-gray-500">Penjelasan Formulir 2</p>
                    @foreach (array_values($penjelasanIsi) as $teks)
                        @if (trim($teks))
                            <p class="text-sm text-gray-800">{{ $loop->iteration }}. {{ $teks }}</p>
                        @endif
                    @endforeach
                </div>
            @endif
            @php
                $penjelasanIsi3 = $report->penjelasan_isi_3 ?? [];
                $showF3 = false;
                if (!empty($penjelasanIsi3) && is_array($penjelasanIsi3)) {
                    foreach ($filteredCategories as $cat) {
                        foreach ($cat->items as $item) {
                            if (!$item->bobot || $item->criteria->count() <= 1) continue;
                            $r = $results->get($item->id);
                            if (!$r || !$r->criterion_id) continue;
                            $idx = $item->criteria->search(fn($c) => $c->id === $r->criterion_id);
                            if ($idx === $item->criteria->count() - 1 && !empty(trim($penjelasanIsi3[$item->id] ?? ''))) {
                                $showF3 = true;
                                break 2;
                            }
                        }
                    }
                }
            @endphp
            @if ($showF3)
                <div class="space-y-2 mb-4">
                    <p class="text-xs font-medium text-gray-500">{{ $prefix === 'pra-monitoring' ? 'Penjelasan' : 'Penjelasan Formulir 3' }}</p>
                    @foreach ($penjelasanIsi3 as $itemId => $teks)
                        @if (trim($teks))
                            <p class="text-sm text-gray-800">{{ $loop->iteration }}. {{ $teks }}</p>
                        @endif
                    @endforeach
                </div>
            @endif
            <div class="grid grid-cols-2 gap-6">
                <div>
                    <p class="text-xs font-medium mb-1">TTD Petugas</p>
                    @if ($report->ttd_petugas)
                        <img src="{{ asset('storage/' . $report->ttd_petugas) }}" class="h-16 w-auto rounded border">
                    @else
                        <p class="text-sm italic">Belum ada</p>
                    @endif
                </div>
                <div class="text-right">
                    <p class="text-xs font-medium mb-1">TTD Pimpinan</p>
                    @if ($report->ttd_pimpinan)
                        <img src="{{ asset('storage/' . $report->ttd_pimpinan) }}" class="h-16 w-auto rounded border ml-auto">
                    @else
                        <p class="text-sm italic">Belum ada</p>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>
@endif
