@php
    /** @var array{book:\App\Models\Book, display_reason?:string, fallback_reason:string} $recommendation */
    $book = $recommendation['book'];
    $bookPlaceholder = asset('images/book-placeholder.svg');
@endphp

<div class="card bg-base-200 shadow-md hover:shadow-lg transition-shadow flex h-full flex-col group">
    <a href="{{ route('books.show', $book) }}" class="block">
        <figure class="overflow-hidden">
            <img src="{{ $book->cover_image_url ?: $bookPlaceholder }}" alt="{{ $book->title }}"
                onerror="this.onerror=null;this.src='{{ $bookPlaceholder }}';"
                class="object-cover w-full h-56 group-hover:scale-105 transition-transform duration-200" />
        </figure>
    </a>

    <div class="card-body px-4 pt-3 pb-4 flex flex-1 flex-col gap-2">
        <a href="{{ route('books.show', $book) }}" class="block">
            <h3 class="font-bold text-sm leading-snug line-clamp-2 group-hover:text-primary">
                {{ $book->title }}
            </h3>
        </a>

        <p class="text-xs text-base-content/60">{{ $book->author ?? 'Unknown' }}</p>

        <div class="flex items-center gap-0.5">
            @for($i = 1; $i <= 5; $i++)
                <svg class="w-3.5 h-3.5 fill-current {{ $i <= floor($book->average_rating ?? 0) ? 'text-warning' : 'text-base-content/20' }}"
                    viewBox="0 0 20 20">
                    <path
                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.37 2.448a1 1 0 00-.364 1.118l1.287 3.957c.3.921-.755 1.688-1.54 1.118L10 15.347l-3.95 2.878c-.784.57-1.838-.197-1.539-1.118l1.287-3.957a1 1 0 00-.364-1.118L2.064 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69L9.05 2.927z" />
                </svg>
            @endfor
            <span class="text-xs text-base-content/60 ml-1">{{ number_format($book->average_rating ?? 0, 1) }}</span>
        </div>

        <p class="text-sm font-bold text-primary">
            ₱{{ number_format($book->price, 2) }}
        </p>

        <p class="text-xs leading-relaxed text-base-content/70 min-h-[2.5rem]">
            {{ $recommendation['display_reason'] ?? $recommendation['fallback_reason'] }}
        </p>

        <div class="mt-auto pt-2">
            <form method="POST" action="{{ route('cart.add') }}">
                @csrf
                <input type="hidden" name="book_id" value="{{ $book->id }}">
                <button type="submit"
                    class="btn btn-outline btn-block btn-primary text-xs font-bold tracking-wider uppercase">
                    Add to Cart
                </button>
            </form>
        </div>
    </div>
</div>
