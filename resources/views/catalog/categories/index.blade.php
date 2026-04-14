@extends('layouts.app', [
    'heading' => 'Browse by Category',
    'subtitle' => 'Discover your next favorite book by exploring our carefully curated categories'
])

@section('content')
<div class="max-w-7xl mx-auto px-4 py-12">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($categories as $category)
            <x-catalog.category-card :category="$category" />
        @empty
            <div class="col-span-full text-center py-12">
                <p class="text-base-content/60">No categories available.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection