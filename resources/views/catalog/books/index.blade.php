@extends('layouts.app', [
    'heading' => 'Browse Our Book Collection',
    'subtitle' => 'Discover thousands of titles across every genre. Use filters to find your perfect read.'
])

@section('content')
<div class="max-w-7xl mx-auto px-4 py-8">
    
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        
        <!-- Sidebar Filters (Hidden on mobile, visible on lg) -->
        <div class="hidden lg:block">
            <div class="bg-base-100 p-6 border border-base-300 sticky top-20">
                @include('catalog.partials.filters', ['categories' => $categories ?? []])
            </div>
        </div>

        <!-- Main Content -->
        <div class="lg:col-span-3">
            
            <form method="GET" action="{{ route('books.index') }}" class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <input type="hidden" name="category_id" value="{{ request('category_id') }}">
                <input type="hidden" name="search" value="{{ request('search') }}">
                <input type="hidden" name="rating" value="{{ request('rating') }}">
                <input type="hidden" name="limit" value="{{ request('limit', 16) }}">

                <button 
                    type="button"
                    class="lg:hidden btn btn-outline btn-sm"
                    onclick="document.getElementById('filters_modal').showModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 0 1-.659 1.591l-5.432 5.432a2.25 2.25 0 0 0-.659 1.591v2.927a2.25 2.25 0 0 1-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 0 0-.659-1.591L3.659 7.409A2.25 2.25 0 0 1 3 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0 1 12 3Z" />
                    </svg>
                    FILTERS
                </button>

                <div class="form-control">
                    <select 
                        name="sort"
                        onchange="this.form.submit()"
                        class="select select-bordered select-sm">
                        <option value="" @selected(!request('sort'))>Sort by</option>
                        <option value="newest" @selected(request('sort') === 'newest')>Newest</option>
                        <option value="price_asc" @selected(request('sort') === 'price_asc')>Price ↑</option>
                        <option value="price_desc" @selected(request('sort') === 'price_desc')>Price ↓</option>
                        <option value="rating_desc" @selected(request('sort') === 'rating_desc')>Highest Rated</option>
                        <option value="alphabetical" @selected(request('sort') === 'alphabetical')>A - Z</option>
                    </select>
                </div>

                <div class="text-sm text-base-content/60">
                    @if($books->total() > 0)
                        {{ $books->total() }} books found
                    @else
                        No books found
                    @endif
                </div>
            </form>

            <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @forelse($books as $book)
                    <div x-data="{ book: @js([
                        'id' => $book->id,
                        'title' => $book->title,
                        'author' => $book->author,
                        'price' => (float) $book->price,
                        'average_rating' => (float) $book->getAverageRating(),
                        'cover_image_url' => $book->cover_image_url,
                    ]) }">
                        @include('catalog.partials.book-card')
                    </div>
                @empty
                    <div class="col-span-full text-center py-12">
                        <p class="text-base-content/60">No books found matching your criteria.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-8 flex justify-center">
                {{ $books->withQueryString()->links() }}
            </div>

            <div class="hidden">
                <!-- Legacy JS pagination code intentionally kept but disabled -->
                <div x-show="!$store.catalogStore.loading && $store.catalogStore.books.length > 0" class="mt-8 flex justify-center gap-2">
                    <button 
                        @click="$store.catalogStore.previousPage()"
                        :disabled="$store.catalogStore.currentPage === 1"
                        class="btn btn-sm btn-outline">Previous</button>
                    <div class="flex items-center gap-2">
                        <span class="text-sm" x-text="`Page ${$store.catalogStore.currentPage} of ${$store.catalogStore.lastPage}`"></span>
                    </div>
                    <button 
                        @click="$store.catalogStore.nextPage()"
                        :disabled="$store.catalogStore.currentPage === $store.catalogStore.lastPage"
                        class="btn btn-sm btn-outline">Next</button>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Mobile Filters Modal -->
<dialog id="filters_modal" class="modal modal-bottom sm:modal-middle">
    <div class="modal-box">
        <h3 class="font-bold text-lg mb-4">FILTERS</h3>
        <div class="mb-4">
            @include('catalog.partials.filters', ['categories' => $categories ?? []])
        </div>
        <div class="modal-action">
            <form method="dialog">
                <button class="btn">Close</button>
            </form>
        </div>
    </div>
</dialog>

@endsection

