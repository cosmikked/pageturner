<!-- Review Modal -->
<dialog id="review_modal" class="modal">
    <div class="modal-box w-full max-w-lg">
        <div class="flex justify-between items-center mb-4">
            <h3 class="font-bold text-lg">Write a Review</h3>
            <form method="dialog">
                <button class="btn btn-sm btn-circle btn-ghost">✕</button>
            </form>
        </div>

        <form action="{{ route('reviews.store', $book) }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="book_id" value="{{ $book->id }}">

            <!-- Rating Field -->
            <div class="form-control">
                <label class="label">
                    <span class="label-text font-semibold">Rating</span>
                </label>
                <div class="rating rating-lg gap-1">
                    <input type="radio" name="rating" value="1" class="mask mask-star bg-orange-400"
                        aria-label="5 star" />
                    <input type="radio" name="rating" value="2" class="mask mask-star bg-orange-400"
                        aria-label="4 star" />
                    <input type="radio" name="rating" value="3" class="mask mask-star bg-orange-400"
                        aria-label="3 star" />
                    <input type="radio" name="rating" value="4" class="mask mask-star bg-orange-400"
                        aria-label="2 star" />
                    <input type="radio" name="rating" value="5" class="mask mask-star bg-orange-400" aria-label="1 star"
                        checked="checked" />
                </div>
                @error('rating')
                    <span class="text-error text-sm">{{ $message }}</span>
                @enderror
            </div>

            <!-- Comment Field -->
            <div class="form-control">
                <label class="label">
                    <span class="label-text font-semibold">Your Review</span>
                </label>
                <textarea name="comment" class="textarea textarea-bordered h-24"
                    placeholder="Share your thoughts about this book..." required></textarea>
                @error('comment')
                    <span class="text-error text-sm">{{ $message }}</span>
                @enderror
            </div>

            <!-- Form Actions -->
            <div class="flex gap-3 justify-end mt-6">
                <form method="dialog">
                    <button class="btn btn-ghost">Cancel</button>
                </form>
                <button type="submit" class="btn btn-primary">Submit Review</button>
            </div>
        </form>
    </div>

    <form method="dialog" class="modal-backdrop">
        <button>close</button>
    </form>
</dialog>