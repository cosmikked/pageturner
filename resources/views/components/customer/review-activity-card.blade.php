@props([
    'bookTitle' => '',
    'bookCover' => '',
    'authorName' => '',
    'rating' => 5,
    'reviewText' => '',
    'reviewDate' => '',
])

<div class="bg-base-100 border border-base-300 p-5 flex gap-4">
    {{-- Book Cover --}}
    @if($bookCover)
        <div class="flex-shrink-0 w-16 h-20 overflow-hidden rounded">
            <img src="{{ $bookCover }}" alt="{{ $bookTitle }}" class="w-full h-full object-cover">
        </div>
    @endif

    {{-- Review Content --}}
    <div class="flex-1 min-w-0">
        <h3 class="font-semibold text-base-content">{{ $bookTitle }}</h3>
        <p class="text-xs text-base-content/60 mt-0.5">{{ $authorName }}</p>

        {{-- Star Ratings --}}
        <div class="flex items-center gap-0.5 mt-2">
            @for($i = 1; $i <= 5; $i++)
                <svg class="w-3.5 h-3.5 fill-current {{ $i <= $rating ? 'text-warning' : 'text-base-content/20' }}"
                    viewBox="0 0 20 20">
                    <path
                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.37 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118L10 15.347l-3.95 2.878c-.784.57-1.838-.197-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L2.064 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69L9.05 2.927z" />
                </svg>
            @endfor
        </div>

        {{-- Review Text --}}
        <p class="text-sm text-base-content/70 mt-2 line-clamp-2">{{ $reviewText }}</p>

        {{-- Review Date --}}
        <p class="text-xs text-base-content/50 mt-2">{{ $reviewDate }}</p>
    </div>
</div>
