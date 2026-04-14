document.addEventListener('alpine:init', () => {
    Alpine.store('categoryForm', {
        // State
        open: false,
        isEdit: false, 
        loading: false, 
        errors: {},
        form: {
            name: '',
            description: ''
        }, 

        openCreate() {
            this.isEdit = false;
            this.resetForm();
            this.open = true;
        },

        openEdit(category) {
            this.isEdit = true; 
            this.form = {
                name: category.name,
                description: category.description
            };
            this._id = category.id;
            this.open = true;
        },

        resetForm() {
            this.form = {name: '', description: ''};
            this.errors = {},
            this.loading = false,
            this._id = null;
        },

        close() {
            this.open = false;
            this.resetForm();
        }, 

        async submit() {
            this.loading = true; 
            this.errors = {};

            const url = this.isEdit ? `categories/${this._id}` : 'categories';

            const method = this.isEdit ? 'PATCH' : 'POST';
            
            try {
                const response = await fetch(url, {
                method: method, 
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(this.form)
                }); 

                const data = await response.json();

                if(!response.ok) {
                    this.errors = data.errors ?? {};
                    return;
                }

                this.close();
                Alpine.store('categoryTable').refresh();
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        }
    }); 

    Alpine.store('categoryTable', {
        rows: [],
        loading: false,

        async refresh() {
            this.loading = true;

            try {
                const response = await fetch('categories', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                }
                });

                this.rows = await response.json();
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        },

        async delete(id) {
            try {
                const response = await fetch(`categories/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    const data = await response.json().catch(() => ({}));
                    console.error('Delete failed:', data);
                    return;
                }

                this.refresh();
            } catch (e) {
                console.error(e);
            }
        },

        init() {
            this.refresh();
        }
    });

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

    // TODO: Implement bookTable store
    // TODO: Implement bookForm store
}); 

