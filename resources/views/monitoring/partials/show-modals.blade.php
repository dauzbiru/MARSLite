@if ($prefix !== 'evaluasi' && ! $readOnlyDetail)
{{-- FAB Speed Dial --}}
<div id="fabMenu" class="fixed bottom-6 right-6 z-30 flex flex-col items-center gap-3">
    <div id="fabActions" class="flex flex-col items-center gap-3 transition-all duration-200 ease-in-out opacity-0 scale-0 pointer-events-none">
        <button type="button" onclick="showPdfModal(); closeFab()" aria-label="Download PDF"
            class="w-12 h-12 btn-pdf rounded-full shadow-lg flex items-center justify-center text-xs font-medium relative cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
            <span class="absolute right-full mr-3 bg-gray-800 text-white text-xs px-2 py-1 rounded whitespace-nowrap">PDF</span>
        </button>
        <a href="/{{ $prefix }}/{{ $report->id }}/excel" target="_blank" rel="noopener" onclick="closeFab()" aria-label="Download Excel"
            class="w-12 h-12 btn-excel rounded-full shadow-lg flex items-center justify-center text-xs font-medium relative">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span class="absolute right-full mr-3 bg-gray-800 text-white text-xs px-2 py-1 rounded whitespace-nowrap">Excel</span>
        </a>
        <button type="button" onclick="showWaModal(); closeFab()" aria-label="Kirim via WhatsApp"
            class="w-12 h-12 btn-wa rounded-full shadow-lg flex items-center justify-center text-xs font-medium relative cursor-pointer">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            <span class="absolute right-full mr-3 bg-gray-800 text-white text-xs px-2 py-1 rounded whitespace-nowrap">WhatsApp</span>
        </button>
        @if ($report->user_id === auth()->id() || auth()->user()->isSuperAdmin())
        @if ($report->isLocked())
        <span class="w-12 h-12 bg-gray-400 text-white rounded-full shadow-lg flex items-center justify-center text-xs font-medium relative cursor-not-allowed" title="Sedang diedit oleh {{ $report->editingUser?->name ?? 'User lain' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            <span class="absolute right-full mr-3 bg-gray-800 text-white text-xs px-2 py-1 rounded whitespace-nowrap">Diedit oleh {{ $report->editingUser?->name ?? 'User lain' }}</span>
        </span>
        @elseif ($report->editing_user_id === auth()->id())
        <form method="POST" action="/{{ $prefix }}/{{ $report->id }}/start-edit" onclick="closeFab()" class="relative">
            @csrf
            <button type="submit" aria-label="Lanjutkan Edit"
                class="w-12 h-12 btn-orange rounded-full shadow-lg flex items-center justify-center text-xs font-medium relative cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span class="absolute right-full mr-3 bg-gray-800 text-white text-xs px-2 py-1 rounded whitespace-nowrap">Lanjutkan Edit</span>
            </button>
        </form>
        @else
        <form method="POST" action="/{{ $prefix }}/{{ $report->id }}/start-edit" onclick="closeFab()" class="relative">
            @csrf
            <button type="submit" aria-label="Edit laporan"
                class="w-12 h-12 btn-amber rounded-full shadow-lg flex items-center justify-center text-xs font-medium relative cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span class="absolute right-full mr-3 bg-gray-800 text-white text-xs px-2 py-1 rounded whitespace-nowrap">Edit</span>
            </button>
        </form>
        @endif
        @endif
    </div>
    <button type="button" id="fabToggle" aria-label="Menu aksi laporan"
        class="w-14 h-14 rounded-full shadow-lg flex items-center justify-center transition-transform duration-200 bg-blue-600 text-white hover:bg-blue-700 cursor-pointer">
        <svg id="fabIcon" class="w-7 h-7 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
            <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
        </svg>
    </button>
</div>
@endif

@if ($prefix !== 'evaluasi')
@if ($canEditReportInfo ?? auth()->user()->isSuperAdmin())
<x-ui.modal id="infoEditModal" title="Edit Informasi Laporan" maxWidth="max-w-sm" onClose="closeInfoEdit()">
    <form id="infoEditForm" method="POST" action="/{{ $prefix }}/{{ $report->id }}/info">
        @csrf
        @method('PUT')
        <div class="mb-4" id="infoFieldCheckin">
            <label for="infoCheckin" class="block text-sm font-medium text-gray-700 mb-1">Checkin</label>
            <input type="text" name="checkin_at" id="infoCheckin" autocomplete="off"
                class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        </div>
        <div class="mb-6" id="infoFieldSubmit">
            <label for="infoSubmit" class="block text-sm font-medium text-gray-700 mb-1">Submit</label>
            <input type="text" name="submit_at" id="infoSubmit" autocomplete="off"
                class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        </div>
        @if (in_array($prefix, ['monitoring', 'pra-monitoring'], true))
        <div class="mb-2">
            <label for="infoIsPairing" class="block text-sm font-medium text-gray-700 mb-1">Status Laporan</label>
            <select id="infoIsPairing" name="is_pairing" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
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

<x-ui.modal id="pdfModal" title="Pilih Opsi PDF" subtitle="Apakah laporan ini perlu ditandai sebagai revisi?" maxWidth="max-w-sm" onClose="closePdfModal()">
    <x-slot:footer>
        <x-ui.button type="button" variant="pdf" onclick="downloadPdf(1)">Revisi</x-ui.button>
        <x-ui.button type="button" variant="primary" onclick="downloadPdf(0)">Tidak Revisi</x-ui.button>
    </x-slot:footer>
</x-ui.modal>

<x-ui.modal id="waModal" title="Kirim via WhatsApp" subtitle="Ketik nama gerai atau franchisee, lalu pilih nomornya." maxWidth="max-w-sm" onClose="closeWaModal()">
    <div class="relative mb-3">
        <label for="waSearch" class="sr-only">Cari gerai atau PG</label>
        <input type="text" id="waSearch" placeholder="Cari gerai..." autocomplete="off"
            class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
        <div id="waDropdown" class="absolute z-30 w-full bg-white border border-gray-200 rounded-xl mt-1 max-h-48 overflow-y-auto hidden shadow-lg"></div>
    </div>
    <div>
        <label for="waNumber" class="block text-xs text-gray-500 mb-1">Nomor Telepon</label>
        <input type="text" id="waNumber" placeholder="08xxxxxxxxxx"
            class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
    </div>
    @if ($waBotEnabled)
    <div class="mt-3">
        <label for="waRevision" class="block text-xs text-gray-500 mb-1">Versi PDF</label>
        <select id="waRevision" class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            <option value="0">Tidak Revisi</option>
            <option value="1">Revisi</option>
        </select>
    </div>
    <div class="mt-3">
        <label for="waMessage" class="block text-xs text-gray-500 mb-1">Pesan setelah PDF</label>
        <textarea id="waMessage" rows="3" maxlength="4000"
            class="w-full px-3 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent resize-y"></textarea>
    </div>
    <div id="waBotPanel" class="mt-3 rounded-xl border border-gray-200 bg-gray-50 p-3">
        <div class="flex items-center justify-between gap-2">
            <p id="waBotStatus" class="text-xs text-gray-600">Memeriksa koneksi bot...</p>
            @if (auth()->user()->isAdmin() || auth()->user()->isGuest())
                <a href="/whatsapp" target="_blank" rel="noopener" class="text-xs font-medium text-blue-600 hover:underline">Scan WhatsApp</a>
            @endif
        </div>
    </div>
    @endif
    <p id="waError" class="text-xs text-red-500 mt-1 hidden">Nomor tidak valid. Periksa kembali nomor Anda.</p>

    <x-slot:footer>
        <x-ui.button type="button" variant="secondary" onclick="closeWaModal()">Batal</x-ui.button>
        <button id="waSendButton" type="button" onclick="sendWa()" class="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">{{ $waBotEnabled ? 'Kirim PDF & Pesan' : 'Kirim' }}</button>
    </x-slot:footer>
</x-ui.modal>

@php
    $allContacts = $allGerais->map(fn($g) => [
        'kode' => $g->kode_gerai,
        'nama' => $g->nama_gerai,
        'franchisee' => $g->franchisee ?? '',
        'no_telepon' => $g->no_telepon ?? '',
        'tipe' => 'Gerai',
    ])->concat($allPgs->map(fn($p) => [
        'kode' => '',
        'nama' => $p->nama_pg,
        'franchisee' => $p->kota ?? '',
        'no_telepon' => $p->no_telepon ?? '',
        'tipe' => 'PG',
    ]))->values();

    $monitoringShowPayload = [
        'geraiName' => $report->gerai->kode_gerai . ' - ' . $report->gerai->nama_gerai,
        'tgl' => $report->checkin_at->format('d-m-Y'),
        'prefixTitle' => ucfirst(str_replace('-', ' ', $prefix)),
        'pdfUrl' => '/' . $prefix . '/' . $report->id . '/pdf',
        'waBotEnabled' => $waBotEnabled,
        'waTypeLabel' => $waTypeLabel,
        'waBotStatusUrl' => request()->getBaseUrl() . route('whatsapp-bot.status', [], false),
        'waQueueUrl' => $waBotEnabled ? request()->getBaseUrl() . route($prefix . '.whatsapp', ['report' => $report->id], false) : '',
        'allContacts' => $allContacts,
        'checkinVal' => $report->checkin_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        'submitVal' => $report->submit_at ? $report->submit_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
    ];
@endphp
<script type="application/json" id="monitoringShowData">@json($monitoringShowPayload)</script>
@endif
