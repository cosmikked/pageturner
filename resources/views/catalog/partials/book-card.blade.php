<!-- Book Card used in Alpine x-for -->
<a :href="`/books/${book.id}`"
    class="card card-compact bg-base-200 shadow-md hover:shadow-lg transition-shadow flex h-full flex-col cursor-pointer group">
    <!-- Book Cover -->
    <figure class="overflow-hidden">
        <img :src="book.cover_image_url || '{{ asset('images/book-placeholder.svg') }}'" :alt="book.title"
            x-on:error="$event.target.src='{{ asset('images/book-placeholder.svg') }}'"
            class="object-cover w-full h-72 group-hover:scale-105 transition-transform duration-200" />
    </figure>

    <!-- Card Body -->
    <div class="card-body px-4 pt-3 pb-4 flex flex-1 flex-col gap-1">
        <!-- Title -->
        <h2 class="card-title min-h-[2.75rem] text-sm font-bold leading-snug line-clamp-2 group-hover:text-primary transition-colors"
            x-text="book.title"></h2>

        <!-- Author -->
        <p class="min-h-[1.25rem] truncate text-xs text-base-content/60 font-medium" x-text="book.author"></p>

        <!-- Star Ratings -->
        <div class="flex items-center gap-0.5 mt-1">
            <template x-for="i in [1, 2, 3, 4, 5]">
                <svg class="w-4 h-4 fill-current"
                    :class="i <= Math.floor(book.average_rating || 0) ? 'text-warning' : 'text-base-content/20'"
                    viewBox="0 0 20 20">
                    <path
                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.37 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118L10 15.347l-3.95 2.878c-.784.57-1.838-.197-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L2.064 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69L9.05 2.927z" />
                </svg>
            </template>
        </div>

        <!-- Price -->
        <p class="text-base font-extrabold mt-1 text-primary">
            <span x-text="`₱${parseFloat(book.price).toFixed(2)}`"></span>
        </p>

        <!-- Add to Cart Button -->
        <div class="card-actions mt-auto pt-2">
            <form method="POST" action="{{ route('cart.add') }}">
                @csrf
                <input type="hidden" name="book_id" :value="book.id">
                <button type="submit" @click.stop
                    class="btn btn-outline btn-block btn-primary text-xs font-bold tracking-wider uppercase">
                    Add to Cart
                </button>
            </form>
        </div>
    </div>
</a>