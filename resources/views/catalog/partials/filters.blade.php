@props(['categories' => []])

<form method="GET" action="{{ route('books.index') }}" class="space-y-6">
    <input type="hidden" name="sort" value="{{ request('sort') }}">
    <input type="hidden" name="search" value="{{ request('search') }}">
    <input type="hidden" name="limit" value="{{ request('limit', 16) }}">

    <!-- Categories Filter -->
    <div>
        <h3 class="font-bold text-lg text-base-content mb-3">CATEGORIES</h3>
        <div class="space-y-2">
            @forelse($categories as $category)
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="category_id" value="{{ $category->id }}" class="radio radio-sm"
                        @checked((string) request('category_id') === (string) $category->id) />
                    <span class="text-sm text-base-content">
                        {{ $category->name }}
                    </span>
                </label>
            @empty
                <p class="text-sm text-base-content/50">No categories available</p>
            @endforelse
        </div>
    </div>

    <!-- Rating Filter -->
    <div>
        <h3 class="font-bold text-lg text-base-content mb-3">RATING</h3>
        <div class="space-y-2">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" name="rating" value="4" class="radio radio-sm" @checked(request('rating') === '4') />
                <span class="flex items-center gap-1 text-sm text-base-content">
                    <svg class="w-4 h-4 text-warning fill-current" viewBox="0 0 20 20">
                        <path
                            d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.37 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118L10 15.347l-3.95 2.878c-.784.57-1.838-.197-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L2.064 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69L9.05 2.927z" />
                    </svg>
                    4 Stars & up
                </span>
            </label>

            <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" name="rating" value="3" class="radio radio-sm" @checked(request('rating') === '3') />
                <span class="flex items-center gap-1 text-sm text-base-content">
                    <svg class="w-4 h-4 text-warning fill-current" viewBox="0 0 20 20">
                        <path
                            d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.37 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118L10 15.347l-3.95 2.878c-.784.57-1.838-.197-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L2.064 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69L9.05 2.927z" />
                    </svg>
                    3 Stars & up
                </span>
            </label>

            <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" name="rating" value="2" class="radio radio-sm" @checked(request('rating') === '2') />
                <span class="flex items-center gap-1 text-sm text-base-content">
                    <svg class="w-4 h-4 text-warning fill-current" viewBox="0 0 20 20">
                        <path
                            d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.37 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118L10 15.347l-3.95 2.878c-.784.57-1.838-.197-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L2.064 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69L9.05 2.927z" />
                    </svg>
                    2 Stars & up
                </span>
            </label>
        </div>
    </div>

    <button type="submit" class="btn btn-primary w-full">
        APPLY FILTERS
    </button>

    <a href="{{ route('books.index') }}" class="btn btn-outline btn-error w-full">
        CLEAR FILTERS
    </a>

</form>