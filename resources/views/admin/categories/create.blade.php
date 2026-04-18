@extends('layouts.admin')

@section('page-title', 'Create Category')

@section('content')
    <div class="max-w-2xl">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-xl font-bold text-base-content">Create Category</h2>
                <p class="text-sm text-base-content/60 mt-0.5">Add a new category for organizing books</p>
            </div>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-ghost">Back</a>
        </div>

        <div class="card bg-base-100 border border-base-300">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-4">
                    @csrf

                    <div class="form-control">
                        <label class="label" for="name">
                            <span class="label-text font-medium">Category Name</span>
                        </label>
                        <input id="name" name="name" type="text" class="input input-bordered"
                            value="{{ old('name') }}" required />
                        @error('name')
                            <p class="text-error text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-control">
                        <label class="label" for="description">
                            <span class="label-text font-medium">Description</span>
                        </label>
                        <textarea id="description" name="description" rows="4" class="textarea textarea-bordered" required>{{ old('description') }}</textarea>
                        @error('description')
                            <p class="text-error text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <a href="{{ route('admin.categories.index') }}" class="btn btn-ghost">Cancel</a>
                        <button type="submit" class="btn btn-primary">Create</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
