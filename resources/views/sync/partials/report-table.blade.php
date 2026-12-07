{{-- Tabel laporan lokal: desktop berupa tabel, mobile berupa kartu. --}}
<div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
    @if ($reports->isEmpty())
        <div class="px-4 py-12 text-center">
            <p class="text-sm font-medium text-gray-700">
                {{ $filterType !== 'all' || $filterStatus !== 'all' ? 'Tidak ada laporan sesuai filter.' : 'Belum ada laporan yang disubmit di server cadangan.' }}
            </p>
            <p class="mt-1 text-xs text-gray-500">Laporan yang sudah disubmit akan muncul di sini dan siap dikirim ke MARS utama.</p>
        </div>
    @else
        {{-- Desktop --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50/80">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Jenis</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Gerai</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Petugas</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Nilai</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Submit</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($reports as $report)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">{{ $report->type_label }}</td>
                            <td class="px-4 py-3 text-sm">
                                <span class="font-medium text-gray-900">{{ $report->kode_gerai }}</span>
                                <span class="text-gray-500">· {{ $report->gerai_name }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">{{ $report->petugas }}</td>
                            <td class="px-4 py-3 text-sm text-right text-gray-900 tabular-nums whitespace-nowrap">{{ $report->nilai ?? '-' }} <span class="text-gray-500">({{ $report->grade ?? '-' }})</span></td>
                            <td class="px-4 py-3 text-sm text-gray-500 tabular-nums whitespace-nowrap">{{ $report->submit_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-center">@include('sync.partials.status-badge', ['report' => $report])</td>
                            <td class="px-4 py-3 text-right">
                                <x-ui.button :href="url('/' . $report->prefix . '/' . $report->id)" variant="secondary" size="sm">Detail</x-ui.button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile --}}
        <ul class="md:hidden divide-y divide-gray-100">
            @foreach ($reports as $report)
                <li>
                    <a href="{{ url('/' . $report->prefix . '/' . $report->id) }}" class="block px-4 py-3 hover:bg-gray-50">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-gray-900 truncate">{{ $report->kode_gerai }} · {{ $report->gerai_name }}</p>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $report->type_label }} · {{ $report->petugas }}</p>
                                <p class="text-xs text-gray-500 mt-0.5 tabular-nums">{{ $report->submit_at?->format('d/m/Y H:i') }} · Nilai {{ $report->nilai ?? '-' }} ({{ $report->grade ?? '-' }})</p>
                            </div>
                            <div class="shrink-0">@include('sync.partials.status-badge', ['report' => $report])</div>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
