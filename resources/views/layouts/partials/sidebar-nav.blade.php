{{-- Menu sidebar MARSLite: hanya modul pengisian lapangan dan sinkronisasi. --}}
<p class="px-3 pb-1 text-xs font-semibold text-gray-400 uppercase tracking-wider">Buat Laporan</p>

<x-layout.sidebar-link href="/monitoring" icon="document-report" :active="request()->is('monitoring*')">
    Monitoring
</x-layout.sidebar-link>
<x-layout.sidebar-link href="/pra-monitoring" icon="folder" :active="request()->is('pra-monitoring*')">
    Pra-Monitoring
</x-layout.sidebar-link>
<x-layout.sidebar-link href="/re-monitoring" icon="check" :active="request()->is('re-monitoring*')">
    Re-Monitoring
</x-layout.sidebar-link>

<p class="px-3 pt-4 pb-1 text-xs font-semibold text-gray-400 uppercase tracking-wider">Data</p>

<x-layout.sidebar-link href="{{ route('sync.index') }}" icon="upload" :active="request()->is('sync*')">
    <span class="flex-1">Riwayat &amp; Sync</span>
    @if ($pendingSyncCount > 0)
        <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20 tabular-nums">{{ $pendingSyncCount }}</span>
    @endif
</x-layout.sidebar-link>

@if (auth()->user()?->isSuperAdmin())
<p class="px-3 pt-4 pb-1 text-xs font-semibold text-gray-400 uppercase tracking-wider">Pengaturan</p>

<x-layout.sidebar-link href="{{ route('settings.index') }}" icon="cog" :active="request()->is('settings*')">
    API Key
</x-layout.sidebar-link>
@endif
