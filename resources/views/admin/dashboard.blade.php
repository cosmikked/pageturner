@extends('layouts.admin')

@section('page-title', 'Dashboard')
@section('breadcrumb', 'Admin › Overview')

@section('content')

    {{-- ── Page header ──────────────────────────────────────────────── --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-base-content">
                Good morning, <span class="text-primary">Admin</span>
            </h2>
            <p class="text-sm text-base-content/50 mt-0.5">{{ now()->format('l, F j, Y') }}</p>
        </div>
        <div class="flex gap-2 flex-shrink-0">
            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline btn-sm gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                View Orders
            </a>
            <a href="{{ route('admin.data-management.index') }}" class="btn btn-outline btn-sm gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 17v-2m3 2v-4m3 4V7m4 10V5a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2z" />
                </svg>
                Data Management
            </a>
            <a href="{{ route('admin.books.create') }}" class="btn btn-primary btn-sm gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                ADD BOOK
            </a>
        </div>
    </div>

    {{-- ── Stat cards ───────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">

        <x-admin.stat-card label="Total Users" value="{{ $totalUserCount }}" sub-label="↑34 this month"
            accent-color="bg-blue-500">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0" />
            </svg>
        </x-admin.stat-card>

        <x-admin.stat-card label="Total Books" value="{{ $totalBookCount }}" sub-label="↑12 this month"
            accent-color="bg-primary">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
            </svg>
        </x-admin.stat-card>

        <x-admin.stat-card label="Categories" value="{{ $totalCategoryCount }}" sub-label="↑1 added recently"
            accent-color="bg-violet-500">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
            </svg>
        </x-admin.stat-card>

        <x-admin.stat-card label="Total Orders" value="{{ $totalOrderCount }}" sub-label="↑8.3% vs last month"
            accent-color="bg-success">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
        </x-admin.stat-card>

    </div>

    {{-- ── Quick navigation ─────────────────────────────────────────── --}}
    <div class="mb-6">
        <p class="text-xs font-semibold text-base-content/40 uppercase tracking-widest mb-3">Quick Navigation</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">

            <x-admin.quick-nav-card title="Book Management" subtitle="247 books listed"
                href="{{ route('admin.books.index') }}" icon-bg="bg-orange-100">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-orange-500" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
            </x-admin.quick-nav-card>

            <x-admin.quick-nav-card title="Category Management" subtitle="6 active categories"
                href="{{ route('admin.categories.index') }}" icon-bg="bg-blue-100">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-500" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                </svg>
            </x-admin.quick-nav-card>

            <x-admin.quick-nav-card title="Order Management" subtitle="3 pending orders" href="#" icon-bg="bg-green-100">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-500" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </x-admin.quick-nav-card>

            <x-admin.quick-nav-card title="User Management" subtitle="1,048 registered users" href="#"
                icon-bg="bg-purple-100">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-purple-500" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </x-admin.quick-nav-card>

            <x-admin.quick-nav-card title="Data Management" subtitle="Backups, audits, imports, and health"
                href="{{ route('admin.data-management.index') }}" icon-bg="bg-slate-100">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-slate-600" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 17v-2m3 2v-4m3 4V7m4 10V5a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2z" />
                </svg>
            </x-admin.quick-nav-card>

        </div>
    </div>

    {{-- ── Order status summary ─────────────────────────────────────── --}}
    <div class="mb-6">
        <p class="text-xs font-semibold text-base-content/40 uppercase tracking-widest mb-3">Order Status Summary</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">

            <x-admin.order-status-card status="Pending" description="Awaiting processing" count="{{ $totalPendingOrders }}"
                accent-bg="bg-warning" count-color="text-warning">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-admin.order-status-card>

            <x-admin.order-status-card status="Processing" description="Being prepared" count="{{ $totalProcessingOrders }}"
                accent-bg="bg-info" count-color="text-info">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </x-admin.order-status-card>

            <x-admin.order-status-card status="Shipped" description="In transit" count="{{ $totalShippedOrders }}"
                accent-bg="bg-blue-400" count-color="text-blue-500">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                </svg>
            </x-admin.order-status-card>

            <x-admin.order-status-card status="Completed" description="Delivered" count="{{ $totalCompletedOrders }}"
                accent-bg="bg-success" count-color="text-success">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7" />
                </svg>
            </x-admin.order-status-card>

            <x-admin.order-status-card status="Cancelled" description="Cancelled" count="{{ $totalCancelledOrders }}"
                accent-bg="bg-error" count-color="text-error">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </x-admin.order-status-card>

        </div>
    </div>

    {{-- ── Recent orders ────────────────────────────────────────────── --}}
    <div class="mb-8">
        <div class="flex items-end justify-between mb-3">
            <div>
                <h3 class="text-lg font-bold text-base-content">Recent Orders</h3>
                <p class="text-xs text-base-content/40">Latest 10 orders placed</p>
            </div>
            <a href="#" class="btn btn-outline btn-sm">View All Orders →</a>
        </div>

        <div class="bg-base-100 border border-base-300 overflow-x-auto">
            <table class="table table-sm w-full">
                <thead>
                    <tr class="bg-base-200 border-b border-base-300">
                        <th class="text-xs font-semibold text-base-content/50 uppercase tracking-wide py-3">Order ID</th>
                        <th class="text-xs font-semibold text-base-content/50 uppercase tracking-wide py-3">Customer</th>
                        <th class="text-xs font-semibold text-base-content/50 uppercase tracking-wide py-3">Items</th>
                        <th class="text-xs font-semibold text-base-content/50 uppercase tracking-wide py-3">Total</th>
                        <th class="text-xs font-semibold text-base-content/50 uppercase tracking-wide py-3">Status</th>
                        <th class="text-xs font-semibold text-base-content/50 uppercase tracking-wide py-3">Date</th>
                        <th class="text-xs font-semibold text-base-content/50 uppercase tracking-wide py-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentOrders as $order)
                        <tr class="border-b border-base-200 hover:bg-base-200 transition-colors">
                            <td class="font-mono font-semibold text-sm">#ORD-{{ $order['reference_number'] }}</td>
                            <td>
                                <p class="font-medium text-sm text-base-content">{{ $order->customer->name }}</p>
                                <p class="text-xs text-primary">{{ $order->customer->email }}</p>
                            </td>
                            <td class="text-sm text-base-content/60">
                                {{ $order['item_count'] }} {{ $order['item_count'] === 1 ? 'item' : 'items' }}
                            </td>
                            <td class="font-semibold text-sm">₱{{ $order['total_amount'] }}</td>
                            <td><x-admin.status-badge :status="$order['status']" /></td>
                            <td class="text-sm text-base-content/50">
                                {{ \Carbon\Carbon::parse($order['created_at'])->format('M d, Y') }}</td>
                            <td>
                                <button class="btn btn-outline btn-xs gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    View
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── Recent customer reviews ──────────────────────────────────── --}}
    <div>
        <div class="flex items-end justify-between mb-3">
            <div>
                <h3 class="text-lg font-bold text-base-content">Recent Customer Reviews</h3>
                <p class="text-xs text-base-content/40">Latest feedback from readers</p>
            </div>
        </div>

        @php
            $reviews = [
                [
                    'initials' => 'ME',
                    'avatarBg' => 'bg-orange-500',
                    'name' => 'Michaela Endino',
                    'book' => 'Delenitri Qui Quos',
                    'rating' => 5,
                    'isNew' => true,
                    'date' => 'Feb 16, 2026',
                    'text' => 'Absolutely loved this book! The storytelling was gripping from start to finish. Would highly recommend to any reader.'
                ],
                [
                    'initials' => 'RS',
                    'avatarBg' => 'bg-blue-500',
                    'name' => 'Rj Santos',
                    'book' => 'Sunt Aperiam',
                    'rating' => 4,
                    'isNew' => true,
                    'date' => 'Feb 15, 2026',
                    'text' => "Great read overall. The author's perspective on the topic was refreshing and well-researched."
                ],
                [
                    'initials' => 'RG',
                    'avatarBg' => 'bg-green-600',
                    'name' => 'Ramon Gomez',
                    'book' => 'Sit Eveniet Aut',
                    'rating' => 5,
                    'isNew' => false,
                    'date' => 'Feb 14, 2026',
                    'text' => "One of the best fiction books I've read this year. The plot twists kept me on the edge of my seat."
                ],
                [
                    'initials' => 'CT',
                    'avatarBg' => 'bg-purple-600',
                    'name' => 'Clara Torres',
                    'book' => 'Corporis Rerum',
                    'rating' => 3,
                    'isNew' => false,
                    'date' => 'Feb 14, 2026',
                    'text' => 'Decent mystery novel but felt the ending was a bit rushed. The character development was solid though.'
                ],
                [
                    'initials' => 'SM',
                    'avatarBg' => 'bg-amber-600',
                    'name' => 'Sofia Mendoza',
                    'book' => 'Velit Esse Cillum',
                    'rating' => 5,
                    'isNew' => false,
                    'date' => 'Feb 13, 2026',
                    'text' => 'A masterpiece! Every chapter was more compelling than the last. Already looking for more by this author.'
                ],
            ];
        @endphp

        <div class="bg-base-100 border border-base-300 divide-y divide-base-300">
            @foreach($recentReviews as $review)
                <div class="p-5 flex gap-4">
                    {{-- Avatar --}}
                    <x-admin.avatar :name="$review->customer->name" />

                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2 flex-wrap">
                            <div class="flex items-baseline gap-1 flex-wrap">
                                <span class="font-semibold text-sm text-base-content">{{ $review->customer->name }}</span>
                                <span class="text-xs text-base-content/40">on</span>
                                <span class="text-sm font-medium text-base-content/70">{{ $review->book->title }}</span>
                                <span class="text-yellow-400 text-xs tracking-tight ml-1">
                                    @for($i = 1; $i <= 5; $i++){{ $i <= $review['rating'] ? '★' : '☆' }}@endfor
                                </span>
                            </div>
                        </div>
                        <p class="text-sm text-base-content/60 mt-1 leading-relaxed">{{ $review['comment'] }}</p>
                        <p class="text-xs text-base-content/30 mt-1.5">{{ \Carbon\Carbon::parse($review['created_at'])->format('M d, Y') }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

@endsection
