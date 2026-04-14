@extends('layouts.app')

@section('content')
    <div class="min-h-[calc(100vh-70px)] bg-white antialiased dark:bg-gray-900 flex items-center justify-center px-4">
        <div class="max-w-2xl">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white sm:text-2xl mb-2 text-center">Thanks for your
                order!</h2>
            <p class="text-gray-500 dark:text-gray-400 mb-6 md:mb-8 text-center">Your order <a href="#"
                    class="font-medium text-gray-900 dark:text-white hover:underline">{{ $order->reference_number }}</a>
                will be processed within
                24 hours during working days. We will notify you by email once your order has been shipped.</p>
            <div
                class="space-y-4 sm:space-y-2 rounded-lg border border-gray-100 bg-gray-50 p-6 dark:border-gray-700 dark:bg-gray-800 mb-6 md:mb-8">
                <dl class="sm:flex items-center justify-between gap-4">
                    <dt class="font-normal mb-1 sm:mb-0 text-gray-500 dark:text-gray-400">Date</dt>
                    <dd class="font-medium text-gray-900 dark:text-white sm:text-end">
                        {{ $order->created_at->format('F j, Y') }}</dd>
                </dl>
                <dl class="sm:flex items-center justify-between gap-4">
                    <dt class="font-normal mb-1 sm:mb-0 text-gray-500 dark:text-gray-400">Name</dt>
                    <dd class="font-medium text-gray-900 dark:text-white sm:text-end">{{ Auth::user()->name }}</dd>
                </dl>
                <dl class="sm:flex items-center justify-between gap-4">
                    <dt class="font-normal mb-1 sm:mb-0 text-gray-500 dark:text-gray-400">Address</dt>
                    @php
                        $address = $order->street . ' ' . $order->baranggay . ', ' . $order->city . ', ' . $order->province;
                    @endphp
                    <dd class="font-medium text-gray-900 dark:text-white sm:text-end">{{ $address }}</dd>
                </dl>
                <dl class="sm:flex items-center justify-between gap-4">
                    <dt class="font-normal mb-1 sm:mb-0 text-gray-500 dark:text-gray-400">Email</dt>
                    <dd class="font-medium text-gray-900 dark:text-white sm:text-end">{{ Auth::user()->email }}</dd>
                </dl>
            </div>
            <div class="flex items-center justify-center space-x-4">
                <a href="{{ route('orders.show', [$order]) }}" class="btn btn-primary text-white">View Order</a>
                <a href="{{ route('books.index') }}" class="btn btn-outline">Return to Shopping</a>
            </div>
        </div>
    </div>
@endsection