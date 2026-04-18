@extends('layouts.admin')

@section('page-title', 'Book Management')
@section('content')
    {{-- Page header --}}
    <div class="flex items-start justify-between mb-6">
        <div>
            <h2 class="text-xl font-bold text-base-content">Book Management</h2>
            <p class="text-sm text-base-content/60 mt-0.5">Add, edit, and manage your book inventory</p>
        </div>
        <a href="{{ route('admin.books.create') }}" class="btn btn-primary gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Add Book
        </a>
    </div>

    <x-admin.book.table :books="$books" :categories="$categories" :filters="$validated" />
@endsection