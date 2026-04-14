@props(['item', 'bookId'])

@props(['item', 'bookId'])

@php
    $bookPlaceholder = asset('images/book-placeholder.svg');
@endphp

<div class="border-b border-gray-200 py-6 px-4 grid grid-cols-4 gap-4 items-center">
    <!-- Item Column (col-span-2) -->
    <div class="col-span-2 flex gap-4">
        <!-- Book Cover -->
        <div class="w-16 h-24 bg-gray-900 overflow-hidden flex-shrink-0">
            <img src="{{ $item['image_url'] ?: $bookPlaceholder }}" alt="{{ $item['title'] }}"
                onerror="this.onerror=null;this.src='{{ $bookPlaceholder }}';" class="w-full h-full object-cover">
        </div>

        <!-- Item Details -->
        <div class="flex-grow">
            <h3 class="text-lg font-semibold text-gray-900 mb-1">{{ $item['title'] }}</h3>
            <p class="text-sm text-gray-600">{{ $item['author'] }}</p>
        </div>
    </div>

    <!-- Quantity Column (centered) -->
    <div class="flex justify-center">
        <div class="flex items-center gap-3 bg-transparent px-3 py-2">
            <form method="POST" action="/cart/update/{{ $bookId }}" class="inline" id="qty-form-{{ $bookId }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="quantity" id="qty-input-{{ $bookId }}" value="{{ $item['quantity'] }}">
            </form>

            <button type="button" onclick="decrementQty('{{ $bookId }}')"
                class="cursor-pointer text-gray-600 font-semibold">−</button>
            <input type="number" id="qty-display-{{ $bookId }}" value="{{ $item['quantity'] }}" readonly
                class="w-8 text-center bg-transparent border-0 font-semibold text-gray-900">
            <button type="button" onclick="incrementQty('{{ $bookId }}')"
                class="cursor-pointer text-gray-700 hover:text-gray-900 font-semibold">+</button>
        </div>
    </div>

    <!-- Subtotal & Delete Column -->
    <div class="flex items-center justify-between gap-3">
        <!-- Subtotal -->
        <div>
            <p class="text-lg font-bold text-gray-900">₱{{ number_format($item['price'] * $item['quantity'], 2) }}</p>
        </div>

        <!-- Delete Button -->
        <div>
            <form method="POST" action="/cart/delete/{{ $bookId }}" class="inline"
                onsubmit="return confirm('Remove this item from cart?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="cursor-pointer p-2 text-gray-400 hover:text-red-500 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="stroke-primary size-6">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    function decrementQty(bookId) {
        const input = document.getElementById('qty-input-' + bookId);
        const display = document.getElementById('qty-display-' + bookId);
        let current = parseInt(input.value) || 1;
        if (current > 1) {
            input.value = current - 1;
            display.value = current - 1;
            document.getElementById('qty-form-' + bookId).submit();
        }
    }

    function incrementQty(bookId) {
        const input = document.getElementById('qty-input-' + bookId);
        const display = document.getElementById('qty-display-' + bookId);
        let current = parseInt(input.value) || 1;
        input.value = current + 1;
        display.value = current + 1;
        document.getElementById('qty-form-' + bookId).submit();
    }
</script>