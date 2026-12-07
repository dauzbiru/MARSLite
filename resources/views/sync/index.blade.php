@extends('layouts.admin')

@section('title', 'Riwayat & Sync')

@section('content')
<x-layout.page-header
    title="Riwayat & Sync"
    :description="'Server utama: ' . ($primaryUrl ?: 'belum dikonfigurasi di .env')"
>
    <form method="POST" action="{{ route('sync.ping') }}" data-sync-form>
        @csrf
        <x-ui.button type="submit" variant="secondary" size="sm" icon="check">Cek Koneksi</x-ui.button>
    </form>
    <form method="POST" action="{{ route('sync.pull') }}" data-sync-form>
        @csrf
        <x-ui.button type="submit" variant="secondary" size="sm" icon="download">Tarik Master Data</x-ui.button>
    </form>
    <form method="POST" action="{{ route('sync.push') }}" data-sync-form>
        @csrf
        <x-ui.button type="submit" variant="primary" size="sm" icon="upload" :disabled="$stats['pending'] + $stats['failed'] === 0">
            Kirim ke Server Utama
            <span class="tabular-nums">({{ $stats['pending'] + $stats['failed'] }})</span>
        </x-ui.button>
    </form>
</x-layout.page-header>

@unless ($isConfigured)
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <code>MARS_PRIMARY_URL</code> atau <code>MARS_SYNC_TOKEN</code> belum diisi. Sinkronisasi tidak bisa dijalankan.
    </div>
@endunless

@include('sync.partials.stats')
@include('sync.partials.filters')
@include('sync.partials.report-table')
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-sync-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
            document.querySelectorAll('[data-sync-form] button').forEach(function (btn) { btn.disabled = true; });
        });
    });
</script>
@endpush
