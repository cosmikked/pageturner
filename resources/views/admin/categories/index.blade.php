@extends('layouts.admin')

@section('page-title', 'Category Management')
@section('content')
    <div x-data>
        {{-- Page header --}}
        <div class="flex items-start justify-between mb-6">
            <div>
                <h2 class="text-xl font-bold text-base-content">Category Management</h2>
                <p class="text-sm text-base-content/60 mt-0.5">Manage book categories and their visibility</p>
            </div>
            <button @click="$store.categoryForm.openCreate()" class="btn btn-primary gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Category
            </button>
        </div>

        <x-admin.category.table />
        <x-admin.category.modal />
        <x-modals.delete-confirmation />
    </div>
@endsection