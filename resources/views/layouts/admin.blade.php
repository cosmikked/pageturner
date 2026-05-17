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
        <style>
            [x-cloak] { display: none !important; }
        </style>

        <div
            class="drawer lg:drawer-open"
            x-data="adminNotifications(@js($adminNotificationFeed ?? []))"
        >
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
                        <div class="relative" @keydown.escape.window="open = false">
                            <div x-show="toasts.length" x-cloak class="fixed right-4 top-4 z-[70] flex w-full max-w-sm flex-col gap-3">
                                <template x-for="toast in toasts" :key="toast.toastId">
                                    <div
                                        x-transition:enter="transition ease-out duration-300"
                                        x-transition:enter-start="opacity-0 translate-y-[-8px]"
                                        x-transition:enter-end="opacity-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-200"
                                        x-transition:leave-start="opacity-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 translate-y-[-8px]"
                                        class="border border-base-300 bg-base-100 p-4 shadow-2xl"
                                    >
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="space-y-1">
                                                <div class="flex items-center gap-2">
                                                    <span
                                                        class="badge badge-sm"
                                                        :class="{
                                                            'badge-info': toast.event === 'queued',
                                                            'badge-success': toast.event === 'completed',
                                                            'badge-error': toast.event === 'failed'
                                                        }"
                                                        x-text="toast.event"
                                                    ></span>
                                                    <span class="text-[11px] font-semibold uppercase tracking-[0.18em] text-base-content/50" x-text="toast.task_category"></span>
                                                </div>
                                                <p class="text-sm font-bold text-base-content" x-text="toast.title"></p>
                                                <p class="text-sm text-base-content/70" x-text="toast.message"></p>
                                                <div class="flex flex-wrap gap-2 pt-1">
                                                    <a
                                                        x-show="toast.download_url"
                                                        :href="toast.download_url"
                                                        class="btn btn-primary btn-xs"
                                                        @click="markRead(toast)"
                                                    >
                                                        Download
                                                    </a>
                                                    <a
                                                        x-show="toast.failure_report_url"
                                                        :href="toast.failure_report_url"
                                                        class="btn btn-outline btn-xs"
                                                        @click="markRead(toast)"
                                                    >
                                                        Failure Report
                                                    </a>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-ghost btn-xs btn-square" @click="dismissToast(toast.toastId)">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <button class="btn btn-ghost btn-sm btn-square" @click="open = !open">
                                <span
                                    x-show="hasUnread"
                                    x-cloak
                                    class="absolute right-1 top-1 inline-flex min-h-4 min-w-4 items-center justify-center bg-error px-1 text-[10px] font-bold text-error-content"
                                    x-text="unreadCount > 99 ? '99+' : unreadCount"
                                ></span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                            </button>

                            <div
                                x-cloak
                                x-show="open"
                                x-transition.origin.top.right
                                @click.outside="open = false"
                                class="absolute right-0 top-11 z-50 w-[24rem] overflow-hidden border border-base-300 bg-base-100 shadow-2xl"
                            >
                                <div class="flex items-center justify-between border-b border-base-300 px-4 py-3">
                                    <div>
                                        <p class="text-sm font-bold text-base-content">Notifications</p>
                                        <p class="text-xs text-base-content/50">Unread and recent admin task updates</p>
                                    </div>
                                    <button
                                        type="button"
                                        class="btn btn-ghost btn-xs"
                                        x-show="hasUnread"
                                        @click="markAllRead()"
                                    >
                                        Mark all read
                                    </button>
                                </div>

                                <div class="max-h-[26rem] overflow-y-auto">
                                    <template x-if="notifications.length === 0">
                                        <div class="px-4 py-6 text-center text-sm text-base-content/50">
                                            No notifications yet.
                                        </div>
                                    </template>

                                    <template x-for="notification in notifications" :key="notification.id">
                                        <div class="border-b border-base-200 px-4 py-3 last:border-b-0">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0 flex-1 space-y-1">
                                                    <div class="flex items-center gap-2">
                                                        <span
                                                            class="badge badge-sm"
                                                            :class="{
                                                                'badge-info': notification.event === 'queued',
                                                                'badge-success': notification.event === 'completed',
                                                                'badge-error': notification.event === 'failed'
                                                            }"
                                                            x-text="notification.event"
                                                        ></span>
                                                        <span x-show="!notification.read_at" class="h-2.5 w-2.5 rounded-full bg-primary"></span>
                                                    </div>
                                                    <p class="truncate text-sm font-semibold text-base-content" x-text="notification.title"></p>
                                                    <p class="text-sm text-base-content/70" x-text="notification.message"></p>
                                                    <p class="text-xs text-base-content/40" x-text="notification.occurred_at_human"></p>
                                                    <div class="flex flex-wrap gap-2 pt-1">
                                                        <a
                                                            x-show="notification.download_url"
                                                            :href="notification.download_url"
                                                            class="btn btn-primary btn-xs"
                                                            @click="markRead(notification)"
                                                        >
                                                            Download
                                                        </a>
                                                        <a
                                                            x-show="notification.failure_report_url"
                                                            :href="notification.failure_report_url"
                                                            class="btn btn-outline btn-xs"
                                                            @click="markRead(notification)"
                                                        >
                                                            Failure Report
                                                        </a>
                                                        <button
                                                            type="button"
                                                            x-show="!notification.read_at"
                                                            class="btn btn-ghost btn-xs"
                                                            @click="markRead(notification)"
                                                        >
                                                            Mark read
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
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
                    @if (session('warning'))
                        <div class="alert alert-warning mb-4">
                            <span>{{ session('warning') }}</span>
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
