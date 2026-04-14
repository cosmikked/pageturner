@props(['category'])

@php
    $categoryPlaceholder = asset('images/category-placeholder.svg');
@endphp

<div class="card card-compact bg-base-100 shadow-lg overflow-hidden hover:shadow-xl transition-shadow">
    <!-- Image Container with Overlay -->
    <div class="relative w-full h-48 overflow-hidden bg-gray-200">
        <img src="{{ $category->image_url ?: $categoryPlaceholder }}" alt="{{ $category->name }}"
            onerror="this.onerror=null;this.src='{{ $categoryPlaceholder }}';" class="w-full h-full object-cover">
        <!-- Dark Overlay -->
        <div class="absolute inset-0 bg-black/30 group-hover:bg-black/40 transition-colors"></div>
    </div>

    <!-- Card Body -->
    <div class="card-body p-5">
        <h2 class="card-title text-xl font-bold text-base-content">
            {{ $category->name }}
        </h2>

        @if($category->description)
            <p class="text-sm text-base-content/70 line-clamp-2">
                {{ $category->description }}
            </p>
        @endif

        <!-- Book Count -->
        <div class="mt-2 flex items-center gap-2">
            <span class="text-sm font-semibold text-base-content/60">
                {{ $category->books_count ?? 0 }} {{ Str::plural('book', $category->books_count ?? 0) }}
            </span>
        </div>

        <!-- Browse Button -->
        <div class="card-actions justify-end mt-4">
            <form method="GET" action="{{ route('books.index') }}"
                onsubmit="event.preventDefault(); const params = new URLSearchParams(new FormData(this)); window.location.href = `${this.action}?${params.toString()}`;">
                <input type="hidden" name="category_id" value="{{ $category->id }}">
                <button type="submit" class="btn btn-primary btn-sm">
                    Browse
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</div>