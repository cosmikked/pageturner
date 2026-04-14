export function createBookFormStore() {
    return {
        open: false,
        isEdit: false,
        loading: false,
        errors: {},
        coverMode: 'url',
        coverFile: null,
        _id: null,
        form: {
            title: '',
            category_id: '',
            author: '',
            isbn: '',
            price: '',
            stock_quantity: '',
            publication_year: '',
            description: '',
            cover_image_url: '',
        },

        openCreate() {
            this.isEdit = false;
            this.resetForm();
            this.open = true;
        },

        openEdit(book) {
            this.isEdit = true;
            this.form = {
                title: book.title,
                category_id: String(book.category_id),
                author: book.author,
                isbn: book.isbn ?? '',
                price: book.price,
                stock_quantity: book.stock_quantity,
                publication_year: book.publication_year,
                description: book.description ?? '',
                cover_image_url: book.cover_image_url ?? '',
            };
            this._id = book.id;
            this.coverMode = 'url';
            this.coverFile = null;
            this.open = true;
        },

        resetForm() {
            this.form = {
                title: '',
                category_id: '',
                author: '',
                isbn: '',
                price: '',
                stock_quantity: '',
                publication_year: '',
                description: '',
                cover_image_url: '',
            };
            this.errors = {};
            this.loading = false;
            this.coverMode = 'url';
            this.coverFile = null;
            this._id = null;
        },

        close() {
            this.open = false;
            this.resetForm();
        },

        async submit() {
            this.loading = true;
            this.errors = {};

            const useFile = this.coverMode === 'file' && this.coverFile;
            const base = '/admin/books';
            const url = this.isEdit ? `${base}/${this._id}` : base;

            let fetchOptions;

            if (useFile) {
                // FormData required for file upload; use POST + _method for PATCH
                const fd = new FormData();
                Object.entries(this.form).forEach(([k, v]) => {
                    if (k !== 'cover_image_url' && v !== '' && v !== null) {
                        fd.append(k, v);
                    }
                });
                fd.append('cover_image', this.coverFile);
                if (this.isEdit) fd.append('_method', 'PATCH');

                fetchOptions = {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: fd,
                };
            } else {
                fetchOptions = {
                    method: this.isEdit ? 'PATCH' : 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify(this.form),
                };
            }

            try {
                const response = await fetch(url, fetchOptions);
                const data = await response.json();

                if (!response.ok) {
                    this.errors = data.errors ?? {};
                    return;
                }

                this.close();
                Alpine.store('bookTable').refresh();
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        },
    };
}
