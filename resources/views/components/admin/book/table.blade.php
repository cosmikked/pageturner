<div x-data x-init="$store.bookTable.init()">

    {{-- Filters row --}}
    <div class="flex flex-wrap items-center gap-3 mb-4">
        {{-- Search input --}}
        <div class="relative flex-1 min-w-48">
            <input type="text" placeholder="Search by title or author..."
                class="input input-bordered input-sm w-full pl-9 text-sm" x-model="$store.bookTable.filters.search"
                @input.debounce.300ms="$store.bookTable.applyFilters()" />
        </div>

        {{-- Category select --}}
        <select 
            x-model="$store.bookTable.filters.category_id"
            @change="$store.bookTable.refresh()"
            class="select select-bordered select-sm text-sm">
            <option value="">All Categories</option>
            <template x-for="category in $store.bookTable.categories" :key="category.id">
                <option :value="category.id" x-text="category.name"></option>
            </template>
        </select>

        {{-- Stock select --}}
        <select 
            x-model="$store.bookTable.filters.stock"
            @change="$store.bookTable.refresh()"
            class="select select-bordered select-sm text-sm">
            <option value="">All Stock</option>
            <option value="In Stock">In Stock</option>
            <option value="Low Stock">Low Stock</option>
            <option value="Out of Stock">Out of Stock</option>
        </select>
    </div>

    {{-- Table --}}
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table">
            <thead>
                <tr class="text-xs tracking-wider font-bold text-base-content border-b border-base-300 bg-gray-100">
                    <th class="font-bold">ID</th>
                    <th class="font-bold">BOOK</th>
                    <th class="font-bold">CATEGORY</th>
                    <th class="font-bold">ISBN</th>
                    <th class="font-bold">PRICE</th>
                    <th class="font-bold">STOCK</th>
                    <th class="font-bold">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="book in $store.bookTable.paginatedRows" :key="book.id">
                    <tr class="border-b border-base-200 hover:bg-base-200/50">
                        <td x-text="book.id"></td>
                        <td>
                            <div class="flex items-center gap-3">
                                <img :src="book.cover_image_url || 'https://via.placeholder.com/50'"
                                    class="w-10 h-10 object-cover rounded">
                                <div>
                                    <p class="font-medium" x-text="book.title"></p>
                                    <p class="text-xs text-base-content/50" x-text="book.author"></p>
                                </div>
                            </div>
                        </td>
                        <td x-text="book.category.name"></td>
                        <td x-text="book.isbn"></td>
                        <td x-text="'₱' + parseFloat(book.price).toFixed(2)"></td>
                        <td>
                            <span class="badge" :class="book.stock_quantity > 0 ? 'badge-success' : 'badge-error'"
                                x-text="book.stock_quantity"></span>
                        </td>
                        <td>
                            <div class="flex gap-1">
                                <x-buttons.edit-button @click="$store.bookForm.openEdit(book)" />
                                <x-buttons.delete-button @click="$store.deleteConfirm.confirm(
                                        'Are you sure you want to delete <strong>' + book.title + '</strong>? This action cannot be undone.',
                                        () => $store.bookTable.delete(book.id)
                                    )" />
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
            <tfoot>
                <tr class="bg-gray-50 border-t border-base-300">
                    <td colspan="7">
                        <div class="flex items-center justify-between py-3 px-4">
                            <p class="text-sm text-base-content/60">
                                Showing <span class="font-medium" x-text="$store.bookTable.paginatedRows.length"></span>
                                of <span class="font-medium" x-text="$store.bookTable.totalRows"></span> books
                            </p>
                            <div class="join">
                                <button @click="$store.bookTable.gotoPage($store.bookTable.currentPage - 1)"
                                    :disabled="$store.bookTable.currentPage <= 1" class="join-item btn btn-xs">
                                    ‹
                                </button>

                                <template
                                    x-for="page in Array.from({length: Math.min(5, $store.bookTable.lastPage)}, (_, i) => i + 1)"
                                    :key="page">
                                    <button @click="$store.bookTable.gotoPage(page)"
                                        :class="page === $store.bookTable.currentPage ? 'btn-active' : ''"
                                        class="join-item btn btn-xs" x-text="page">
                                    </button>
                                </template>

                                <template x-if="$store.bookTable.lastPage > 5">
                                    <span class="join-item btn btn-xs btn-disabled">...</span>
                                    <button @click="$store.bookTable.gotoPage($store.bookTable.lastPage)"
                                        :class="$store.bookTable.lastPage === $store.bookTable.currentPage ? 'btn-active' : ''"
                                        class="join-item btn btn-xs" x-text="$store.bookTable.lastPage">
                                    </button>
                                </template>

                                <button @click="$store.bookTable.gotoPage($store.bookTable.currentPage + 1)"
                                    :disabled="$store.bookTable.currentPage >= $store.bookTable.lastPage"
                                    class="join-item btn btn-xs">
                                    ›
                                </button>
                            </div>
                        </div>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

</div>