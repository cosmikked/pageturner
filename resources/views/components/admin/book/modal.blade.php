<dialog
    x-data
    x-ref="bookModal"
    x-effect="$store.bookForm.open ? $refs.bookModal.showModal() : $refs.bookModal.close()"
    @close="$store.bookForm.close()"
    class="modal modal-middle">

    <div class="modal-box w-full max-w-xl">

        {{-- Header --}}
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-lg font-bold text-base-content"
                x-text="$store.bookForm.isEdit ? 'Edit Book' : 'Add Book'">
            </h2>
            <button type="button" @click="$store.bookForm.close()"
                class="btn btn-sm btn-ghost btn-square">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form @submit.prevent="$store.bookForm.submit()">
            <div class="grid grid-cols-2 gap-x-4 gap-y-4 mb-4">

                {{-- Title --}}
                <div class="form-control col-span-1">
                    <label class="label pb-1" for="book_title">
                        <span class="label-text font-medium">Title <span class="text-error">*</span></span>
                    </label>
                    <input id="book_title" type="text" name="title"
                        x-model="$store.bookForm.form.title"
                        placeholder="Book title"
                        class="input input-bordered w-full"
                        :class="$store.bookForm.errors.title ? 'input-error' : ''"
                        required />
                    <template x-if="$store.bookForm.errors.title">
                        <p class="text-error text-xs mt-1" x-text="$store.bookForm.errors.title[0]"></p>
                    </template>
                </div>

                {{-- Category --}}
                <div class="form-control col-span-1">
                    <label class="label pb-1" for="book_category">
                        <span class="label-text font-medium">Category <span class="text-error">*</span></span>
                    </label>
                    <select id="book_category" name="category_id"
                        x-model="$store.bookForm.form.category_id"
                        class="select select-bordered w-full"
                        :class="$store.bookForm.errors.category_id ? 'select-error' : ''"
                        required>
                        <option value="" disabled>Select...</option>
                        <template x-for="cat in $store.bookTable.categories" :key="cat.id">
                            <option :value="String(cat.id)" x-text="cat.name"></option>
                        </template>
                    </select>
                    <template x-if="$store.bookForm.errors.category_id">
                        <p class="text-error text-xs mt-1" x-text="$store.bookForm.errors.category_id[0]"></p>
                    </template>
                </div>

                {{-- Author --}}
                <div class="form-control col-span-1">
                    <label class="label pb-1" for="book_author">
                        <span class="label-text font-medium">Author <span class="text-error">*</span></span>
                    </label>
                    <input id="book_author" type="text" name="author"
                        x-model="$store.bookForm.form.author"
                        placeholder="Author name"
                        class="input input-bordered w-full"
                        :class="$store.bookForm.errors.author ? 'input-error' : ''"
                        required />
                    <template x-if="$store.bookForm.errors.author">
                        <p class="text-error text-xs mt-1" x-text="$store.bookForm.errors.author[0]"></p>
                    </template>
                </div>

                {{-- ISBN --}}
                <div class="form-control col-span-1">
                    <label class="label pb-1" for="book_isbn">
                        <span class="label-text font-medium">ISBN</span>
                    </label>
                    <input id="book_isbn" type="text" name="isbn"
                        x-model="$store.bookForm.form.isbn"
                        placeholder="978-0-000-00000-0"
                        class="input input-bordered w-full"
                        :class="$store.bookForm.errors.isbn ? 'input-error' : ''" />
                    <template x-if="$store.bookForm.errors.isbn">
                        <p class="text-error text-xs mt-1" x-text="$store.bookForm.errors.isbn[0]"></p>
                    </template>
                </div>

                {{-- Price --}}
                <div class="form-control col-span-1">
                    <label class="label pb-1" for="book_price">
                        <span class="label-text font-medium">Price () <span class="text-error">*</span></span>
                    </label>
                    <input id="book_price" type="number" name="price" step="0.01" min="0"
                        x-model="$store.bookForm.form.price"
                        placeholder="0.00"
                        class="input input-bordered w-full"
                        :class="$store.bookForm.errors.price ? 'input-error' : ''"
                        required />
                    <template x-if="$store.bookForm.errors.price">
                        <p class="text-error text-xs mt-1" x-text="$store.bookForm.errors.price[0]"></p>
                    </template>
                </div>

                {{-- Stock Qty --}}
                <div class="form-control col-span-1">
                    <label class="label pb-1" for="book_stock">
                        <span class="label-text font-medium">Stock Qty <span class="text-error">*</span></span>
                    </label>
                    <input id="book_stock" type="number" name="stock_quantity" min="0"
                        x-model="$store.bookForm.form.stock_quantity"
                        placeholder="0"
                        class="input input-bordered w-full"
                        :class="$store.bookForm.errors.stock_quantity ? 'input-error' : ''"
                        required />
                    <template x-if="$store.bookForm.errors.stock_quantity">
                        <p class="text-error text-xs mt-1" x-text="$store.bookForm.errors.stock_quantity[0]"></p>
                    </template>
                </div>

                {{-- Publication Year --}}
                <div class="form-control col-span-1">
                    <label class="label pb-1" for="book_year">
                        <span class="label-text font-medium">Pub. Year <span class="text-error">*</span></span>
                    </label>
                    <input id="book_year" type="number" name="publication_year" min="1000" max="9999"
                        x-model="$store.bookForm.form.publication_year"
                        placeholder="2024"
                        class="input input-bordered w-full"
                        :class="$store.bookForm.errors.publication_year ? 'input-error' : ''"
                        required />
                    <template x-if="$store.bookForm.errors.publication_year">
                        <p class="text-error text-xs mt-1" x-text="$store.bookForm.errors.publication_year[0]"></p>
                    </template>
                </div>

                {{-- Description --}}
                <div class="form-control col-span-2">
                    <label class="label pb-1" for="book_description">
                        <span class="label-text font-medium">Description</span>
                    </label>
                    <textarea id="book_description" name="description"
                        x-model="$store.bookForm.form.description"
                        placeholder="Book description..."
                        rows="3"
                        class="textarea textarea-bordered w-full resize-none"
                        :class="$store.bookForm.errors.description ? 'textarea-error' : ''"></textarea>
                    <template x-if="$store.bookForm.errors.description">
                        <p class="text-error text-xs mt-1" x-text="$store.bookForm.errors.description[0]"></p>
                    </template>
                </div>

                {{-- Cover Image --}}
                <div class="form-control col-span-2">
                    <div class="flex items-center justify-between mb-1">
                        <label class="label-text font-medium">
                            Cover Image
                            <span class="text-base-content/40 font-normal">(URL or upload)</span>
                        </label>
                        <div class="join">
                            <button type="button"
                                @click="$store.bookForm.coverMode = 'url'"
                                :class="$store.bookForm.coverMode === 'url' ? 'btn-active' : ''"
                                class="join-item btn btn-xs btn-ghost border border-base-300">URL</button>
                            <button type="button"
                                @click="$store.bookForm.coverMode = 'file'"
                                :class="$store.bookForm.coverMode === 'file' ? 'btn-active' : ''"
                                class="join-item btn btn-xs btn-ghost border border-base-300">Upload</button>
                        </div>
                    </div>
                    <template x-if="$store.bookForm.coverMode === 'url'">
                        <input type="text" name="cover_image_url"
                            x-model="$store.bookForm.form.cover_image_url"
                            placeholder="https://... or leave blank for placeholder"
                            class="input input-bordered w-full"
                            :class="$store.bookForm.errors.cover_image_url ? 'input-error' : ''" />
                    </template>
                    <template x-if="$store.bookForm.coverMode === 'file'">
                        <input type="file" accept="image/*"
                            @change="$store.bookForm.coverFile = $event.target.files[0]"
                            class="file-input file-input-bordered w-full" />
                    </template>
                    <template x-if="$store.bookForm.errors.cover_image">
                        <p class="text-error text-xs mt-1" x-text="$store.bookForm.errors.cover_image[0]"></p>
                    </template>
                </div>

            </div>

            {{-- Actions --}}
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="$store.bookForm.close()"
                    class="btn btn-ghost">
                    Cancel
                </button>
                <button
                    type="submit"
                    class="btn btn-primary"
                    :disabled="$store.bookForm.loading"
                    x-text="$store.bookForm.loading ? 'Saving...' : ($store.bookForm.isEdit ? 'Save Changes' : 'Save Book')">
                </button>
            </div>
        </form>

    </div>

    {{-- Backdrop click to close --}}
    <form method="dialog" class="modal-backdrop">
        <button @click="$store.bookForm.close()">close</button>
    </form>

</dialog>
