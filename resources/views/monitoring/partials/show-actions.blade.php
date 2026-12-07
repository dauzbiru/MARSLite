{{-- Aksi detail laporan di MARSLite: hanya edit (PDF/Excel/WhatsApp tersedia di MARS utama setelah sync). --}}
@if ($report->user_id === auth()->id() || auth()->user()->isSuperAdmin())
    @if ($report->synced_at)
        <span class="inline-flex items-center gap-1.5 text-xs text-gray-500" title="Laporan sudah dikirim ke MARS utama; perubahan dilakukan di sana.">
            <x-ui.icon name="lock" class="w-4 h-4 shrink-0" />
            Edit di MARS utama
        </span>
    @elseif ($report->isLocked())
        <x-ui.button variant="secondary" icon="lock" disabled title="Sedang diedit oleh {{ $report->editingUser?->name ?? 'user lain' }}">
            Sedang diedit
        </x-ui.button>
    @else
        <form method="POST" action="/{{ $prefix }}/{{ $report->id }}/start-edit">
            @csrf
            <x-ui.button type="submit" variant="secondary" icon="pencil">
                {{ $report->editing_user_id === auth()->id() ? 'Lanjutkan Edit' : 'Edit Laporan' }}
            </x-ui.button>
        </form>
    @endif
@endif
