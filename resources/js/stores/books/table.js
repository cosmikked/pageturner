export function createBookTableStore() {
    return {
        rows: [],
        loading: false,
        categories: [], 
        filters: {
            'search': '',
            'category_id': '',
            'stock': ''
        },
        booksPerPage: 25, 
        currentPage: 1,
        lastPageFromServer: 1,
        totalRows: 0,

        get lastPage() {
            return this.lastPageFromServer;
        },

        // runs once on page load
        async init() {
            try {
                const response = await fetch('/admin/categories?limit=100', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                    }
                }); 

                const data = await response.json();
                this.categories = data.data ?? data;
            } catch (e) {
                console.error(e);
            } 


            this.refresh();
            // console.log(this.rows);
        }, 
        
        // builder method of the table, runs everytime an action that changes the state of the table is performed
        async refresh() {
            this.loading = true; 

            const params = new URLSearchParams();
            
            // tells laravel what page to retrieve 
            params.append('page', this.currentPage);
            params.append('limit', this.booksPerPage);

            if (this.filters['search']) {
                params.append('search', this.filters['search']);
            } 

            if (this.filters['category_id']) {
                params.append('category_id', this.filters['category_id']);
            }

            if (this.filters['stock']) {
                params.append('stock', this.filters['stock']);
            }

            const url = `/admin/books${params.toString() ? '?' + params.toString() : ''}`;

            try {
                const response = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    },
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

        get paginatedRows() {
            return this.rows;
        },

        gotoPage(page) {
            if (page <= this.lastPage && page > 0) {
                this.currentPage = page;
                this.refresh();
            }
        },

        applyFilters() {
            this.currentPage = 1;
            this.refresh();
        },

        async delete(id) {
            try {
                const response = await fetch(`/admin/books/${id}`, {
                    method: 'DELETE', 
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    }
                });
                this.refresh();
            } catch (e) {
                console.error(e);
            }

            this.refresh();
        }
    };
}