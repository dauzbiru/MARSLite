{{-- Penanda mode server cadangan agar petugas tahu laporan belum otomatis masuk ke MARS utama. --}}
<div class="border-b border-amber-200 bg-amber-50">
    <div class="mx-auto w-full max-w-[1600px] px-4 sm:px-6 lg:px-8 py-2 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-3 text-xs sm:text-sm text-amber-800">
        <div class="flex items-center gap-2 min-w-0">
            <x-ui.icon name="exclamation" class="w-4 h-4 shrink-0" />
            <span class="truncate">Server cadangan. Laporan disimpan di sini lalu dikirim ke MARS utama lewat menu Riwayat &amp; Sync.</span>
        </div>
        @if ($pendingSyncCount > 0)
            <a href="{{ route('sync.index') }}" class="sm:ml-auto shrink-0 font-medium underline underline-offset-2 hover:text-amber-900 tabular-nums">
                {{ $pendingSyncCount }} laporan menunggu sync
            </a>
        @endif
    </div>
</div>
