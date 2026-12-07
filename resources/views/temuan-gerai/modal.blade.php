<div id="tgModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 overscroll-contain" role="dialog" aria-modal="true" aria-label="Data Temuan Gerai" onclick="closeTemuanGeraiModal()">
    <div class="relative bg-white rounded-2xl shadow-lg border border-gray-200 w-full max-w-[480px] max-h-[85vh] mx-4 flex flex-col" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 shrink-0">
            <h3 class="text-sm font-bold text-gray-800">Data Temuan Gerai</h3>
            <button type="button" onclick="closeTemuanGeraiModal()" class="w-8 h-8 flex items-center justify-center rounded-full bg-black/5 cursor-pointer text-gray-400 hover:text-gray-600" aria-label="Tutup">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div id="tgBlocks" class="flex-1 overflow-y-auto overscroll-contain px-5 py-4 space-y-4"></div>

        <div class="px-5 py-3 border-t border-gray-100 shrink-0">
            <button type="button" onclick="tgAddBlock()" class="w-full py-2.5 rounded-xl border-2 border-dashed border-blue-300 text-sm font-semibold text-blue-600 hover:bg-blue-50 hover:border-blue-400 cursor-pointer transition-colors">
                + Tambah Blok
            </button>
        </div>
    </div>
</div>

<script type="application/json" id="temuanGeraiModalData">{!! json_encode(['tgType' => $tgType, 'tgReportId' => $tgReportId], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
@push('scripts')
<script src="{{ asset('js/pages/temuan-gerai-modal.js') }}?v={{ filemtime(public_path('js/pages/temuan-gerai-modal.js')) }}"></script>
@endpush
