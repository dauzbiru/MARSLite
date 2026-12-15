{{-- FAB Speed Dial (Kirim WA via link wa.me, Edit, Hapus) --}}
@php
    $canManageReport = $report->user_id === auth()->id() || auth()->user()->isSuperAdmin();
@endphp
<div id="fabMenu" class="fixed bottom-6 right-6 z-30 flex flex-col items-center gap-3">
    <div id="fabActions" class="flex flex-col items-center gap-3 transition-all duration-200 ease-in-out opacity-0 scale-0 pointer-events-none">
        <button type="button" onclick="showPdfModal(); closeFab()" aria-label="Download PDF Laporan Sementara"
            class="w-12 h-12 bg-white hover:bg-gray-50 text-red-600 border border-gray-200 rounded-full shadow-lg flex items-center justify-center relative cursor-pointer transition-colors">
            <x-ui.icon name="document-download" class="w-5 h-5" />
            <span class="absolute right-full mr-3 bg-gray-800 text-white text-xs px-2 py-1 rounded whitespace-nowrap">PDF</span>
        </button>

        <button type="button" onclick="showWaModal(); closeFab()" aria-label="Kirim via WhatsApp"
            class="w-12 h-12 bg-emerald-600 hover:bg-emerald-700 text-white rounded-full shadow-lg flex items-center justify-center relative cursor-pointer transition-colors">
            <x-ui.icon name="whatsapp" class="w-5 h-5" />
            <span class="absolute right-full mr-3 bg-gray-800 text-white text-xs px-2 py-1 rounded whitespace-nowrap">WhatsApp</span>
        </button>

        @if ($canManageReport && ! $report->synced_at && ! $report->isLocked())
            <form method="POST" action="/{{ $prefix }}/{{ $report->id }}/start-edit" onclick="closeFab()" class="relative">
                @csrf
                <button type="submit" aria-label="{{ $report->editing_user_id === auth()->id() ? 'Lanjutkan Edit' : 'Edit laporan' }}"
                    class="w-12 h-12 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-full shadow-lg flex items-center justify-center relative cursor-pointer transition-colors">
                    <x-ui.icon name="pencil" class="w-5 h-5" />
                    <span class="absolute right-full mr-3 bg-gray-800 text-white text-xs px-2 py-1 rounded whitespace-nowrap">{{ $report->editing_user_id === auth()->id() ? 'Lanjutkan Edit' : 'Edit' }}</span>
                </button>
            </form>
        @endif

        @if ($canManageReport)
            <form method="POST" action="/{{ $prefix }}/{{ $report->id }}" class="relative"
                onsubmit="var f = this; closeFab(); showConfirm('Hapus laporan ini secara permanen dari MARSLite?', function () { f.submit(); }); return false;">
                @csrf
                @method('DELETE')
                <input type="hidden" name="_from" value="detail">
                <button type="submit" aria-label="Hapus laporan"
                    class="w-12 h-12 bg-red-600 hover:bg-red-700 text-white rounded-full shadow-lg flex items-center justify-center relative cursor-pointer transition-colors">
                    <x-ui.icon name="trash" class="w-5 h-5" />
                    <span class="absolute right-full mr-3 bg-gray-800 text-white text-xs px-2 py-1 rounded whitespace-nowrap">Hapus</span>
                </button>
            </form>
        @endif
    </div>

    <button type="button" id="fabToggle" aria-label="Menu aksi laporan"
        class="w-14 h-14 rounded-full shadow-lg flex items-center justify-center transition-transform duration-200 bg-blue-600 text-white hover:bg-blue-700 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40">
        <svg id="fabIcon" class="w-7 h-7 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
            <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
        </svg>
    </button>
</div>

@if ($canEditReportInfo ?? auth()->user()->isSuperAdmin())
<x-ui.modal id="infoEditModal" title="Edit Informasi Laporan" maxWidth="max-w-sm" onClose="closeInfoEdit()">
    <form id="infoEditForm" method="POST" action="/{{ $prefix }}/{{ $report->id }}/info">
        @csrf
        @method('PUT')
        <div class="mb-4" id="infoFieldCheckin">
            <label for="infoCheckin" class="block text-sm font-medium text-gray-700 mb-1">Checkin</label>
            <input type="text" name="checkin_at" id="infoCheckin" autocomplete="off"
                class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/30 focus:border-blue-500">
        </div>
        <div class="mb-6" id="infoFieldSubmit">
            <label for="infoSubmit" class="block text-sm font-medium text-gray-700 mb-1">Submit</label>
            <input type="text" name="submit_at" id="infoSubmit" autocomplete="off"
                class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/30 focus:border-blue-500">
        </div>
        @if (in_array($prefix, ['monitoring', 'pra-monitoring'], true))
        <div class="mb-2">
            <label for="infoIsPairing" class="block text-sm font-medium text-gray-700 mb-1">Status Laporan</label>
            <select id="infoIsPairing" name="is_pairing" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/30 focus:border-blue-500">
                <option value="0" @selected(! $report->is_pairing)>Non-Pairing</option>
                <option value="1" @selected($report->is_pairing)>Pairing</option>
            </select>
        </div>
        @endif
    </form>

    <x-slot:footer>
        <x-ui.button type="button" variant="secondary" onclick="closeInfoEdit()">Batal</x-ui.button>
        <x-ui.button type="submit" form="infoEditForm" variant="primary">Simpan</x-ui.button>
    </x-slot:footer>
</x-ui.modal>
@endif

<x-ui.modal id="pdfModal" title="Download PDF Laporan Sementara" subtitle="Apakah laporan ini perlu ditandai sebagai revisi?" maxWidth="max-w-sm" onClose="closePdfModal()">
    <x-slot:footer>
        <x-ui.button type="button" variant="secondary" onclick="downloadPdf(1)">Revisi</x-ui.button>
        <x-ui.button type="button" variant="primary" onclick="downloadPdf(0)">Tidak Revisi</x-ui.button>
    </x-slot:footer>
</x-ui.modal>

<x-ui.modal id="waModal" title="Kirim via WhatsApp" subtitle="Cari gerai/PG atau ketik nomor tujuan untuk membuka tautan WhatsApp." maxWidth="max-w-sm" onClose="closeWaModal()">
    <div class="relative mb-3">
        <label for="waSearch" class="sr-only">Cari gerai atau PG</label>
        <input type="text" id="waSearch" placeholder="Cari gerai atau PG..." autocomplete="off"
            class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/30 focus:border-blue-500">
        <div id="waDropdown" class="absolute z-30 w-full bg-white border border-gray-200 rounded-lg mt-1 max-h-48 overflow-y-auto hidden shadow-lg"></div>
    </div>
    <div>
        <label for="waNumber" class="block text-xs font-medium text-gray-500 mb-1">Nomor Telepon</label>
        <input type="text" id="waNumber" placeholder="08xxxxxxxxxx"
            class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/30 focus:border-blue-500">
        <p id="waError" class="hidden text-xs text-red-600 mt-1">Masukkan nomor WhatsApp yang valid (minimal 8 digit).</p>
    </div>

    <x-slot:footer>
        <x-ui.button type="button" variant="secondary" onclick="closeWaModal()">Batal</x-ui.button>
        <button type="button" id="waSendButton" onclick="sendWa()"
            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white transition-colors cursor-pointer">
            <x-ui.icon name="whatsapp" class="w-4 h-4 shrink-0" />
            Buka WhatsApp
        </button>
    </x-slot:footer>
</x-ui.modal>

@php
    $allContacts = collect($allGerais ?? [])
        ->filter(fn ($g) => ! empty($g->no_telepon))
        ->map(fn ($g) => [
            'tipe' => 'Gerai',
            'kode' => (string) ($g->kode_gerai ?? ''),
            'nama' => (string) ($g->nama_gerai ?? ''),
            'franchisee' => (string) ($g->franchisee ?? ''),
            'no_telepon' => (string) $g->no_telepon,
        ])
        ->concat(
            collect($allPgs ?? [])
                ->filter(fn ($p) => ! empty($p->no_telepon))
                ->map(fn ($p) => [
                    'tipe' => 'PG',
                    'kode' => (string) ($p->kota ?? ''),
                    'nama' => (string) ($p->nama_pg ?? ''),
                    'franchisee' => '',
                    'no_telepon' => (string) $p->no_telepon,
                ])
        )
        ->values()
        ->all();

    $monitoringShowPayload = [
        'geraiName' => $report->gerai->kode_gerai . ' - ' . $report->gerai->nama_gerai,
        'tgl' => $report->checkin_at->format('d-m-Y'),
        'prefixTitle' => ucfirst(str_replace('-', ' ', $prefix)),
        'pdfUrl' => "/{$prefix}/{$report->id}/pdf",
        'waBotEnabled' => false,
        'waTypeLabel' => $waTypeLabel,
        'waBotStatusUrl' => '',
        'waQueueUrl' => '',
        'allContacts' => $allContacts,
        'checkinVal' => $report->checkin_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        'submitVal' => $report->submit_at ? $report->submit_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
    ];
@endphp
<script type="application/json" id="monitoringShowData">@json($monitoringShowPayload)</script>
