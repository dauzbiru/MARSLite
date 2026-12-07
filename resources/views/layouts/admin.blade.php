<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MARSLite') · MARSLite</title>
    <link rel="icon" type="image/png" href="/images/biru-favicon.png?v=5">
    <link rel="stylesheet" href="{{ asset('build/app.css') }}?v={{ file_exists(public_path('build/app.css')) ? filemtime(public_path('build/app.css')) : 'dev' }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25/dist/sweetalert2.min.css" integrity="sha384-dCW5imOdApH6OwpFau8cZNKjqVbJYnCA5q+8YsMYP3XwXKsV6Jfz1u6MZLnXaBsS" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" integrity="sha256-GzSkJVLJbxDk36qko2cnawOGiqz/Y8GsQv/jMTUrx1Q=" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/themes/airbnb.css" integrity="sha256-LmZ7wnicF1GBpKNxhhOURrtTXXl7vgjlNtFyVcjZsHk=" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js" integrity="sha256-Huqxy3eUcaCwqqk92RwusapTfWlvAasF6p2rxV6FJaE=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js" integrity="sha256-cvHCpHmt9EqKfsBeDHOujIlR5wZ8Wy3s90da1L3sGkc=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25/dist/sweetalert2.min.js" integrity="sha384-hW8ZCQHtRH+nVOAkHZ4amZvYsAtKn1ZOvMV6dNag1Rb1thWmLZMBKTRxFV0cOxiK" crossorigin="anonymous"></script>
    @stack('head')
</head>
<body class="bg-gray-50 min-h-screen text-gray-900 antialiased">
    {{-- Overlay drawer sidebar --}}
    <div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-40 hidden" onclick="toggleSidebar()"></div>

    {{-- Sidebar (drawer) --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-gray-200 shadow-sm transform -translate-x-full transition-transform duration-200 flex flex-col">
        <div class="p-4 border-b border-gray-200 flex items-center gap-3">
            <img src="/images/logo.png" alt="MARS" class="h-9 w-auto">
            <span class="inline-flex items-center rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">Lite</span>
        </div>

        <nav class="p-4 space-y-1 flex-1 overflow-y-auto" aria-label="Navigasi utama">
            @include('layouts.partials.sidebar-nav')
        </nav>

        <div class="p-4 border-t border-gray-200">
            <div class="mb-3 px-3">
                <p class="text-sm font-medium text-gray-900 truncate">{{ auth()->user()->name }}</p>
                <p class="text-xs text-gray-500 truncate">{{ auth()->user()->username }} · {{ ucfirst(auth()->user()->role) }}</p>
            </div>
            <button type="button" onclick="showConfirm('Yakin ingin logout?', function(){ document.getElementById('sidebarLogoutForm').submit(); })"
                class="flex items-center gap-3 w-full px-3 py-2.5 rounded-lg text-sm text-gray-600 hover:bg-red-50 hover:text-red-600 transition-colors">
                <x-ui.icon name="logout" class="w-5 h-5 shrink-0" />
                Logout
            </button>
            <form id="sidebarLogoutForm" method="POST" action="{{ route('logout') }}" class="hidden">
                @csrf
            </form>
        </div>
    </aside>

    {{-- Main --}}
    <div class="flex-1 flex flex-col min-h-screen">
        @include('layouts.partials.navbar')
        @include('layouts.partials.backup-banner')

        <main class="flex-1 p-4 sm:p-6 lg:p-8 mx-auto w-full max-w-[1600px]">
            @yield('content')
        </main>
    </div>

    @if ($isAssessmentPage && $assessmentId && $assessmentType && ! $assessmentSubmitted)
        @include('temuan-gerai.modal', ['tgType' => $assessmentType, 'tgReportId' => $assessmentId])
    @endif

    <script src="{{ asset('js/app.js') }}?v={{ file_exists(public_path('js/app.js')) ? filemtime(public_path('js/app.js')) : 'dev' }}"></script>
    @include('layouts.partials.flash-scripts')
    @stack('scripts')
</body>
</html>
