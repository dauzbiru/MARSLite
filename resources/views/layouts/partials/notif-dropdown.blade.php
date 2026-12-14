{{-- Dropdown notifikasi MARSLite: laporan yang sedang diedit & laporan belum submit. --}}
@php
    $authUser = auth()->user();
    $reportPrefix = fn ($r) => match (class_basename($r)) {
        'PraMonitoringReport' => 'pra-monitoring',
        'ReMonitoringReport' => 're-monitoring',
        default => 'monitoring',
    };
    $notifCount = $pendingReports->count() + $editingReports->count();
@endphp

<div class="relative" id="notifWrapper">
    <button type="button" onclick="document.getElementById('notifDropdown')?.classList.toggle('hidden')"
        class="relative p-1.5 rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 cursor-pointer"
        aria-label="Notifikasi">
        <x-ui.icon name="bell" class="w-5 h-5" />
        @if ($notifCount > 0)
            <span class="absolute top-0 right-0 bg-red-500 text-white text-[10px] font-bold min-w-[16px] h-4 rounded-full flex items-center justify-center leading-none border-2 border-white tabular-nums">{{ $notifCount }}</span>
        @endif
    </button>

    <div id="notifDropdown" class="hidden absolute right-0 top-full mt-1 z-30 w-72 max-w-sm bg-white rounded-lg shadow-lg border border-gray-200 py-2 max-h-80 overflow-y-auto overscroll-contain">
        @if ($notifCount === 0)
            <div class="px-4 py-6 text-center text-xs text-gray-500">
                Tidak ada laporan tertunda.
            </div>
        @else
            @if ($editingReports->isNotEmpty())
                <div class="px-4 py-2 border-b border-gray-100">
                    <p class="text-xs font-semibold text-amber-600 uppercase tracking-wider">Edit Belum Selesai</p>
                </div>
                @foreach ($editingReports as $r)
                    @php
                        $prefix = $reportPrefix($r);
                        $isHolder = (int) $r->editing_user_id === (int) auth()->id();
                        $editorName = $r->editingUser?->name;
                        $canContinueEdit = $isHolder || $authUser->isSuperAdmin();
                        $geraiLabel = ($r->gerai->kode_gerai ?? '-') . ' - ' . ($r->gerai->nama_gerai ?? '-');
                    @endphp
                    @if ($canContinueEdit)
                        <form method="POST" action="/{{ $prefix }}/{{ $r->id }}/start-edit" onclick="this.submit()"
                            class="flex items-center gap-3 px-4 py-2.5 hover:bg-amber-50 transition-colors cursor-pointer">
                            @csrf
                            <div class="w-8 h-8 rounded-full bg-amber-100 flex items-center justify-center shrink-0">
                                <x-ui.icon name="pencil" class="w-4 h-4 text-amber-600" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-800 truncate">{{ $geraiLabel }}</p>
                                <p class="text-xs text-gray-500">{{ str_replace('-', ' ', ucfirst($prefix)) }} · {{ ($r->editing_at ?? $r->updated_at)?->format('d M Y H:i') }}@if (!$isHolder && $editorName) · {{ $editorName }}@endif</p>
                            </div>
                            <x-ui.icon name="chevron-right" class="w-4 h-4 text-gray-300 shrink-0" />
                        </form>
                    @else
                        <div class="flex items-center gap-3 px-4 py-2.5 opacity-70 cursor-not-allowed" title="Sedang diedit oleh {{ $editorName ?? 'pengguna lain' }}">
                            <div class="w-8 h-8 rounded-full bg-amber-100 flex items-center justify-center shrink-0">
                                <x-ui.icon name="pencil" class="w-4 h-4 text-amber-600" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-800 truncate">{{ $geraiLabel }}</p>
                                <p class="text-xs text-gray-500">Sedang diedit: {{ $editorName ?? 'pengguna lain' }}</p>
                            </div>
                        </div>
                    @endif
                @endforeach
            @endif

            @if ($pendingReports->isNotEmpty())
                <div class="px-4 py-2 border-b border-gray-100">
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Laporan Belum Submit</p>
                </div>
                @foreach ($pendingReports as $r)
                    @php
                        $prefix = $reportPrefix($r);
                        $isOwner = (int) $r->user_id === (int) auth()->id();
                        $geraiLabel = ($r->gerai->kode_gerai ?? '-') . ' - ' . ($r->gerai->nama_gerai ?? '-');
                        $meta = str_replace('-', ' ', ucfirst($prefix)) . ' · ' . ($r->checkin_at ?? $r->created_at)?->format('d M Y H:i');
                    @endphp
                    @if ($isOwner || $authUser->isSuperAdmin())
                        <a href="/{{ $prefix }}/{{ $r->id }}/assessment" class="flex items-center gap-3 px-4 py-2.5 hover:bg-blue-50 transition-colors">
                            <div class="w-8 h-8 rounded-full bg-amber-100 flex items-center justify-center shrink-0">
                                <x-ui.icon name="exclamation" class="w-4 h-4 text-amber-600" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-800 truncate">{{ $geraiLabel }}</p>
                                <p class="text-xs text-gray-500">{{ $meta }}{{ $isOwner ? '' : ' · ' . ($r->user->name ?? 'Petugas') }}</p>
                            </div>
                            <x-ui.icon name="chevron-right" class="w-4 h-4 text-gray-300 shrink-0" />
                        </a>
                    @else
                        <div class="flex items-center gap-3 px-4 py-2.5 opacity-70 cursor-not-allowed" title="Laporan ini sedang dikerjakan oleh petugas lain">
                            <div class="w-8 h-8 rounded-full bg-amber-100 flex items-center justify-center shrink-0">
                                <x-ui.icon name="lock" class="w-4 h-4 text-amber-600" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-800 truncate">{{ $geraiLabel }}</p>
                                <p class="text-xs text-gray-500">{{ $meta }} · {{ $r->user->name ?? 'Petugas' }}</p>
                            </div>
                        </div>
                    @endif
                @endforeach
            @endif
        @endif
    </div>
</div>
