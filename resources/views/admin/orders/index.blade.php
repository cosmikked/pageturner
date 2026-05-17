@extends('layouts.admin')

@section('page-title', 'Order Management')
@section('content')
    @php
        $exportHasErrors = $errors->has('format')
            || $errors->has('status')
            || $errors->has('customer_id')
            || $errors->has('date_from')
            || $errors->has('date_to')
            || $errors->has('columns')
            || $errors->has('columns.*');
    @endphp

    <style>
        [x-cloak] { display: none !important; }
    </style>

    <div x-data="{ showExportPanel: @js($exportHasErrors) }" class="relative">
        <div class="mb-8 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h2 class="text-3xl font-bold text-base-content">Order Management</h2>
                <p class="mt-1 text-base-content/60">Track, update, and export customer orders.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline gap-2" @click="showExportPanel = true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M7 14l5-5 5 5M12 9v12" />
                    </svg>
                    Export Orders
                </button>
                <a href="{{ route('admin.reports.index') }}" class="btn btn-primary btn-outline">Financial Reports</a>
            </div>
        </div>

        <div class="card mb-6 border border-base-300 bg-base-100">
            <div class="card-body p-4">
                <form method="GET" action="{{ route('admin.orders.index') }}" class="grid gap-4 lg:grid-cols-4">
                    <div>
                        <label class="label" for="status">
                            <span class="label-text font-medium">Status</span>
                        </label>
                        <select id="status" name="status" class="select select-bordered w-full">
                            <option value="">All statuses</option>
                            @foreach (['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
                                <option value="{{ $value }}" @selected(($validated['status'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="label" for="customer_id">
                            <span class="label-text font-medium">Customer</span>
                        </label>
                        <select id="customer_id" name="customer_id" class="select select-bordered w-full">
                            <option value="">All customers</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected((string) ($validated['customer_id'] ?? '') === (string) $customer->id)>
                                    {{ $customer->name }} ({{ $customer->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="label" for="date_from">
                            <span class="label-text font-medium">From</span>
                        </label>
                        <input id="date_from" type="date" name="date_from" value="{{ $validated['date_from'] ?? '' }}" class="input input-bordered w-full" />
                    </div>

                    <div>
                        <label class="label" for="date_to">
                            <span class="label-text font-medium">To</span>
                        </label>
                        <input id="date_to" type="date" name="date_to" value="{{ $validated['date_to'] ?? '' }}" class="input input-bordered w-full" />
                    </div>

                    <div class="lg:col-span-4 flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                        <a href="{{ route('admin.orders.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div
            x-cloak
            x-show="showExportPanel"
            x-transition.opacity
            class="fixed inset-0 z-40 bg-black/40"
            @click="showExportPanel = false"
        ></div>

        <aside
            x-cloak
            x-show="showExportPanel"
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
                    <h3 class="text-lg font-semibold">Export Orders</h3>
                    <p class="text-sm text-base-content/60">Generate filtered order exports in CSV, XLSX, or PDF.</p>
                </div>
                <button type="button" class="btn btn-ghost btn-sm btn-square" @click="showExportPanel = false">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-6 p-6">
                <form method="POST" action="{{ route('admin.orders.export.store') }}" class="grid gap-4">
                    @csrf
                    <div>
                        <label class="label" for="format">
                            <span class="label-text font-medium">Format</span>
                        </label>
                        <select id="format" name="format" class="select select-bordered w-full">
                            @foreach (['csv' => 'CSV', 'xlsx' => 'XLSX', 'pdf' => 'PDF'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('format', 'csv') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="label" for="export_status">
                                <span class="label-text font-medium">Status</span>
                            </label>
                            <select id="export_status" name="status" class="select select-bordered w-full">
                                <option value="">Any</option>
                                @foreach (['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="export_customer_id">
                                <span class="label-text font-medium">Customer</span>
                            </label>
                            <select id="export_customer_id" name="customer_id" class="select select-bordered w-full">
                                <option value="">Any</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>
                                        {{ $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="label" for="export_date_from">
                                <span class="label-text font-medium">Date From</span>
                            </label>
                            <input id="export_date_from" type="date" name="date_from" value="{{ old('date_from') }}" class="input input-bordered w-full" />
                        </div>
                        <div>
                            <label class="label" for="export_date_to">
                                <span class="label-text font-medium">Date To</span>
                            </label>
                            <input id="export_date_to" type="date" name="date_to" value="{{ old('date_to') }}" class="input input-bordered w-full" />
                        </div>
                    </div>

                    <div>
                        <label class="label">
                            <span class="label-text font-medium">Columns</span>
                        </label>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($exportableColumns as $column => $label)
                                <label class="label cursor-pointer justify-start gap-2 rounded border border-base-300 px-3 py-2">
                                    <input type="checkbox" name="columns[]" value="{{ $column }}" class="checkbox checkbox-sm"
                                        @checked(in_array($column, old('columns', array_keys($exportableColumns)), true)) />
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
                    <h4 class="mb-2 font-medium">Recent Export Operations</h4>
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
                                @forelse ($recentOrderExportLogs as $exportLog)
                                    <tr>
                                        <td>{{ strtoupper($exportLog->file_format) }}</td>
                                        <td><span class="badge">{{ $exportLog->status->value }}</span></td>
                                        <td>{{ $exportLog->record_count }}</td>
                                        <td>
                                            @if ($exportLog->output_path)
                                                <a href="{{ route('admin.orders.export.download', $exportLog) }}" class="link link-primary">Download</a>
                                            @else
                                                <span class="text-base-content/50">Pending</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-base-content/50">No order exports yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </aside>

        <div class="card overflow-x-auto border border-base-300 bg-base-100">
            <div class="overflow-x-auto">
                <table class="table table-zebra w-full">
                    <thead>
                        <tr class="border-b border-base-300 bg-base-200">
                            <th>Reference</th>
                            <th>Customer</th>
                            <th>Address</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td class="font-semibold">{{ $order->reference_number }}</td>
                                <td>{{ $order->customer->name }}</td>
                                <td class="text-sm text-base-content/70">{{ $order->getFullAddress() }}</td>
                                <td>{{ $order->item_count }}</td>
                                <td class="font-semibold">₱{{ number_format((float) $order->total_amount, 2) }}</td>
                                <td>
                                    <div class="badge badge-outline {{ $order->getStatusBadgeClass() }}">
                                        {{ $order->getStatusLabel() }}
                                    </div>
                                </td>
                                <td class="text-sm">{{ $order->created_at->format('F j, Y') }}</td>
                                <td>
                                    <div class="flex justify-center gap-2">
                                        <div class="dropdown dropdown-end">
                                            <button class="btn btn-xs btn-ghost" tabindex="0" title="Actions">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                                                    <path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z" />
                                                </svg>
                                            </button>
                                            <ul tabindex="0" class="dropdown-content z-[1] menu rounded-box bg-base-100 p-2 shadow w-52">
                                                @foreach (['pending' => 'Mark as Pending', 'processing' => 'Mark as Processing', 'shipped' => 'Mark as Shipped', 'completed' => 'Mark as Completed', 'cancelled' => 'Cancel Order'] as $value => $label)
                                                    <li>
                                                        <form method="POST" action="{{ route('admin.orders.edit', $order) }}" class="inline">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="{{ $value }}">
                                                            <button type="submit"
                                                                {{ $order->status === $value ? 'disabled' : '' }}
                                                                class="{{ $value === 'cancelled' ? 'text-error' : '' }} {{ $order->status === $value ? 'opacity-50 cursor-not-allowed' : '' }}">
                                                                {{ $label }}
                                                            </button>
                                                        </form>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-4">
                {{ $orders->links() }}
            </div>
        </div>
    </div>
@endsection
