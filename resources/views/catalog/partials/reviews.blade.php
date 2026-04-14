<!-- Reviews Section -->
<div class="space-y-8">
    <!-- Reviews Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-4">
            <!-- Average Rating -->
            <div class="flex items-center gap-2">
                <div class="rating gap-1">
                    @php $avgRating = floor($book->getAverageRating() ?? 0); @endphp
                    @for($i = 1; $i <= 5; $i++)
                        <div class="mask mask-star {{ $i <= $avgRating ? 'bg-orange-700' : 'bg-base-400' }}"
                            aria-label="{{ $i }} star" {{ $i <= $avgRating ? 'aria-current="true"' : '' }}></div>
                    @endfor
                </div>
                <span
                    class="text-lg font-bold text-base-content">{{ number_format($book->getAverageRating() ?? 0, 1) }}</span>
                <span class="text-sm text-base-content/60">({{ $book->reviews()->count() }} reviews)</span>
            </div>
        </div>


        <!-- Write Review Button -->

        @can('create', [\App\Models\Review::class, $book])
            <button onclick="document.getElementById('review_modal').showModal()"
                class="btn btn-md btn-primary btn-outline">
                Write a Review
            </button>
        @endcan
    </div>

    <!-- Individual Reviews -->
    <div class="space-y-6 border-t border-base-300 pt-8">
        @forelse($book->reviews as $review)
            <div class="space-y-3">
                <!-- Review Header: Author and Date -->
                <div class="flex items-center gap-2">
                    <span class="font-semibold text-base-content">{{ $review->customer->name ?? 'Anonymous' }}</span>
                    <span class="text-sm text-base-content/60">•</span>
                    <span class="text-sm text-base-content/60">{{ $review->created_at->format('F d, Y') }}</span>
                </div>

                <!-- Star Rating -->
                <div class="rating gap-1">
                    @for($i = 1; $i <= 5; $i++)
                        <div class="mask mask-star {{ $i <= $review->rating ? 'bg-orange-700' : 'bg-base-400' }}"
                            aria-label="{{ $i }} star" {{ $i <= $review->rating ? 'aria-current="true"' : '' }}></div>
                    @endfor
                </div>

                <!-- Review Text -->
                <p class="text-sm text-base-content/80 leading-relaxed">
                    {{ $review->comment }}
                </p>

                <hr class="my-4 border-base-300" />
            </div>
        @empty
            <p class="text-center text-base-content/60 py-8">No reviews yet. Be the first to review this book!</p>
        @endforelse
    </div>
</div>

<!-- Review Modal -->
@include('catalog.partials.review-modal')