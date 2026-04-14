@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-base-100">
        @isset($error)
            @php
                dd($error);
            @endphp
        @endisset
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 max-w-7xl mx-auto px-4 py-8">

            <!-- Left Column: Contact & Shipping Information -->
            <div class="lg:col-span-2">
                <form method="POST" action="{{ route('orders.store') }}">
                @csrf
                
                <!-- Contact Information -->
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-base-content mb-6">Contact information</h2>
                    <div class="mb-4">
                        <label class="text-base-content text-sm font-medium block mb-2">Full Name</label>
                        <input type="text" value="{{ $name }}" name="name"
                            class="input input-bordered w-full bg-base-100 border-neutral text-base-content focus:outline-none focus:border-primary" readonly/>
                    </div>

                    <div>
                        <label class="text-base-content text-sm font-medium block mb-2">Email address</label>
                        <input type="email" value="{{ $email }}" name="email"
                            class="input input-bordered w-full bg-base-100 border-neutral text-base-content focus:outline-none focus:border-primary" readonly/>
                    </div>
                </div>

                <!-- Shipping Address -->
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-base-content mb-6">Shipping address</h2>
                    
                    <div class="grid grid-cols-2 gap-4 mb-2">
                        <div class="mb-4">
                            <label class="text-base-content text-sm font-medium block mb-2">Street No.</label>
                            <input type="text" placeholder="" name="street"
                            class="input input-bordered w-full bg-base-100 border-neutral text-base-content focus:outline-none focus:border-primary" />
                        </div>

                        <div class="mb-4">
                            <label class="text-base-content text-sm font-medium block mb-2">Baranggay</label>
                            <input type="text" placeholder="" name="baranggay"
                                class="input input-bordered w-full bg-base-100 border-neutral text-base-content focus:outline-none focus:border-primary" />
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-4 mb-6">
                        <div>
                            <label class="text-base-content text-sm font-medium block mb-2">City</label>
                            <input type="text" placeholder="" name="city"
                                class="input input-bordered w-full bg-base-100 border-neutral text-base-content focus:outline-none focus:border-primary" />
                        </div>
                        <div>
                            <label class="text-base-content text-sm font-medium block mb-2">Province</label>
                            <input type="text" placeholder="" name="province"
                                class="input input-bordered w-full bg-base-100 border-neutral text-base-content focus:outline-none focus:border-primary" />
                        </div>
                        <div>
                            <label class="text-base-content text-sm font-medium block mb-2">Postal code</label>
                            <input type="text" placeholder="" name="postal_code"
                                class="input input-bordered w-full bg-base-100 border-neutral text-base-content focus:outline-none focus:border-primary" />
                        </div>
                    </div>
                </div>

                <!-- Continue Button -->
                <button class="btn w-full bg-primary hover:bg-accent text-primary-content border-0 px-8 py-3">
                    Process Order
                </button>
                </form>
            </div>

            <!-- Right Column: Order Summary -->
            <div class="lg:col-span-1">
                <div class="bg-base-200 p-6 sticky top-8">
                    <h2 class="text-2xl font-bold text-base-content mb-6">Order summary</h2>

                    <!-- Order Items -->
                    <div class="space-y-6 mb-6">
                        @foreach($cart as $item)
                        <div class="flex gap-4">
                            <div class="w-16 h-16 bg-base-300 flex-shrink-0"></div>
                            <div class="flex-grow">
                                <h3 class="font-semibold text-base-content">{{ $item['title'] }}</h3>
                                <p class="text-sm text-neutral">{{ $item['author'] }}</p>
                                <p class="text-sm text-neutral">Quantity: {{ $item['quantity'] }}</p>
                            </div>
                            <div class="text-right font-semibold text-base-content">₱{{ number_format($item['quantity'] * $item['price'], 2) }}</div>
                        </div>
                        @endforeach

                    <!-- Divider -->
                    <div class="border-t border-base-300 my-4"></div>
                    
                    <!-- Pricing Summary -->
                    <div class="space-y-3 mb-6">
                        <div class="flex justify-between text-base-content">
                            <span>Subtotal</span>
                            <span>₱{{ number_format($subTotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-base-content">
                            <span>Shipping</span>
                            <span>₱{{ number_format($shippingFee, 2) }}</span>
                        </div>
                    </div>

                    <!-- Divider -->
                    <div class="border-t border-base-300 my-4"></div>

                    <!-- Total -->
                    <div class="flex justify-between text-xl font-bold text-base-content">
                        <span>Total</span>
                        <span>₱{{ number_format($total, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection