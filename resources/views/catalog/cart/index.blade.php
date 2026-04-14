@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="max-w-6xl mx-auto px-4">
            <!-- Page Title -->
            <h1 class="text-3xl font-bold text-gray-900 mb-8">Shopping Cart</h1>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Cart Items Section -->
                <div class="lg:col-span-2">
                    @if(!empty($cart) && count($cart) > 0)
                        <!-- Header Row -->
                        <div
                            class="bg-gray-100 grid grid-cols-4 gap-4 px-4 py-3 rounded-t-lg font-semibold text-gray-700 text-sm">
                            <div class="col-span-2">Item</div>
                            <div class="text-center">Quantity</div>
                            <div>Subtotal</div>
                        </div>

                        <!-- Cart Items -->
                        <div class="bg-white rounded-b-lg border border-gray-200 border-t-0 overflow-hidden">
                            @foreach($cart as $bookId => $item)
                                <x-catalog.cart-item :item="$item" :bookId="$bookId" />
                            @endforeach
                        </div>
                    @else
                        <!-- Empty Cart Message -->
                        <div class="bg-white rounded-lg border border-gray-200 p-8 text-center">
                            <svg class="w-16 h-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                            </svg>
                            <p class="text-gray-500 text-lg mb-4">Your cart is empty</p>
                            <a href="{{ route('books.index') }}"
                                class="inline-block bg-primary text-white font-semibold px-6 py-2 transition">
                                Continue Shopping
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Order Summary Section -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-lg border border-gray-200 p-6 sticky top-8">
                        <h2 class="text-xl font-bold text-gray-900 mb-6">Order Summary</h2>

                        @if(!empty($cart) && count($cart) > 0)
                            <!-- Subtotal -->
                            <div class="flex justify-between mb-4 pb-4 border-b border-gray-200">
                                <span class="text-gray-700">Subtotal</span>
                                <span class="font-semibold text-gray-900">
                                    
₱{{ number_format(collect($cart)->sum(fn($item) => $item['price'] * $item['quantity']), 2) }}
                                </span>
                            </div>

                            <!-- Shipping -->
                            <div class="flex justify-between mb-4 pb-4 border-b border-gray-200">
                                <span class="text-gray-700">Shipping</span>
                                <span class="font-semibold text-gray-900">
₱150.00</span>
                            </div>

                            <!-- Total -->
                            <div class="flex justify-between mb-6">
                                <span class="text-lg font-bold text-gray-900">Total</span>
                                <span class="text-lg font-bold text-gray-900">
                                    
₱{{ number_format(collect($cart)->sum(fn($item) => $item['price'] * $item['quantity']) + 150, 2) }}
                                </span>
                            </div>

                            <!-- Proceed to Checkout Button -->
                            <a href="{{ route('checkout.index') }}">
                                <button class="btn btn-primary w-full block text-white font-semibold py-3 transition">
                                    Proceed to Checkout
                                </button>
                            </a>
                        @else
                            <!-- Empty Cart Summary -->
                            <p class="text-gray-500 text-center py-4">Add items to see order summary</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Smooth transitions for quantity updates */
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type="number"] {
            -moz-appearance: textfield;
        }
    </style>
@endsection