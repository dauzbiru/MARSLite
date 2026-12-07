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

@php
    $monitoringShowPayload = [
        'geraiName' => $report->gerai->kode_gerai . ' - ' . $report->gerai->nama_gerai,
        'tgl' => $report->checkin_at->format('d-m-Y'),
        'prefixTitle' => ucfirst(str_replace('-', ' ', $prefix)),
        'pdfUrl' => '',
        'waBotEnabled' => false,
        'waTypeLabel' => $waTypeLabel,
        'waBotStatusUrl' => '',
        'waQueueUrl' => '',
        'allContacts' => [],
        'checkinVal' => $report->checkin_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
        'submitVal' => $report->submit_at ? $report->submit_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '',
    ];
@endphp
<script type="application/json" id="monitoringShowData">@json($monitoringShowPayload)</script>
