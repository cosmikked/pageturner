<div x-data x-init="$store.categoryTable.init()">

    {{-- Table --}}
    <div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table class="table">
            <thead>
                <tr class="text-xs tracking-wider text-base-content/60 border-b border-base-300 bg-base-100">
                    <th class="font-semibold">ID</th>
                    <th class="font-semibold">CATEGORY NAME</th>
                    <th class="font-semibold">DESCRIPTION</th>
                    <th class="font-semibold">BOOKS</th>
                    <th class="font-semibold">ACTIONS</th>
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
                    <tr class="border-b border-base-200 last:border-0 hover">
                        <td class="text-base-content/50 text-sm font-mono"
                            x-text="'#' + String(category.id).padStart(3, '0')"></td>
                        <td class="font-semibold text-sm" x-text="category.name"></td>
                        <td class="text-sm text-base-content/60 max-w-xs" x-text="category.description"></td>
                        <td class="text-sm" x-text="category.books_count ?? 0"></td>
                        <td>
                            <div class="flex gap-1.5">
                                <button @click="$store.categoryForm.openEdit(category)"
                                    class="btn btn-xs btn-ghost border border-base-300 gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                    Edit
                                </button>
                                <button @click="$store.deleteConfirm.confirm(
                                        'Are you sure you want to delete <strong>' + category.name + '</strong>? This action cannot be undone.',
                                        () => $store.categoryTable.delete(category.id)
                                    )" class="btn btn-xs btn-error btn-outline gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- Footer --}}
    <div class="flex items-center justify-between mt-4 px-1">
        <p class="text-sm text-base-content/50">
            Showing
            <span x-text="$store.categoryTable.rows.length" class="font-medium text-base-content/70"></span>
            categories
        </p>
        <div class="join">
            <button class="join-item btn btn-sm btn-primary">1</button>
        </div>
    </div>
</div>