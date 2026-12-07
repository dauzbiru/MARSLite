@if ($report->status === 'synced')
    <x-ui.badge variant="success" title="ID di MARS utama: {{ $report->primary_report_id }}">Tersinkron</x-ui.badge>
@elseif ($report->status === 'failed')
    <x-ui.badge variant="danger" title="{{ $report->sync_error }}">Gagal Sync</x-ui.badge>
@else
    <x-ui.badge variant="warning">Belum Sync</x-ui.badge>
@endif
