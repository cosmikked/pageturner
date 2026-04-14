export function createCatalogStore() {
    return {
        filters: {
            selectedCategory: '',
            rating: '',
            sortOption: ''
        },
        loading: false,
        books: [],
        booksPerPage: 16,
        currentPage: 1,
        lastPageFromServer: 1,
        totalRows: 0,

        get lastPage() {
            return this.lastPageFromServer;
        },

        get hasActiveFilters() {
            return this.filters.selectedCategory !== '' || this.filters.rating !== '';
        },

        // Runs once on page load
        async init() {
            try {
                const response = await fetch('http://127.0.0.1:8000/books?limit=16', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                    }
                });

                const data = await response.json();
                this.books = data.books.data ?? data;
                this.lastPageFromServer = data.last_page ?? 1;
                this.totalRows = data.total ?? this.books.length;
                console.log(data);
            } catch (e) {
                console.error('Error initializing catalog store:', e);
            }
        },

        // Fetches books with current filters and pagination
        async refresh() {
            this.loading = true;

            const params = new URLSearchParams();

            // Pagination
            params.append('page', this.currentPage);
            params.append('limit', this.booksPerPage);

            // Category filter (single)
            if (this.filters.selectedCategory) {
                params.append('category_id', this.filters.selectedCategory);
            }

            // Rating filter
            if (this.filters.rating) {
                params.append('rating', this.filters.rating);
            }

            // Sort filter
            if (this.filters.sortOption) {
                params.append('sort', this.filters.sortOption);
            }

            const url = `http://127.0.0.1:8000/books${params.toString() ? '?' + params.toString() : ''}`;

            try {
                const response = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    },
                });

                const data = await response.json();
                this.books = data.books.data ?? [];
                this.lastPageFromServer = data.last_page ?? 1;
                this.totalRows = data.total ?? this.books.length;
            } catch (e) {
                console.error('Error refreshing catalog:', e);
            } finally {
                this.loading = false;
            }
        },

        // Clear all filters and refresh
        clearFilters() {
            this.filters.selectedCategory = '';
            this.filters.rating = '';
            this.currentPage = 1;
            this.refresh();
        },

        // Navigate to specific page
        gotoPage(page) {
            if (page <= this.lastPage && page > 0) {
                this.currentPage = page;
                this.refresh();
            }
        },

        // Next page
        nextPage() {
            if (this.currentPage < this.lastPage) {
                this.gotoPage(this.currentPage + 1);
            }
        },

        // Previous page
        previousPage() {
            if (this.currentPage > 1) {
                this.gotoPage(this.currentPage - 1);
            }
        }
    };
}
