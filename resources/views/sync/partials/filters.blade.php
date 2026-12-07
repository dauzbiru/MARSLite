{{-- Filter jenis laporan dan status sync (GET). --}}
<form method="GET" action="{{ route('sync.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-2 mb-3">
    <label for="filterType" class="sr-only">Jenis laporan</label>
    <select id="filterType" name="type" onchange="this.form.submit()"
        class="w-full sm:w-48 px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/30 focus:border-blue-500">
        <option value="all" @selected($filterType === 'all')>Semua Jenis</option>
        @foreach ($types as $value => $meta)
            <option value="{{ $value }}" @selected($filterType === $value)>{{ $meta['label'] }}</option>
        @endforeach
    </select>

    <label for="filterStatus" class="sr-only">Status sync</label>
    <select id="filterStatus" name="status" onchange="this.form.submit()"
        class="w-full sm:w-44 px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm text-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/30 focus:border-blue-500">
        @foreach ($statuses as $value => $label)
            <option value="{{ $value }}" @selected($filterStatus === $value)>{{ $label }}</option>
        @endforeach
    </select>

    @if ($filterType !== 'all' || $filterStatus !== 'all')
        <a href="{{ route('sync.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-800 px-2 py-2">Reset filter</a>
    @endif
</form>
