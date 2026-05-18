@extends('layouts.app')

@section('content')
    @php
        $bookPlaceholder = asset('images/book-placeholder.svg');
    @endphp

    <div class="min-h-screen bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 py-12">
            <!-- Book Detail Container -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-16">
                <!-- Left: Book Image -->
                <div class="flex flex-col gap-4">
                    <!-- Book Cover Image -->
                    <div class="bg-base-200 rounded-lg overflow-hidden max-w-md mx-auto lg:mx-0">
                        <img src="{{ $book->cover_image_url ?: $bookPlaceholder }}" alt="{{ $book->title }}"
                            onerror="this.onerror=null;this.src='{{ $bookPlaceholder }}';"
                            class="w-full h-auto max-h-[32rem] object-contain" />
                    </div>
                </div>

                <!-- Right: Product Details -->
                <div class="flex flex-col gap-3">
                    <!-- Category Label -->
                    <span class="badge badge-outline badge-primary">{{ $book->category->name ?? 'Uncategorized' }}</span>

                    <!-- Title -->
                    <h1 class="text-xl md:text-2xl font-bold text-gray-900">{{ $book->title }}</h1>

                    <!-- Author -->
                    <p class="text-sm text-gray-600">By <span class="text-gray-700">{{ $book->author }}</span>
                    </p>

                    <!-- Rating and Reviews -->
                    <div class="flex items-center gap-2">
                        <div class="flex items-center gap-0.5">
                            @for($i = 1; $i <= 5; $i++)
                                <svg class="w-4 h-4 fill-current {{ $i <= floor($book->getAverageRating() ?? 0) ? 'text-yellow-400' : 'text-gray-300' }}"
                                    viewBox="0 0 20 20">
                                    <path
                                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.37 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118L10 15.347l-3.95 2.878c-.784.57-1.838-.197-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L2.064 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69L9.05 2.927z" />
                                </svg>
                            @endfor
                        </div>
                        <span class="text-sm text-gray-800">{{ number_format($book->getAverageRating() ?? 0, 1) }}</span>
                        <span class="text-sm text-gray-600">{{ $book->reviews()->count() > 0 ? '| In stock' : '' }}</span>
                    </div>

                    <!-- Price -->
                    <span class="text-xl font-bold text-gray-900">₱{{ number_format($book->price, 2) }}</span>

                    <!-- Quantity Selector and Add to Cart -->
                    <form method="POST" action="" class="contents">
                        @csrf
                        <input type="hidden" name="book_id" value="{{ $book->id }}">

                        <div class="flex items-center gap-4">
                            <div class="flex items-center border border-gray-300 rounded-md">
                                <button type="button"
                                    class="px-4 py-1 text-lg font-semibold text-gray-600 bg-white hover:bg-gray-100"
                                    onclick="decrementQuantity()">−</button>
                                <input type="number" id="quantity" name="quantity" value="1" min="1"
                                    max="{{ $book->stock_quantity }}"
                                    class="w-16 px-4 py-1 text-center border-none bg-white font-semibold" />
                                <button type="button"
                                    class="px-4 py-1 text-lg font-semibold bg-white hover:bg-gray-100 text-gray-600"
                                    onclick="incrementQuantity()">+</button>
                            </div>

                            <button type="submit" class="btn btn-md btn-primary flex-1" {{ $book->stock_quantity === 0 ? 'disabled' : '' }}>
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                    stroke="currentColor" class="size-6">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                                </svg>
                                Add to Cart
                            </button>
                        </div>
                    </form>

                    <script>
                        const maxQuantity = {{ $book->stock_quantity }};

                        function incrementQuantity() {
                            const input = document.getElementById('quantity');
                            const currentValue = parseInt(input.value) || 1;
                            if (currentValue < maxQuantity) {
                                input.value = currentValue + 1;
                            }
                        }

                        function decrementQuantity() {
                            const input = document.getElementById('quantity');
                            const currentValue = parseInt(input.value) || 1;
                            if (currentValue > 1) {
                                input.value = currentValue - 1;
                            }
                        }
                    </script>

                    <!-- Shipping and Secure Info -->
                    <div class="flex gap-6 py-4 border-t border-base-300">
                        <div class="flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-base-content/60" viewBox="0 0 20 20"
                                fill="currentColor">
                                <path
                                    d="M8 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM15 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z" />
                                <path
                                    d="M3 4a1 1 0 00-1 1v10a1 1 0 001 1h1.05a2.5 2.5 0 014.9 0H10a1 1 0 001-1V5a1 1 0 00-1-1H3zM14 7a1 1 0 00-1 1v6.05A2.5 2.5 0 0015.95 16H17a1 1 0 001-1v-5a1 1 0 00-.293-.707l-2-2A1 1 0 0015 7h-1z" />
                            </svg>
                            <span class="text-sm text-base-content/60">Free shipping over ₱500</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-base-content/60" viewBox="0 0 20 20"
                                fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z"
                                    clip-rule="evenodd" />
                            </svg>
                            <span class="text-sm text-base-content/60">Secure checkout</span>
                        </div>
                    </div>

                    <!-- Book Details Grid -->
                    <div class="grid grid-cols-2 gap-6 py-6 border-t border-base-300">
                        <div>
                            <p class="text-sm font-semibold text-base-content/60">ISBN</p>
                            <p class="text-base font-semibold text-base-content">{{ $book->isbn ?? 'N/A' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-base-content/60">Published</p>
                            <p class="text-base font-semibold text-base-content">{{ $book->publication_year ?? 'N/A' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs: Description and Reviews -->
            <div class="border-t-2 border-base-300">
                <!-- Tabs Navigation -->
                <div class="tabs mb-8">
                    <input type="radio" name="book_tabs" role="tab"
                        class="tab bg-transparent border-0 !outline-none !ring-0 ring-transparent focus:!outline-none focus:!ring-0 text-gray-600 focus:text-primary focus:font-bold checked:text-primary checked:font-bold"
                        aria-label="Description" checked />
                    <div role="tabpanel" class="tab-content py-8">
                        <h3 class="text-2xl font-bold text-base-content mb-4">Description</h3>
                        <p class="text-base-content/80 leading-relaxed">
                            {{ $book->description ?? 'No description available.' }}
                        </p>
                    </div>

                    <input type="radio" name="book_tabs" role="tab"
                        class="tab bg-transparent border-0 !outline-none !ring-0 ring-transparent focus:!outline-none focus:!ring-0 text-gray-600 focus:text-primary focus:font-bold checked:text-primary checked:font-bold"
                        aria-label="Reviews" />
                    <div role="tabpanel" class="tab-content py-8">
                        @include('catalog.partials.reviews', ['book' => $book])
                    </div>
                </div>
            </div>

            @if(($relatedRecommendations ?? collect())->isNotEmpty())
                <section class="pt-4 border-t border-base-300">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h2 class="text-2xl font-bold text-base-content">You May Also Like</h2>
                            <p class="text-sm text-base-content/60">More books that fit this title and your reading interests.</p>
                        </div>
                        <a href="{{ route('books.index') }}" class="text-sm font-semibold text-primary hover:underline">Browse more</a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach($relatedRecommendations as $recommendation)
                            @include('catalog.partials.recommendation-card', ['recommendation' => $recommendation])
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>

@endsection
