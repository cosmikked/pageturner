@extends('layouts.admin')

@section('content')
    <!-- ══ ORDER MANAGEMENT ═════════════════════ -->
    <div class="w-full">
        <!-- Page Header -->
        <div class="mb-8">
            <h2 class="text-3xl font-bold text-base-content">Order Management</h2>
            <p class="text-base-content/60 mt-1">Track and manage customer orders</p>
        </div>

        <!-- Stat Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
            <x-admin.order-status-card status="Pending" description="Awaiting processing" :count="3" accentBg="bg-warning"
                countColor="text-warning">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-admin.order-status-card>

            <x-admin.order-status-card status="Processed" description="Ready to ship" :count="5" accentBg="bg-info"
                countColor="text-info">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </x-admin.order-status-card>

            <x-admin.order-status-card status="Shipped" description="In transit" :count="7" accentBg="bg-primary"
                countColor="text-primary">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                </svg>
            </x-admin.order-status-card>

            <x-admin.order-status-card status="Completed" description="Delivered" :count="112" accentBg="bg-success"
                countColor="text-success">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7" />
                </svg>
            </x-admin.order-status-card>

            <x-admin.order-status-card status="Cancelled" description="Refunded" :count="8" accentBg="bg-error"
                countColor="text-error">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </x-admin.order-status-card>
        </div>

        <!-- Toolbar -->
        <div class="card bg-base-100 border border-base-300 mb-6">
            <div class="card-body p-4">
                <div class="flex flex-col lg:flex-row gap-3 items-stretch lg:items-center">
                    <!-- Search Box -->
                    <div class="join flex-1">
                        <input type="text" placeholder="Search by order ID or customer…"
                            class="input input-bordered input-sm join-item w-full" />
                        <button class="btn btn-sm btn-ghost join-item">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </button>
                    </div>

                    <!-- Status Filter -->
                    <select class="select select-bordered select-sm w-full lg:w-auto" id="order-status-filter">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="processed">Processed</option>
                        <option value="shipped">Shipped</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>

                    <!-- Date Range Filters -->
                    <input type="date" class="input input-bordered input-sm w-full lg:w-auto" />
                    <input type="date" class="input input-bordered input-sm w-full lg:w-auto" />
                </div>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="card bg-base-100 border border-base-300 overflow-x-auto">
            <div class="overflow-x-auto">
                <table class="table table-zebra w-full">
                    <thead>
                        <tr class="border-b border-base-300 bg-base-200">
                            <th class="cursor-pointer">Order ID</th>
                            <th>Customer</th>
                            <th>Address</th>
                            <th>Items</th>
                            <th class="cursor-pointer">Total</th>
                            <th>Status</th>
                            <th class="cursor-pointer">Date</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="orders-tbody">
                        <!-- Orders will be populated here -->
                        @foreach($orders as $order)
                            <tr>
                                <td class="font-semibold">ORD-{{ $order->reference_number }}</td>
                                <td>{{ $order->customer->name }}</td>
                                <td class="text-sm text-base-content/70">{{ $order->getFullAddress() }}</td>
                                <td>{{ $order->item_count }}</td>
                                <td class="font-semibold">₱{{ $order->total_amount }}</td>
                                <td>
                                    <div class="badge badge-outline {{ $order->getStatusBadgeClass() }}">
                                        {{ $order->getStatusLabel() }}
                                    </div>
                                </td>
                                <td class="text-sm">{{ $order->created_at->format('F j, Y') }}</td>
                                <td>
                                    <div class="flex gap-2 justify-center">
                                        <div class="dropdown dropdown-end">
                                            <button class="btn btn-xs btn-ghost" tabindex="0" title="Actions">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path
                                                        d="M12 8c1.1 0 2-0.9 2-2s-0.9-2-2-2-2 0.9-2 2 0.9 2 2 2zm0 2c-1.1 0-2 0.9-2 2s0.9 2 2 2 2-0.9 2-2-0.9-2-2-2zm0 6c-1.1 0-2 0.9-2 2s0.9 2 2 2 2-0.9 2-2-0.9-2-2-2z" />
                                                </svg>
                                            </button>
                                            <ul tabindex="0"
                                                class="dropdown-content z-[1] menu p-2 shadow bg-base-100 rounded-box w-52">
                                                <li>
                                                    <form method="POST" action="{{ route('admin.orders.edit', [$order]) }}"
                                                        class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="pending">
                                                        <button type="submit" {{ $order->status === 'pending' ? 'disabled' : '' }}
                                                            class="{{ $order->status === 'pending' ? 'opacity-50 cursor-not-allowed' : '' }}">
                                                            Mark as Pending
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" action="{{ route('admin.orders.edit', [$order]) }}"
                                                        class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="processing">
                                                        <button type="submit" {{ $order->status === 'processing' ? 'disabled' : '' }}
                                                            class="{{ $order->status === 'processing' ? 'opacity-50 cursor-not-allowed' : '' }}">
                                                            Mark as Processing
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" action="{{ route('admin.orders.edit', [$order]) }}"
                                                        class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="shipped">
                                                        <button type="submit" {{ $order->status === 'shipped' ? 'disabled' : '' }}
                                                            class="{{ $order->status === 'shipped' ? 'opacity-50 cursor-not-allowed' : '' }}">
                                                            Mark as Shipped
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" action="{{ route('admin.orders.edit', [$order]) }}"
                                                        class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="completed">
                                                        <button type="submit" {{ $order->status === 'completed' ? 'disabled' : '' }}
                                                            class="{{ $order->status === 'completed' ? 'opacity-50 cursor-not-allowed' : '' }}">
                                                            Mark as Completed
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" action="{{ route('admin.orders.edit', [$order]) }}"
                                                        class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="cancelled">
                                                        <button type="submit" {{ $order->status === 'cancelled' ? 'disabled' : '' }}
                                                            class="text-error {{ $order->status === 'cancelled' ? 'opacity-50 cursor-not-allowed' : '' }}">
                                                            Cancel Order
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Table Footer with Pagination -->
            <div class="p-4">
                {{ $orders->links() }}
            </div>
        </div>
    </div>
@endsection