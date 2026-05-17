@extends('layouts.app')

@section('content')
    <section class="py-12 relative bg-white min-h-[calc(100vh-70px)]">
        <div class="w-full max-w-7xl px-4 md:px-5 lg:px-5 mx-auto">
            <div class="w-full flex-col justify-start items-start lg:gap-10 gap-6 inline-flex">
                <h2 class="text-center text-black text-3xl font-bold font-manrope leading-normal">Order Tracking</h2>
                <div class="w-full flex-col justify-start items-start gap-2 flex">
                    <h3 class="text-gray-900 text-xl font-semibold font-manrope leading-5">Order Reference Number:
                        <span class="font-medium ">{{ $order->reference_number }}</span>
                    </h3>
                    <h4 class="text-gray-600 text-lg font-medium leading-loose">Date Ordered:
                        {{ $order->created_at->format('F j, Y') }}
                    </h4>
                    <a href="{{ route('orders.invoice', $order) }}" class="btn btn-sm btn-outline mt-2">Download Invoice</a>
                </div>
                <div class="w-full flex-col justify-center items-start gap-8 flex">
                    @php
                        $statuses = ['pending', 'processing', 'shipped', 'completed'];
                        $statusLabels = ['Pending', 'Processing', 'Shipped', 'Completed'];
                        $currentStatusIndex = array_search($order->status, $statuses);
                        if ($currentStatusIndex === false && $order->status === 'cancelled') {
                            $currentStatusIndex = -1;
                        }
                    @endphp

                    @if ($order->status === 'cancelled')
                        <div class="alert alert-error w-full">
                            <span>This order has been cancelled.</span>
                        </div>
                    @endif

                    <ul class="steps w-full {{ $order->status === 'cancelled' ? 'opacity-50' : '' }}">
                        <li class="step {{ $currentStatusIndex >= 0 ? 'step-primary' : '' }}">Pending</li>
                        <li class="step {{ $currentStatusIndex >= 1 ? 'step-primary' : '' }}">Processing</li>
                        <li class="step {{ $currentStatusIndex >= 2 ? 'step-primary' : '' }}">Shipped</li>
                        <li class="step {{ $currentStatusIndex >= 3 ? 'step-primary' : '' }}">Completed</li>
                    </ul>
                </div>
                <div class="w-full lg:flex gap-8">
                    <!-- Items Section (Left) -->
                    <div class="flex-1 flex-col justify-start items-start gap-7 flex">
                        @php
                            $subtotal = $order->orderItems->sum(function ($item) {
                                return $item->unit_price * $item->quantity;
                            });
                            $shippingFee = 150;
                            $total = $subtotal + $shippingFee;
                        @endphp
                        <div class="w-full bg-base-100 border border-base-300">
                            @foreach ($order->orderItems as $item)
                                <div class="p-6 border-b border-base-200 last:border-b-0">
                                    <div class="flex gap-4">
                                        <!-- Book Image -->
                                        <div class="flex-shrink-0">
                                            <img src="{{ $item->book->cover_image_url ?? 'https://via.placeholder.com/100' }}"
                                                alt="{{ $item->book->title }}" class="w-24 h-32 object-cover rounded">
                                        </div>

                                        <!-- Book Info -->
                                        <div class="flex-1">
                                            <h4 class="text-base-content text-lg font-semibold">{{ $item->book->title }}</h4>
                                            <p class="text-base-content/60 text-sm mb-4">by {{ $item->book->author }}</p>
                                            {{-- @php
                                            dd([
                                            'user_id' => auth()->user()->id,
                                            'book_id' => $item->book->id,
                                            'order_id' => $order->id,
                                            'order_status' => $order->status,
                                            'all_user_orders' => auth()->user()->orders()->pluck('id', 'status')->toArray(),
                                            'completed_orders' => auth()->user()->orders()->where('status',
                                            'completed')->pluck('id')->toArray(),
                                            'order_items_in_completed' => auth()->user()->orders()
                                            ->where('status', 'completed')
                                            ->with('orderItems')
                                            ->get()
                                            ->map(fn($o) => [
                                            'order_id' => $o->id,
                                            'book_ids' => $o->orderItems->pluck('book_id')->toArray()
                                            ])->toArray(),
                                            'can_create_result' => auth()->user()->can('create', $item->book),
                                            ]);
                                            @endphp --}}
                                            @can('create', [\App\Models\Review::class, $item->book])
                                                <a href="{{ route('books.show', $item->book) }}"
                                                    class="btn btn-sm btn-primary btn-outline">
                                                    Write a Review
                                                </a>
                                            @endcan
                                        </div>

                                        <!-- Price Section (Right) -->
                                        <div class="text-right flex-shrink-0 flex flex-col justify-start">
                                            <div class="text-xs text-base-content/60 mb-1">Qty: {{ $item->quantity }}</div>
                                            <div class="text-sm text-base-content/70 mb-3">
                                                ₱{{ number_format($item->unit_price, 2) }} each</div>
                                            <p class="text-base-content text-lg font-semibold">
                                                ₱{{ number_format($item->unit_price * $item->quantity, 2) }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Totals -->
                        <div class="w-full bg-white p-6 space-y-4 border border-base-300">
                            <div class="flex justify-between items-center">
                                <span class="text-base-content/70">Subtotal</span>
                                <span class="text-base-content font-semibold">₱{{ number_format($subtotal, 2) }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-base-content/70">Shipping</span>
                                <span class="text-base-content font-semibold">₱{{ number_format($shippingFee, 2) }}</span>
                            </div>
                            <div class="border-t border-base-200 pt-4 flex justify-between items-center">
                                <span class="text-base-content text-lg font-bold">Total</span>
                                <span class="text-primary text-lg font-bold">₱{{ number_format($total, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Shipping Address Section (Right) -->
                    <div class="lg:w-80 mt-8 lg:mt-0">
                        <div class="bg-base-100 border border-base-300 p-6">
                            <div class="flex items-center gap-3 mb-6">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path
                                        d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"
                                        fill="currentColor" class="text-primary" />
                                </svg>
                                <h3 class="text-base-content text-lg font-semibold">Shipping Address</h3>
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <p class="text-base-content font-semibold">{{ Auth::user()->name }}</p>
                                </div>
                                <div class="text-base-content/70 text-sm space-y-1">
                                    <p>{{ $order->street }}</p>
                                    <p>{{ $order->baranggay }}</p>
                                    <p>{{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}</p>
                                    <p class="text-base-content/60">{{ $order->country }}</p>
                                </div>
                                <div class="pt-3 border-t border-base-200">
                                    <p class="text-base-content/70 text-sm">
                                        <span class="font-medium">Email:</span> {{ Auth::user()->email }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
