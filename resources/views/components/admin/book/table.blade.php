@props([
    'books',
    'categories' => collect(),
    'filters' => [],
])

<div>
    {{-- Filters row --}}
    <form method="GET" action="{{ route('admin.books.index') }}" class="flex flex-wrap items-center gap-3 mb-4">
        <div class="relative flex-1 min-w-48">
            <input type="text" name="search" value="{{ $filters['search'] ?? request('search') }}"
                placeholder="Search by title, author, or ISBN..."
                class="input input-bordered input-sm w-full text-sm" />
        </div>

        <select name="category_id" class="select select-bordered select-sm text-sm" onchange="this.form.submit()">
            <option value="">All Categories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string)($filters['category_id'] ?? request('category_id')) === (string)$category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <select name="stock" class="select select-bordered select-sm text-sm" onchange="this.form.submit()">
            <option value="">All Stock</option>
            <option value="In Stock" @selected(($filters['stock'] ?? request('stock')) === 'In Stock')>In Stock</option>
            <option value="Low Stock" @selected(($filters['stock'] ?? request('stock')) === 'Low Stock')>Low Stock</option>
            <option value="Out of Stock" @selected(($filters['stock'] ?? request('stock')) === 'Out of Stock')>Out of Stock</option>
        </select>

        <button type="submit" class="btn btn-sm btn-outline">Search</button>
        <a href="{{ route('admin.books.index') }}" class="btn btn-sm btn-ghost">Reset</a>
    </form>

    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table">
            <thead>
                <tr class="text-xs tracking-wider font-bold text-base-content border-b border-base-300 bg-gray-100">
                    
                    <th class="font-bold">BOOK</th>
                    <th class="font-bold">CATEGORY</th>
                    <th class="font-bold">ISBN</th>
                    <th class="font-bold">PRICE</th>
                    <th class="font-bold">STOCK</th>
                    <th class="font-bold">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $book)
                    <tr class="border-b border-base-200 hover:bg-base-200/50">
                        
                        <td>
                            <div class="flex items-center gap-3">
                                <figure class="overflow-hidden w-10 h-10 rounded bg-base-200">
                                    <img
                                        src="{{ $book->cover_image_url ?: asset('images/book-placeholder.svg') }}"
                                        alt="{{ $book->title }}"
                                        onerror="this.onerror=null;this.src='{{ asset('images/book-placeholder.svg') }}';"
                                        class="object-cover w-full h-full" />
                                </figure>
                                <div>
                                    <p class="font-medium">{{ $book->title }}</p>
                                    <p class="text-xs text-base-content/50">{{ $book->author }}</p>
                                </div>
                            </div>
                        </td>
                        <td>{{ $book->category?->name ?? '—' }}</td>
                        <td class="font-mono text-sm">{{ $book->isbn }}</td>
                        <td>₱{{ number_format((float)$book->price, 2) }}</td>
                        <td>
                            @php
                                $stockQty = (int) $book->stock_quantity;
                                $stockClass = $stockQty <= 0 ? 'badge-error' : ($stockQty < 10 ? 'badge-warning' : 'badge-success');
                            @endphp
                            <span class="badge {{ $stockClass }}">{{ $stockQty }}</span>
                        </td>
                        <td>
                            <div class="flex gap-1">
                                <a href="{{ route('admin.books.edit', $book) }}" class="btn btn-xs btn-ghost">Edit</a>
                                <form action="{{ route('admin.books.destroy', $book) }}" method="POST"
                                    onsubmit="return confirm(@js('Delete book ' . $book->title . '?'));">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-error">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-10 text-base-content/40">No books found.</td>
                    </tr>
                @endforelse
            </tbody>
            @if(method_exists($books, 'total'))
                <tfoot>
                    <tr class="bg-gray-50 border-t border-base-300">
                        <td colspan="7">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between py-3 px-4">
                                <p class="text-sm text-base-content/60">
                                    @if($books->total() > 0)
                                        Showing <span class="font-medium">{{ $books->firstItem() }}</span> to
                                        <span class="font-medium">{{ $books->lastItem() }}</span> of
                                        <span class="font-medium">{{ $books->total() }}</span> books
                                    @else
                                        Showing 0 books
                                    @endif
                                </p>
                                <div>
                                    {{ $books->links() }}
                                </div>
                            </div>
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

</div>