@extends('layouts.admin')

@section('page-title', 'Edit Book')

@section('content')
    <div class="max-w-4xl">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-xl font-bold text-base-content">Edit Book</h2>
                <p class="text-sm text-base-content/60 mt-0.5">Update book details</p>
            </div>
            <a href="{{ route('admin.books.index') }}" class="btn btn-ghost">Back</a>
        </div>

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.books.update', $book) }}" enctype="multipart/form-data"
                    class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="form-control">
                            <label class="label" for="title"><span class="label-text font-medium">Title</span></label>
                            <input id="title" name="title" type="text" class="input input-bordered"
                                value="{{ old('title', $book->title) }}" required />
                            @error('title')<p class="text-error text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="form-control">
                            <label class="label" for="category_id"><span
                                    class="label-text font-medium">Category</span></label>
                            <select id="category_id" name="category_id" class="select select-bordered" required>
                                <option value="" disabled>Select...</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('category_id', $book->category_id) === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')<p class="text-error text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="form-control">
                            <label class="label" for="author"><span class="label-text font-medium">Author</span></label>
                            <input id="author" name="author" type="text" class="input input-bordered"
                                value="{{ old('author', $book->author) }}" required />
                            @error('author')<p class="text-error text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="form-control">
                            <label class="label" for="isbn"><span class="label-text font-medium">ISBN</span></label>
                            <input id="isbn" name="isbn" type="text" class="input input-bordered"
                                value="{{ old('isbn', $book->isbn) }}" required />
                            @error('isbn')<p class="text-error text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="form-control">
                            <label class="label" for="price"><span class="label-text font-medium">Price</span></label>
                            <input id="price" name="price" type="number" min="0" step="0.01" class="input input-bordered"
                                value="{{ old('price', $book->price) }}" required />
                            @error('price')<p class="text-error text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="form-control">
                            <label class="label" for="stock_quantity"><span class="label-text font-medium">Stock
                                    Qty</span></label>
                            <input id="stock_quantity" name="stock_quantity" type="number" min="0"
                                class="input input-bordered" value="{{ old('stock_quantity', $book->stock_quantity) }}"
                                required />
                            @error('stock_quantity')<p class="text-error text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="form-control">
                            <label class="label" for="publication_year"><span class="label-text font-medium">Publication
                                    Year</span></label>
                            <input id="publication_year" name="publication_year" type="number" min="1000" max="9999"
                                class="input input-bordered" value="{{ old('publication_year', $book->publication_year) }}"
                                required />
                            @error('publication_year')<p class="text-error text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="form-control md:col-span-2">
                            <label class="label" for="description"><span
                                    class="label-text font-medium">Description</span></label>
                            <textarea id="description" name="description" rows="4" class="textarea textarea-bordered"
                                required>{{ old('description', $book->description) }}</textarea>
                            @error('description')<p class="text-error text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="form-control md:col-span-2">
                            <label class="label" for="cover_image_url"><span class="label-text font-medium">Cover Image URL
                                    (optional)</span></label>
                            <input id="cover_image_url" name="cover_image_url" type="text" class="input input-bordered"
                                value="{{ old('cover_image_url', $book->cover_image_url) }}" />
                            @error('cover_image_url')<p class="text-error text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div class="form-control md:col-span-2">
                            <label class="label" for="cover_image"><span class="label-text font-medium">Or Upload Cover
                                    Image (optional)</span></label>
                            <input id="cover_image" name="cover_image" type="file" accept="image/*"
                                class="file-input file-input-bordered" />
                            @error('cover_image')<p class="text-error text-sm mt-1">{{ $message }}</p>@enderror
                        </div>

                        @if($book->cover_image_url)
                            <div class="md:col-span-2">
                                <p class="text-sm text-base-content/60 mb-2">Current cover:</p>
                                <img src="{{ $book->cover_image_url }}" alt="Current cover"
                                    class="w-24 h-24 object-cover rounded border border-base-300" />
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('admin.books.index') }}" class="btn btn-ghost">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection