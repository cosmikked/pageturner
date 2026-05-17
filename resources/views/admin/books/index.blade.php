@extends('layouts.admin')

@section('page-title', 'Book Management')
@section('content')
    @php
        $importHasErrors = $errors->has('import_file') || $errors->has('duplicate_strategy');
        $exportHasErrors = $errors->has('format')
            || $errors->has('categories')
            || $errors->has('categories.*')
            || $errors->has('price_min')
            || $errors->has('price_max')
            || $errors->has('stock_status')
            || $errors->has('date_from')
            || $errors->has('date_to')
            || $errors->has('columns')
            || $errors->has('columns.*');
        $activePanel = $importHasErrors ? 'import' : ($exportHasErrors ? 'export' : null);
    @endphp

    <style>
        [x-cloak] { display: none !important; }
    </style>

    <div x-data="{ activePanel: @js($activePanel) }" class="relative">
        <div class="flex items-start justify-between mb-6">
            <div>
                <h2 class="text-xl font-bold text-base-content">Book Management</h2>
                <p class="text-sm text-base-content/60 mt-0.5">Add, edit, and manage your book inventory</p>
            </div>
            <div class="flex flex-wrap gap-2 justify-end">
                <button type="button" class="btn btn-outline gap-2" @click="activePanel = 'import'">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M7 10l5 5 5-5M12 15V3" />
                    </svg>
                    Import Books
                </button>
                <button type="button" class="btn btn-outline gap-2" @click="activePanel = 'export'">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M7 14l5-5 5 5M12 9v12" />
                    </svg>
                    Export Books
                </button>
                <a href="{{ route('admin.books.create') }}" class="btn btn-primary gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Add Book
                </a>
            </div>
        </div>

        <div
            x-cloak
            x-show="activePanel"
            x-transition.opacity
            class="fixed inset-0 z-40 bg-black/40"
            @click="activePanel = null"
        ></div>

        <aside
            x-cloak
            x-show="activePanel === 'import'"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="fixed inset-y-0 right-0 z-50 w-full max-w-2xl overflow-y-auto border-l border-base-300 bg-base-100 shadow-2xl"
        >
            <div class="sticky top-0 flex items-center justify-between border-b border-base-300 bg-base-100 px-6 py-4">
                <div>
                    <h3 class="text-lg font-semibold">Import Books</h3>
                    <p class="text-sm text-base-content/60">Upload a CSV or XLSX file and process it in the background.</p>
                </div>
                <button type="button" class="btn btn-ghost btn-sm btn-square" @click="activePanel = null">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-6 p-6">
                <div class="flex gap-2">
                    <a href="{{ route('admin.books.import.template', 'csv') }}" class="btn btn-sm btn-outline">CSV Template</a>
                    <a href="{{ route('admin.books.import.template', 'xlsx') }}" class="btn btn-sm btn-outline">XLSX Template</a>
                </div>

                <form method="POST" action="{{ route('admin.books.import.store') }}" enctype="multipart/form-data" class="grid gap-4">
                    @csrf
                    <div>
                        <label class="label" for="import_file">
                            <span class="label-text font-medium">Import File</span>
                        </label>
                        <input id="import_file" type="file" name="import_file" class="file-input file-input-bordered w-full" accept=".csv,.xlsx" />
                        @error('import_file')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="label" for="duplicate_strategy">
                            <span class="label-text font-medium">Duplicate Handling</span>
                        </label>
                        <select id="duplicate_strategy" name="duplicate_strategy" class="select select-bordered w-full">
                            <option value="skip">Skip existing ISBNs</option>
                            <option value="update">Update existing ISBNs</option>
                        </select>
                        @error('duplicate_strategy')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary justify-self-start">Queue Import</button>
                </form>

                <div>
                    <h4 class="font-medium mb-2">Recent Import Operations</h4>
                    <div class="overflow-x-auto rounded-box border border-base-300">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>File</th>
                                    <th>Status</th>
                                    <th>Progress</th>
                                    <th>Failures</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentImportLogs as $importLog)
                                    <tr>
                                        <td>{{ $importLog->filename }}</td>
                                        <td><span class="badge">{{ $importLog->status->value }}</span></td>
                                        <td>{{ $importLog->processed_rows }}/{{ $importLog->total_rows ?: '?' }}</td>
                                        <td>
                                            @if($importLog->failure_report_path)
                                                <a href="{{ route('admin.books.import.failure-report', $importLog) }}" class="link link-primary">
                                                    {{ $importLog->failure_count }} issues
                                                </a>
                                            @else
                                                {{ $importLog->failure_count }}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-base-content/50">No import operations yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </aside>

        <aside
            x-cloak
            x-show="activePanel === 'export'"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="fixed inset-y-0 right-0 z-50 w-full max-w-2xl overflow-y-auto border-l border-base-300 bg-base-100 shadow-2xl"
        >
            <div class="sticky top-0 flex items-center justify-between border-b border-base-300 bg-base-100 px-6 py-4">
                <div>
                    <h3 class="text-lg font-semibold">Export Books</h3>
                    <p class="text-sm text-base-content/60">Generate filtered book exports as XLSX, CSV, or PDF.</p>
                </div>
                <button type="button" class="btn btn-ghost btn-sm btn-square" @click="activePanel = null">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-6 p-6">
                <form method="POST" action="{{ route('admin.books.export.store') }}" class="grid gap-4">
                    @csrf
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="label" for="format">
                                <span class="label-text font-medium">Format</span>
                            </label>
                            <select id="format" name="format" class="select select-bordered w-full">
                                <option value="xlsx">XLSX</option>
                                <option value="csv">CSV</option>
                                <option value="pdf">PDF</option>
                            </select>
                        </div>

                        <div>
                            <label class="label" for="stock_status">
                                <span class="label-text font-medium">Stock Status</span>
                            </label>
                            <select id="stock_status" name="stock_status" class="select select-bordered w-full">
                                <option value="">Any</option>
                                <option value="in_stock">In Stock</option>
                                <option value="low_stock">Low Stock</option>
                                <option value="out_of_stock">Out of Stock</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="label">
                            <span class="label-text font-medium">Categories</span>
                        </label>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach($categories as $category)
                                <label class="label cursor-pointer justify-start gap-2 rounded border border-base-300 px-3 py-2">
                                    <input type="checkbox" name="categories[]" value="{{ $category->id }}" class="checkbox checkbox-sm" />
                                    <span class="label-text">{{ $category->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="label" for="price_min"><span class="label-text font-medium">Minimum Price</span></label>
                            <input id="price_min" type="number" name="price_min" min="0" step="0.01" class="input input-bordered w-full" />
                        </div>
                        <div>
                            <label class="label" for="price_max"><span class="label-text font-medium">Maximum Price</span></label>
                            <input id="price_max" type="number" name="price_max" min="0" step="0.01" class="input input-bordered w-full" />
                        </div>
                        <div>
                            <label class="label" for="date_from"><span class="label-text font-medium">Created From</span></label>
                            <input id="date_from" type="date" name="date_from" class="input input-bordered w-full" />
                        </div>
                        <div>
                            <label class="label" for="date_to"><span class="label-text font-medium">Created To</span></label>
                            <input id="date_to" type="date" name="date_to" class="input input-bordered w-full" />
                        </div>
                    </div>

                    <div>
                        <label class="label">
                            <span class="label-text font-medium">Columns</span>
                        </label>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach($exportableColumns as $column => $label)
                                <label class="label cursor-pointer justify-start gap-2 rounded border border-base-300 px-3 py-2">
                                    <input type="checkbox" name="columns[]" value="{{ $column }}" class="checkbox checkbox-sm" checked />
                                    <span class="label-text">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('columns')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary justify-self-start">Run Export</button>
                </form>

                <div>
                    <h4 class="font-medium mb-2">Recent Export Operations</h4>
                    <div class="overflow-x-auto rounded-box border border-base-300">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Format</th>
                                    <th>Status</th>
                                    <th>Records</th>
                                    <th>Download</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentExportLogs as $exportLog)
                                    <tr>
                                        <td>{{ strtoupper($exportLog->file_format) }}</td>
                                        <td><span class="badge">{{ $exportLog->status->value }}</span></td>
                                        <td>{{ $exportLog->record_count }}</td>
                                        <td>
                                            @if($exportLog->output_path)
                                                <a href="{{ route('admin.books.export.download', $exportLog) }}" class="link link-primary">Download</a>
                                            @else
                                                <span class="text-base-content/50">Pending</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-base-content/50">No export operations yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </aside>

        <x-admin.book.table :books="$books" :categories="$categories" :filters="$validated" />
    </div>
@endsection
