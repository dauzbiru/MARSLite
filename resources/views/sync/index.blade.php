@extends('layouts.admin')

@section('title', 'Sync Center — MARSLite')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Sync Center</h1>
            <p class="text-sm text-gray-500">
                Server Utama: <span class="font-medium text-gray-700">{{ $primaryUrl ?: 'Belum dikonfigurasi (.env)' }}</span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('sync.ping') }}">
                @csrf
                <button type="submit" class="px-3.5 py-2 text-sm font-medium rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    Cek Koneksi
                </button>
            </form>
            <form method="POST" action="{{ route('sync.pull') }}">
                @csrf
                <button type="submit" class="px-3.5 py-2 text-sm font-medium rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    Tarik Master Data
                </button>
            </form>
            <form method="POST" action="{{ route('sync.push') }}">
                @csrf
                <button type="submit" class="px-4 py-2 text-sm font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700">
                    Kirim ke Server Utama ({{ $pendingCount }})
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <p class="text-xs font-medium text-gray-500">Master Users</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ $masterStats['users'] }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <p class="text-xs font-medium text-gray-500">Master Gerai</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">{{ $masterStats['gerais'] }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <p class="text-xs font-medium text-gray-500">Menunggu Sync</p>
            <p class="mt-1 text-2xl font-bold text-amber-600">{{ $pendingCount }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-4">
            <p class="text-xs font-medium text-gray-500">Sudah Tersinkron</p>
            <p class="mt-1 text-2xl font-bold text-green-600">{{ $syncedCount }}</p>
        </div>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-200">
            <h2 class="text-sm font-semibold text-gray-900">Daftar Laporan Selesai (Lokal MARSLite)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-600">Jenis</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-600">Gerai</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-600">Petugas</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-600">Nilai</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-600">Submit</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-600">Status Sync</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-600">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($reports as $report)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $report->type_label }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $report->gerai_name }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $report->petugas }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $report->nilai ?? '-' }} ({{ $report->grade ?? '-' }})</td>
                            <td class="px-4 py-3 text-gray-500">{{ $report->submit_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">
                                @if ($report->synced_at)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        Synced (#{{ $report->primary_report_id }})
                                    </span>
                                @elseif ($report->sync_error)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800" title="{{ $report->sync_error }}">
                                        Gagal Sync
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                        Pending Sync
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ url("/{$report->prefix}/{$report->id}") }}" class="text-blue-600 hover:text-blue-800 font-medium">
                                    Lihat
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                                Belum ada laporan yang disubmit di server cadangan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
