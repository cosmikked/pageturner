@extends('layouts.app')

@section('content')
    {{-- Welcome Header --}}
    <div class="bg-gradient-to-r from-base-800 to-base-900 text-white py-10 px-4">
        <div class="max-w-7xl mx-auto">
            <p class="text-xs font-semibold uppercase tracking-widest text-base-content/60 mb-2">Welcome back</p>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-3xl md:text-4xl font-bold text-primary">{{ Auth::user()->name }}</h1>
                    <p class="text-sm text-base-content/70 mt-2">
                        You have <strong>{{ $pendingOrdersCount ?? 0 }} pending order</strong> and
                        <strong>{{ $booksAwaitingReview ?? 0 }} books waiting for your review.</strong>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <main class="max-w-7xl mx-auto px-4 py-8">
        {{-- Quick Links Section --}}
        <section class="mb-12">
            <h2 class="text-lg font-bold mb-4 text-base-content uppercase tracking-wide">Quick Links</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- Browse Books --}}
                <x-admin.quick-nav-card title="Browse Books" subtitle="Explore our full collection" href="/books" iconBg="bg-primary/10">
                    <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C6.5 6.253 2 10.998 2 17.001m20-11.748C21.5 6.253 17.5 10.998 17.5 17.001" />
                    </svg>
                </x-admin.quick-nav-card>

                {{-- Order History --}}
                <x-admin.quick-nav-card title="Order History" subtitle="View all past orders" href="/orders" iconBg="bg-info/10">
                    <svg class="w-6 h-6 text-info" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </x-admin.quick-nav-card>

                {{-- My Reviews --}}
                <x-admin.quick-nav-card title="My Reviews" subtitle="Manage book reviews" href="/reviews" iconBg="bg-warning/10">
                    <svg class="w-6 h-6 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                    </svg>
                </x-admin.quick-nav-card>

                {{-- Profile & Security --}}
                <x-admin.quick-nav-card title="Profile & Security" subtitle="Settings & 2FA" href="/profile" iconBg="bg-success/10">
                    <svg class="w-6 h-6 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </x-admin.quick-nav-card>
            </div>
        </section>

        {{-- Order Summary Stats --}}
        <section class="mb-12">
            <h2 class="text-lg font-bold mb-4 text-base-content uppercase tracking-wide">Order Summary</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-admin.stat-card label="Total Orders" :value="$totalOrders ?? 0" subLabel="Since Jan 2026" accentColor="bg-error">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                </x-admin.stat-card>

                <x-admin.stat-card label="Total Spent" :value="'₱' . number_format($totalSpent ?? 0, 2)" subLabel="Across all orders" accentColor="bg-info">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </x-admin.stat-card>

                <x-admin.stat-card label="Books Purchased" :value="$totalBooksPurchased ?? 0" subLabel="Total books owned" accentColor="bg-success">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C6.5 6.253 2 10.998 2 17.001m20-11.748C21.5 6.253 17.5 10.998 17.5 17.001" />
                    </svg>
                </x-admin.stat-card>
            </div>
        </section>

        <section class="mb-12">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-base-content uppercase tracking-wide">{{ $recommendationLabel }}</h2>
                <a href="/books" class="text-xs font-semibold text-primary hover:underline">Browse All Books</a>
            </div>

            @if(($recommendedBooks ?? collect())->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                    @foreach($recommendedBooks as $recommendation)
                        @include('catalog.partials.recommendation-card', ['recommendation' => $recommendation])
                    @endforeach
                </div>
            @else
                <div class="bg-base-200 border border-base-300 p-6 text-center rounded">
                    <p class="text-base-content/60">Recommendations will appear here as you browse and order books.</p>
                </div>
            @endif
        </section>

        {{-- Order Status Summary --}}
        <section class="mb-12">
            <h2 class="text-lg font-bold mb-4 text-base-content uppercase tracking-wide">Order Status</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <x-admin.order-status-card status="Pending" :count="$pendingOrdersCount ?? 0" accentBg="bg-warning" countColor="text-warning">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                </x-admin.order-status-card>

                <x-admin.order-status-card status="Shipped" :count="$shippedOrdersCount ?? 0" accentBg="bg-info" countColor="text-info">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M4 4a2 2 0 00-2 2v4a2 2 0 002 2V6h10a2 2 0 00-2-2H4zm2 6a2 2 0 012-2h8a2 2 0 012 2v4a2 2 0 01-2 2H8a2 2 0 01-2-2v-4zm6 4a2 2 0 100-4 2 2 0 000 4z" />
                    </svg>
                </x-admin.order-status-card>

                <x-admin.order-status-card status="Delivered" :count="$deliveredOrdersCount ?? 0" accentBg="bg-success" countColor="text-success">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                </x-admin.order-status-card>

                <x-admin.order-status-card status="Cancelled" :count="$cancelledOrdersCount ?? 0" accentBg="bg-error" countColor="text-error">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </x-admin.order-status-card>
            </div>
        </section>

        {{-- Recently Purchased Books --}}
        <section class="mb-12">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-base-content uppercase tracking-wide">Recently Purchased Books</h2>
                <a href="/orders" class="text-xs font-semibold text-error hover:underline">All Orders</a>
            </div>

            @if($recentBooks && count($recentBooks) > 0)
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                    @foreach($recentBooks as $book)
                        <a href="/books/{{ $book->id }}"
                            class="card bg-base-200 shadow-md hover:shadow-lg transition-shadow flex flex-col group">
                            {{-- Book Cover --}}
                            <figure class="px-3 pt-3 overflow-hidden rounded-t">
                                <img src="{{ $book->cover_image_url ?? 'https://via.placeholder.com/150x200' }}"
                                    alt="{{ $book->title }}"
                                    class="rounded object-cover w-full h-48 group-hover:scale-105 transition-transform duration-200" />
                            </figure>

                            {{-- Card Body --}}
                            <div class="card-body px-3 pt-2 pb-3 flex flex-col gap-1 flex-1">
                                <h3 class="font-bold text-xs leading-snug line-clamp-2 group-hover:text-primary">
                                    {{ $book->title }}
                                </h3>

                                <p class="text-xs text-base-content/60">{{ $book->author ?? 'Unknown' }}</p>

                                {{-- Star Ratings --}}
                                <div class="flex items-center gap-0.5 mt-1">
                                    @php $rating = floor($book->average_rating ?? 0); @endphp
                                    @for($i = 1; $i <= 5; $i++)
                                        <svg class="w-3 h-3 fill-current {{ $i <= $rating ? 'text-warning' : 'text-base-content/20' }}"
                                            viewBox="0 0 20 20">
                                            <path
                                                d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.37 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118L10 15.347l-3.95 2.878c-.784.57-1.838-.197-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L2.064 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69L9.05 2.927z" />
                                        </svg>
                                    @endfor
                                </div>

                                {{-- Price --}}
                                <p class="text-sm font-bold mt-1 text-primary">
                                    ₱{{ number_format($book->price, 2) }}
                                </p>

                                {{-- Status Badge --}}
                                @php
                                    $hasReview = $userReviews->where('book_id', $book->id)->isNotEmpty();
                                    $orderStatus = strtolower($book->order_status ?? '');
                                @endphp
                                <div class="mt-auto pt-2">
                                    @if($hasReview)
                                        <span class="badge badge-sm badge-success text-xs">
                                            REVIEWED
                                        </span>
                                    @elseif($orderStatus)
                                        <span class="badge badge-sm @switch($orderStatus) @case('pending') badge-warning @break @case('shipped') badge-info @break @case('completed') badge-success @break @case('cancelled') badge-error @break @default badge-neutral @endswitch text-xs">
                                            {{ strtoupper(match($orderStatus) {
                                                'pending' => 'Pending',
                                                'shipped' => 'Shipped',
                                                'completed' => 'Delivered',
                                                'cancelled' => 'Cancelled',
                                                default => $orderStatus
                                            }) }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="bg-base-200 border border-base-300 p-8 text-center rounded">
                    <p class="text-base-content/60">No books purchased yet. <a href="/books" class="link link-primary">Browse books</a></p>
                </div>
            @endif
        </section>

        {{-- Review Activity & Account Status --}}
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Review Activity --}}
            <div class="lg:col-span-2">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-base-content uppercase tracking-wide">Review Activity</h2>
                    <a href="/reviews" class="text-xs font-semibold text-primary hover:underline">See All</a>
                </div>

                @if($userReviews && count($userReviews) > 0)
                    <div class="space-y-3">
                        @foreach($userReviews as $review)
                            <x-customer.review-activity-card
                                bookTitle="{{ $review->book->title ?? '' }}"
                                bookCover="{{ $review->book->cover_image_url ?? '' }}"
                                authorName="{{ $review->book->author ?? '' }}"
                                :rating="$review->rating"
                                reviewText="{{ $review->comment ?? '' }}"
                                reviewDate="{{ $review->created_at->format('M d, Y') }}" />
                        @endforeach
                    </div>
                @else
                    <div class="bg-base-200 border border-base-300 p-6 text-center rounded">
                        <p class="text-base-content/60">No reviews yet. Start reading and share your thoughts!</p>
                    </div>
                @endif
            </div>

            {{-- Account Status --}}
            <div>
                <h2 class="text-lg font-bold text-base-content uppercase tracking-wide mb-4">Account Status</h2>
                <x-customer.account-status-card
                    :email="Auth::user()->email"
                    emailVerified="{{ Auth::user()->email_verified_at ? true : false }}"
                    :twoFactorEnabled="Auth::user()->two_factor_secret ? true : false"
                    memberSince="{{ Auth::user()->created_at->format('M d, Y') }}"
                    accountRole="Customer" />
            </div>
        </section>
    </main>
@endsection
