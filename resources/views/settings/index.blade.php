@extends('layouts.admin')

@section('title', 'Pengaturan API Key - MARSLite')

@section('content')
<div class="w-full max-w-3xl space-y-6">
    <x-layout.page-header
        title="Pengaturan API Key"
        description="Kelola kunci API layanan peta, AI, verifikasi jaringan, dan token sinkronisasi MARSLite."
    />

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 sm:p-6">
        <div class="mb-5">
            <h2 class="text-base sm:text-lg font-semibold text-gray-900">API Keys</h2>
            <p class="text-sm text-gray-500 mt-0.5">
                Nilai yang disimpan di sini dienkripsi di database lokal. Kosongkan kolom bila tidak ingin mengubah key yang tersimpan, atau klik <strong>Hapus</strong> untuk kembali memakai nilai bawaan dari <code class="bg-gray-100 px-1.5 py-0.5 rounded text-xs">.env</code>.
            </p>
        </div>

        <div class="divide-y divide-gray-100">
            @foreach ($apiKeys as $item)
                @php
                    $isConfigured = $item['in_db'] || $item['in_env'];
                    $badgeVariant = $item['in_db'] ? 'success' : ($item['in_env'] ? 'neutral' : 'warning');
                    $badgeText = $item['in_db'] ? 'Aktif (Database)' : ($item['in_env'] ? 'Aktif (.env)' : 'Belum diatur');
                @endphp

                <div class="py-4 first:pt-0 last:pb-0">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <label for="{{ $item['key'] }}" class="text-sm font-medium text-gray-800">
                            {{ $item['label'] }}
                        </label>
                        <x-ui.badge :variant="$badgeVariant">{{ $badgeText }}</x-ui.badge>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2 sm:items-center">
                        <form id="save-{{ $item['key'] }}" method="POST" action="{{ route('settings.save-key') }}" class="flex-1">
                            @csrf
                            <input type="hidden" name="key" value="{{ $item['key'] }}">
                            <input
                                type="password"
                                name="value"
                                id="{{ $item['key'] }}"
                                autocomplete="new-password"
                                placeholder="{{ $isConfigured ? '•••••••••••• (sudah diatur)' : 'Masukkan '.$item['label'] }}"
                                class="w-full border border-gray-300 rounded-lg px-3.5 py-2 text-sm text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/30 focus:border-blue-500"
                            >
                        </form>

                        <form id="del-{{ $item['key'] }}" method="POST" action="{{ route('settings.delete-key') }}">
                            @csrf
                            <input type="hidden" name="key" value="{{ $item['key'] }}">
                        </form>

                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="submit"
                                form="save-{{ $item['key'] }}"
                                class="px-4 py-2 rounded-lg text-sm font-medium bg-blue-600 text-white hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/30 transition-colors cursor-pointer"
                            >
                                Simpan
                            </button>
                            @if ($item['in_db'])
                                <button
                                    type="submit"
                                    form="del-{{ $item['key'] }}"
                                    class="px-3.5 py-2 rounded-lg text-sm font-medium text-red-600 bg-red-50 hover:bg-red-100 border border-red-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500/30 transition-colors cursor-pointer"
                                >
                                    Hapus
                                </button>
                            @endif
                        </div>
                    </div>

                    <p class="text-xs text-gray-500 mt-1.5">{{ $item['description'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
