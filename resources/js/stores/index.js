import { createBookFormStore } from "./books/form";
import { createBookTableStore } from "./books/table";
import { createCategoryFormStore } from "./categories/form";
import { createCategoryTableStore } from "./categories/table";
import { createCatalogStore } from "./catalog/filter-and-sort";

document.addEventListener('alpine:init', () => {
    Alpine.store('categoryForm', createCategoryFormStore());
    Alpine.store('categoryTable', createCategoryTableStore());
    Alpine.store('bookForm', createBookFormStore());
    Alpine.store('bookTable', createBookTableStore());
    Alpine.store('catalogStore', createCatalogStore());

    Alpine.store('deleteConfirm', {
        open: false,
        loading: false,
        content: '',
        _callback: null,

        confirm(content, callback) {
            this.content = content;
            this._callback = callback;
            this.open = true;
        },

        async execute() {
            if (!this._callback) return;
            this.loading = true;
            try {
                await this._callback();
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
                this.close();
            }
        },

        close() {
            this.open = false;
            this.content = '';
            this._callback = null;
            this.loading = false;
        }
    });
});

