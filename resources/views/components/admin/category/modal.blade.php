<dialog
    x-data
    x-ref="categoryModal"
    x-effect="$store.categoryForm.open ? $refs.categoryModal.showModal() : $refs.categoryModal.close()"
    @close="$store.categoryForm.close()"
    class="modal modal-middle">

    <div class="modal-box w-full max-w-md">
        {{-- Header --}}
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-lg font-bold text-base-content"
                x-text="$store.categoryForm.isEdit ? 'Edit Category' : 'New Category'">
            </h2>
            <button type="button" @click="$store.categoryForm.close()"
                class="btn btn-sm btn-ghost btn-square">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form @submit.prevent="$store.categoryForm.submit()">
            {{-- Category Name --}}
            <div class="form-control mb-4">
                <label class="label pb-1" for="name">
                    <span class="label-text font-medium">Category Name</span>
                </label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    x-model="$store.categoryForm.form.name"
                    placeholder="e.g. Fiction"
                    class="input input-bordered w-full"
                    :class="$store.categoryForm.errors.name ? 'input-error' : ''"
                    required />
                <template x-if="$store.categoryForm.errors.name">
                    <p class="text-error text-xs mt-1" x-text="$store.categoryForm.errors.name[0]"></p>
                </template>
            </div>

            {{-- Description --}}
            <div class="form-control mb-6">
                <label class="label pb-1" for="description">
                    <span class="label-text font-medium">Description</span>
                </label>
                <textarea
                    id="description"
                    name="description"
                    x-model="$store.categoryForm.form.description"
                    placeholder="Short description of this category"
                    rows="3"
                    class="textarea textarea-bordered w-full resize-none"
                    :class="$store.categoryForm.errors.description ? 'textarea-error' : ''"
                    required></textarea>
                <template x-if="$store.categoryForm.errors.description">
                    <p class="text-error text-xs mt-1" x-text="$store.categoryForm.errors.description[0]"></p>
                </template>
            </div>

            {{-- Actions --}}
            <div class="flex justify-end gap-2">
                <button type="button" @click="$store.categoryForm.close()"
                    class="btn btn-ghost">
                    Cancel
                </button>
                <button
                    type="submit"
                    class="btn btn-primary"
                    :disabled="$store.categoryForm.loading"
                    x-text="$store.categoryForm.loading ? 'Saving...' : ($store.categoryForm.isEdit ? 'Save Changes' : 'Create Category')">
                </button>
            </div>
        </form>
    </div>

    {{-- Backdrop click to close --}}
    <form method="dialog" class="modal-backdrop">
        <button @click="$store.categoryForm.close()">close</button>
    </form>
</dialog>
