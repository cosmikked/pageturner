<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('page-title', 'Dashboard') — PageTurner Admin</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="font-sans antialiased">

        <div class="drawer lg:drawer-open">
            <input id="admin-drawer" type="checkbox" class="drawer-toggle" />

            {{-- ── Main content column ─────────────────────────────────── --}}
            <div class="drawer-content flex flex-col min-h-screen bg-base-200">

                {{-- Top bar --}}
                <header
                    class="bg-base-100 border-b border-base-300 px-6 h-14 flex items-center justify-between sticky top-0 z-20">
                    <div class="flex items-center gap-3">
                        {{-- Mobile hamburger --}}
                        <label for="admin-drawer" class="btn btn-ghost btn-sm btn-square lg:hidden">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </label>
                        <div>
                            <h1 class="text-lg font-bold leading-tight text-base-content">
                                @yield('page-title', 'Dashboard')</h1>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        {{-- Search --}}
                        <div class="relative hidden sm:block">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="h-4 w-4 absolute left-2.5 top-1/2 -translate-y-1/2 text-base-content/30 pointer-events-none"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <input type="text" placeholder="Quick search..."
                                class="input input-bordered input-sm pl-8 w-44 text-sm" />
                        </div>

                        {{-- Notification bell --}}
                        <div class="indicator">
                            <span class="indicator-item badge badge-error badge-xs"></span>
                            <button class="btn btn-ghost btn-sm btn-square">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                            </button>
                        </div>

                        {{-- View site --}}
                        <a href="/" target="_blank" class="btn btn-ghost btn-sm btn-square" title="View site">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                        </a>
                    </div>
                </header>

                {{-- Page content --}}
                <main class="flex-1 p-6">
                    @if (session('success'))
                        <div class="alert alert-success mb-4">
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-error mb-4">
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif
                    @yield('content')
                </main>
            </div>

            {{-- ── Sidebar ──────────────────────────────────────────────── --}}
            <div class="drawer-side z-30">
                <label for="admin-drawer" aria-label="close sidebar" class="drawer-overlay"></label>
                <x-admin.sidebar />
            </div>
        </div>

    </body>

</html>