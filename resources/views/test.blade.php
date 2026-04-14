@extends('layouts.app')

@section('content')
    <section class="relative overflow-hidden">
        <img src="{{ $heroImage }}" alt="Bookstore shelves" class="absolute inset-0 h-full w-full object-cover" />
        <div class="absolute inset-0 bg-gradient-to-r from-black/80 via-secondary/80 to-secondary/55"></div>

        <div class="relative mx-auto max-w-6xl px-4 py-24 sm:py-28">
            <div class="max-w-2xl">
                <div class="badge badge-warning badge-lg border-none px-4 py-3 text-secondary font-semibold">
                    Discover Your Next Great Read
                </div>

                <h1 class="mt-6 text-4xl font-black leading-tight text-base-100 sm:text-6xl">
                    Where Every Page
                    <span class="text-warning">Tells a Story</span>
                </h1>

                <p class="mt-6 max-w-xl text-lg text-base-100/85">
                    Explore our curated collection of over 50,000 titles. From timeless classics to contemporary
                    bestsellers.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('books.index') }}" class="btn btn-primary px-8">
                        Browse Collection
                    </a>
                    <a href="{{ route('categories.index') }}"
                        class="btn btn-outline border-base-100 text-base-100 hover:bg-base-100 hover:text-secondary px-8">
                        Browse Categories
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-base-100 py-16" x-data="{ featuredBooks: @js($featuredBooksPayload) }">
        <div class="mx-auto max-w-6xl px-4">
            <div class="mb-8 flex items-end justify-between">
                <div>
                    <h2 class="text-4xl font-black text-secondary">Featured Books</h2>
                    <p class="mt-2 text-base-content/60">Handpicked titles just for you</p>
                </div>
                <a href="{{ route('books.index') }}" class="btn btn-ghost text-primary hover:bg-primary/10">View All</a>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <template x-for="book in featuredBooks" :key="book.id">
                    @include('catalog.partials.book-card')
                </template>
            </div>
        </div>
    </section>

    <section class="bg-base-200 py-16">
        <div class="mx-auto max-w-6xl px-4">
            <div class="mb-10 flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-4xl font-black text-secondary">Browse by Category</h2>
                    <p class="mt-2 text-base-content/60">Find your favorite genre</p>
                </div>
                <a href="{{ route('categories.index') }}" class="btn btn-ghost text-primary hover:bg-primary/10">View
                    All</a>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse($categories as $category)
                    <x-catalog.category-card :category="$category" />
                @empty
                    <div class="col-span-full py-10 text-center text-base-content/60">No categories available yet.</div>
                @endforelse
            </div>
        </div>
    </section>

    <footer class="bg-secondary text-base-100">
        <div class="mx-auto max-w-6xl px-4 py-14">
            <div class="grid gap-10 md:grid-cols-4">
                <div>
                    <div class="mb-4 flex items-center gap-3">
                        <div
                            class="flex h-10 w-10 items-center justify-center bg-gradient-to-br from-primary to-warning text-base-100">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                                stroke="currentColor" class="size-5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 6.253v13m0-13C10.832 5.483 9.246 5 7.5 5S4.168 5.483 3 6.253v13C4.168 18.483 5.754 18 7.5 18s3.332.483 4.5 1.253m0-13C13.168 5.483 14.754 5 16.5 5c1.746 0 3.332.483 4.5 1.253v13C19.832 18.483 18.246 18 16.5 18c-1.746 0-3.332.483-4.5 1.253" />
                            </svg>
                        </div>
                        <h3 class="text-2xl font-bold">PageTurner</h3>
                    </div>
                    <p class="text-base-100/70">Your destination for discovering extraordinary books. We curate the finest
                        literary collection for every reader.</p>
                </div>

                <div>
                    <h4 class="mb-4 text-lg font-bold">Quick Links</h4>
                    <ul class="space-y-2 text-base-100/70">
                        <li><a href="{{ route('home') }}" class="hover:text-warning">Home</a></li>
                        <li><a href="{{ route('books.index') }}" class="hover:text-warning">Browse Books</a></li>
                        <li><a href="{{ route('categories.index') }}" class="hover:text-warning">Categories</a></li>
                        <li><a href="{{ route('orders.index') }}" class="hover:text-warning">My Account</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="mb-4 text-lg font-bold">Categories</h4>
                    <ul class="space-y-2 text-base-100/70">
                        @foreach($categories->take(5) as $category)
                            <li>{{ $category->name }}</li>
                        @endforeach
                    </ul>
                </div>

                <div>
                    <h4 class="mb-4 text-lg font-bold">Contact Us</h4>
                    <ul class="space-y-3 text-base-100/70">
                        <li>123 Book Street, Literary Lane</li>
                        <li>+1 (555) 123-4567</li>
                        <li>hello@pageturner.com</li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 border-t border-base-100/10 pt-6 text-sm text-base-100/60">
                <div class="flex flex-col justify-between gap-3 sm:flex-row">
                    <p>&copy; {{ date('Y') }} PageTurner. All rights reserved.</p>
                    <div class="flex gap-6">
                        <a href="#" class="hover:text-warning">Privacy Policy</a>
                        <a href="#" class="hover:text-warning">Terms of Service</a>
                        <a href="#" class="hover:text-warning">Shipping Info</a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

@endsection