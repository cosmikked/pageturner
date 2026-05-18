<aside class="bg-secondary text-secondary-content w-56 min-h-screen flex flex-col">

    {{-- ── Brand ───────────────────────────────────────────────── --}}
    <div class="px-5 pt-5 pb-4 border-b border-white/10">
        <p class="text-[10px] font-semibold text-white/30 uppercase tracking-[0.15em] mb-1">Admin Panel</p>
        <a href="{{ route('admin.dashboard') }}" class="text-xl font-bold tracking-tight">
            <span class="text-primary">Page</span><span class="text-white">Turner</span>
        </a>
    </div>

    {{-- ── Navigation ──────────────────────────────────────────── --}}
    <nav class="flex-1 py-3 overflow-y-auto">

        {{-- MAIN --}}
        <div class="px-5 pt-2 pb-1">
            <span class="text-[10px] font-semibold text-white/30 uppercase tracking-widest">Main</span>
        </div>
        <div class="space-y-px px-3">
            <a href="{{ route('admin.dashboard') }}"
                class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium transition-colors
                      {{ request()->routeIs('admin.dashboard') ? 'bg-white/15 text-white' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 7a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1V7zM13 7a1 1 0 011-1h6a1 1 0 011 1v3a1 1 0 01-1 1h-6a1 1 0 01-1-1V7zM13 15a1 1 0 011-1h6a1 1 0 011 1v2a1 1 0 01-1 1h-6a1 1 0 01-1-1v-2zM3 17a1 1 0 011-1h6a1 1 0 011 1v1a1 1 0 01-1 1H4a1 1 0 01-1-1v-1z" />
                </svg>
                Dashboard
            </a>
        </div>

        {{-- CATALOG --}}
        <div class="px-5 pt-5 pb-1">
            <span class="text-[10px] font-semibold text-white/30 uppercase tracking-widest">Catalog</span>
        </div>
        <div class="space-y-px px-3">
            <a href="{{ route('admin.categories.index') }}"
                class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium transition-colors
                      {{ request()->routeIs('admin.categories.*') ? 'bg-white/15 text-white' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                </svg>
                Category Management
            </a>
            <a href="{{ route('admin.books.index') }}"
                class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium transition-colors
                      {{ request()->routeIs('admin.books.*') ? 'bg-white/15 text-white' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
                Book Management
            </a>
        </div>

        {{-- SALES --}}
        <div class="px-5 pt-5 pb-1">
            <span class="text-[10px] font-semibold text-white/30 uppercase tracking-widest">Sales</span>
        </div>
        <div class="space-y-px px-3">
            <a href="{{ route('admin.orders.index') }}"
                class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium transition-colors
                      {{ request()->routeIs('admin.orders.*') ? 'bg-white/15 text-white' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span class="flex-1">Order Management</span>
            </a>
            <a href="{{ route('admin.reports.index') }}"
                class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium transition-colors
                      {{ request()->routeIs('admin.reports.*') ? 'bg-white/15 text-white' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 17v-6m4 6V7m4 10v-3M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
                Reports
            </a>
        </div>

        {{-- SYSTEM --}}
        <div class="px-5 pt-5 pb-1">
            <span class="text-[10px] font-semibold text-white/30 uppercase tracking-widest">System</span>
        </div>
        <div class="space-y-px px-3">
            <a href="{{ route('admin.users.index') }}"
                class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium transition-colors
                      {{ request()->routeIs('admin.users.*') ? 'bg-white/15 text-white' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                User Management
            </a>
            <a href="{{ route('admin.data-management.index') }}"
                class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium transition-colors
                      {{ request()->routeIs('admin.data-management.*') ? 'bg-white/15 text-white' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 17v-2m3 2v-4m3 4V7m4 10V5a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2z" />
                </svg>
                Data Management
            </a>
            <a href="{{ route('admin.audits.index') }}"
                class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium transition-colors
                      {{ request()->routeIs('admin.audits.*') ? 'bg-white/15 text-white' : 'text-white/60 hover:text-white hover:bg-white/10' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l3.414 3.414A1 1 0 0117 7.414V19a2 2 0 01-2 2z" />
                </svg>
                Audit Logs
            </a>
            <a href="#"
                class="flex items-center gap-2.5 px-3 py-2 text-sm font-medium transition-colors text-white/60 hover:text-white hover:bg-white/10">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Settings
            </a>
        </div>

    </nav>

    {{-- ── User footer ──────────────────────────────────────────── --}}
    <div class="px-4 py-3 border-t border-white/10 flex items-center gap-3">
        <div
            class="w-8 h-8 rounded-full bg-primary flex items-center justify-center text-primary-content text-sm font-bold flex-shrink-0">
            {{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-white truncate">{{ auth()->user()->name ?? 'Admin' }}</p>
            <p class="text-xs text-white/40">Super Admin</p>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" title="Logout" class="text-white/30 hover:text-white transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
            </button>
        </form>
    </div>

</aside>
