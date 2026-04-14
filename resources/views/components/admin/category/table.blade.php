<div x-data x-init="$store.categoryTable.init()">

    {{-- Table --}}
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table">
            <thead>
                <tr class="text-xs tracking-wider font-bold text-base-content border-b border-base-300 bg-gray-100">
                    <th class="font-bold">ID</th>
                    <th class="font-bold">CATEGORY NAME</th>
                    <th class="font-bold">DESCRIPTION</th>
                    <th class="font-bold">BOOKS</th>
                    <th class="font-bold">ACTIONS</th>
                </tr>
            </thead>
            <tbody>
                {{-- Loading state --}}
                <template x-if="$store.categoryTable.loading">
                    <tr>
                        <td colspan="5" class="text-center py-10 text-base-content/50">
                            <span class="loading loading-spinner loading-sm mr-2"></span>
                            Loading...
                        </td>
                    </tr>
                </template>

                {{-- Empty state --}}
                <template x-if="!$store.categoryTable.loading && $store.categoryTable.rows.length === 0">
                    <tr>
                        <td colspan="5" class="text-center py-10 text-base-content/40">
                            No categories found.
                        </td>
                    </tr>
                </template>

                {{-- Rows --}}
                <template x-for="category in $store.categoryTable.rows" :key="category.id">
                    <tr class="border-b border-base-200 last:border-0 hover:bg-base-200/50">
                        <td class="text-base-content/50 text-sm font-mono"
                            x-text="'#' + String(category.id).padStart(3, '0')"></td>
                        <td class="font-semibold text-sm" x-text="category.name"></td>
                        <td class="text-sm text-base-content/60 max-w-xs" x-text="category.description"></td>
                        <td class="text-sm" x-text="category.books_count ?? 0"></td>
                        <td>
                            <div class="flex gap-1">
                                <x-buttons.edit-button @click="$store.categoryForm.openEdit(category)" />
                                <x-buttons.delete-button @click="$store.deleteConfirm.confirm(
                                        'Are you sure you want to delete <strong>' + category.name + '</strong>? This action cannot be undone.',
                                        () => $store.categoryTable.delete(category.id)
                                    )" />
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
            <tfoot>
                <tr class="bg-gray-50 border-t border-base-300">
                    <td colspan="5">
                        <div class="flex items-center justify-between py-3 px-4">
                            <p class="text-sm text-base-content/60">
                                Showing <span class="font-medium" x-text="$store.categoryTable.rows.length"></span>
                                of <span class="font-medium" x-text="$store.categoryTable.totalRows"></span> categories
                            </p>
                            <div class="join">
                                <button @click="$store.categoryTable.gotoPage($store.categoryTable.currentPage - 1)"
                                    :disabled="$store.categoryTable.currentPage <= 1" class="join-item btn btn-xs">
                                    ‹
                                </button>

                                <template
                                    x-for="page in Array.from({length: Math.min(5, $store.categoryTable.lastPage)}, (_, i) => i + 1)"
                                    :key="page">
                                    <button @click="$store.categoryTable.gotoPage(page)"
                                        :class="page === $store.categoryTable.currentPage ? 'btn-active' : ''"
                                        class="join-item btn btn-xs" x-text="page">
                                    </button>
                                </template>

                                <template x-if="$store.categoryTable.lastPage > 5">
                                    <span class="join-item btn btn-xs btn-disabled">...</span>
                                    <button @click="$store.categoryTable.gotoPage($store.categoryTable.lastPage)"
                                        :class="$store.categoryTable.lastPage === $store.categoryTable.currentPage ? 'btn-active' : ''"
                                        class="join-item btn btn-xs" x-text="$store.categoryTable.lastPage">
                                    </button>
                                </template>

                                <button @click="$store.categoryTable.gotoPage($store.categoryTable.currentPage + 1)"
                                    :disabled="$store.categoryTable.currentPage >= $store.categoryTable.lastPage"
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