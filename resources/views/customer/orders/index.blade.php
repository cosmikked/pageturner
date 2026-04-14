@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-base-200 py-8">
        <div class="max-w-6xl mx-auto px-4">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex items-center gap-3 mb-2">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                    </svg>
                    <h1 class="text-3xl font-bold text-base-content">Order History</h1>
                </div>
                <p class="text-neutral text-sm">View and manage all your orders</p>
            </div>

            <!-- Search and Filter -->
            <div class="flex flex-col sm:flex-row gap-4 mb-8">
                <div class="flex-1">
                    <div class="relative">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="w-5 h-5 absolute left-3 top-3 text-neutral">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.5 5.5a7.5 7.5 0 0010.5 10.5z" />
                        </svg>
                        <input type="text" placeholder="Search by order number..."
                            class="w-full pl-10 pr-4 py-2 border border-base-300 bg-base-100 text-base-content placeholder-neutral focus:outline-none focus:border-primary">
                    </div>
                </div>
                <div class="sm:w-48">
                    <select
                        class="w-full px-4 py-2 border border-base-300 bg-base-100 text-base-content focus:outline-none focus:border-primary">
                        <option value="">All Orders</option>
                        <option value="processing">Processing</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
            </div>

            <!-- Orders List -->
            <div class="space-y-4">
                @forelse($orders as $order)
                    <!-- Order Card 1 -->
                    <div class="bg-base-100 border border-base-300 p-6">
                        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-4 mb-4">
                            <div>
                                <div class="flex items-center gap-3 mb-2">
                                    <span class="font-semibold text-base-content">{{ $order->reference_number }}</span>
                                    <span class="badge text-xs font-semibold px-3 py-1 
                                                @if($order->status === 'cancelled') badge-error text-error-content
                                                @elseif($order->status === 'processing' || $order->status === 'pending') badge-info text-info-content
                                                @elseif($order->status === 'completed') badge-success text-success-content
                                                @else badge-neutral text-neutral-content
                                                @endif">
                                        {{ ucfirst($order->status) }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 text-neutral text-sm">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                        stroke="currentColor" class="size-4">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                    </svg>

                                    {{ $order->created_at->format('F j, Y') }}
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-2xl font-bold text-primary mb-1">₱{{ $order->total_amount }}</div>
                                <div class="text-sm text-neutral">{{ $order->item_count }}
                                    {{ $order->item_count > 1 ? 'items' : 'item' }}
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-3 mb-4">
                            <img src="https://via.placeholder.com/60x60" alt="Product"
                                class="w-16 h-16 object-cover bg-base-300">
                        </div>

                        <a href="{{ route('orders.show', $order) }}"
                            class="flex btn btn-xs btn-primary btn-outline items-center gap-2 hover:text-white text-primary transition font-medium text-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            View Details
                        </a>
                    </div>


                @empty
                    <!-- Empty state (to show when no orders) -->
                    <div class="bg-base-100 border border-base-300 p-12 text-center hidden">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="w-16 h-16 mx-auto text-neutral mb-4 opacity-50">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15.75 10.5V6a3.75 3.75 0 00-3.75-3.75H6a3.75 3.75 0 00-3.75 3.75v9.75A3.75 3.75 0 006 21h9.75a3.75 3.75 0 003.75-3.75z" />
                        </svg>
                        <h3 class="text-lg font-semibold text-base-content mb-2">No orders found</h3>
                        <p class="text-neutral text-sm">You haven't placed any orders yet.</p>
                    </div>
                @endforelse
            </div>
        </div>
@endsection