export function createCategoryTableStore() {
    return {
        rows: [],
        loading: false,
        perPage: 10,
        currentPage: 1,
        lastPageFromServer: 1,
        totalRows: 0,

        get lastPage() {
            return this.lastPageFromServer;
        },

        async refresh() {
            this.loading = true;

            const params = new URLSearchParams();
            params.append('page', this.currentPage);
            params.append('limit', this.perPage);

            try {
                const response = await fetch(`/admin/categories?${params.toString()}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json();
                this.rows = data.data;
                this.lastPageFromServer = data.last_page;
                this.totalRows = data.total;
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        },

        gotoPage(page) {
            if (page <= this.lastPage && page > 0) {
                this.currentPage = page;
                this.refresh();
            }
        },

        async delete(id) {
            try {
                const response = await fetch(`/admin/categories/${id}`, {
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
    };
}

