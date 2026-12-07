{{-- Ringkasan status laporan lokal dan master data. --}}
@php
    $cards = [
        ['label' => 'Laporan Selesai', 'value' => $stats['total'], 'class' => 'text-gray-900'],
        ['label' => 'Belum Sync', 'value' => $stats['pending'], 'class' => $stats['pending'] > 0 ? 'text-amber-600' : 'text-gray-900'],
        ['label' => 'Gagal Sync', 'value' => $stats['failed'], 'class' => $stats['failed'] > 0 ? 'text-rose-600' : 'text-gray-900'],
        ['label' => 'Tersinkron', 'value' => $stats['synced'], 'class' => 'text-gray-900'],
    ];
@endphp
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    @foreach ($cards as $card)
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
            <p class="text-xs font-medium text-gray-500">{{ $card['label'] }}</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums {{ $card['class'] }}">{{ $card['value'] }}</p>
        </div>
    @endforeach
</div>
<p class="mb-4 text-xs text-gray-500">
    Master data lokal: <span class="tabular-nums font-medium text-gray-700">{{ $stats['users'] }}</span> user,
    <span class="tabular-nums font-medium text-gray-700">{{ $stats['gerais'] }}</span> gerai.
</p>
