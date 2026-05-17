@extends('layouts.app')

@section('content')
    @php
        $historyExportHasErrors = $errors->has('format')
            || $errors->has('status')
            || $errors->has('date_from')
            || $errors->has('date_to')
            || $errors->has('columns')
            || $errors->has('columns.*');
    @endphp

    <style>
        [x-cloak] { display: none !important; }
    </style>

    <div x-data="{ showHistoryExport: @js($historyExportHasErrors) }" class="min-h-screen bg-base-200 py-8">
        <div class="mx-auto max-w-6xl px-4">
            <div class="mb-8 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="mb-2 flex items-center gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            stroke="currentColor" class="size-6">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
                        </svg>
                        <h1 class="text-3xl font-bold text-base-content">Order History</h1>
                    </div>
                    <p class="text-sm text-neutral">View your orders and export a personal order history report.</p>
                </div>

                <button type="button" class="btn btn-outline gap-2" @click="showHistoryExport = true">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M7 14l5-5 5 5M12 9v12" />
                    </svg>
                    Export Order History
                </button>
            </div>

            <div class="mb-8 flex flex-col gap-4 sm:flex-row">
                <form method="GET" action="{{ route('orders.index') }}" class="grid flex-1 gap-4 sm:grid-cols-3">
                    <div>
                        <select name="status" class="select select-bordered w-full">
                            <option value="">All Orders</option>
                            @foreach (['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
                                <option value="{{ $value }}" @selected(($validated['status'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <input type="date" name="date_from" value="{{ $validated['date_from'] ?? '' }}" class="input input-bordered w-full" />
                    </div>
                    <div>
                        <input type="date" name="date_to" value="{{ $validated['date_to'] ?? '' }}" class="input input-bordered w-full" />
                    </div>
                    <div class="sm:col-span-3 flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                        <a href="{{ route('orders.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                    </div>
                </form>
            </div>

            <div
                x-cloak
                x-show="showHistoryExport"
                x-transition.opacity
                class="fixed inset-0 z-40 bg-black/40"
                @click="showHistoryExport = false"
            ></div>

            <aside
                x-cloak
                x-show="showHistoryExport"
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
                        <h3 class="text-lg font-semibold">Export Order History</h3>
                        <p class="text-sm text-base-content/60">Create a CSV, XLSX, or PDF file containing only your orders.</p>
                    </div>
                    <button type="button" class="btn btn-ghost btn-sm btn-square" @click="showHistoryExport = false">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-6 p-6">
                    <form method="POST" action="{{ route('orders.history.export') }}" class="grid gap-4">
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

                        <div>
                            <label class="label" for="history_status">
                                <span class="label-text font-medium">Status</span>
                            </label>
                            <select id="history_status" name="status" class="select select-bordered w-full">
                                <option value="">Any</option>
                                @foreach (['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <label class="label" for="history_date_from">
                                    <span class="label-text font-medium">Date From</span>
                                </label>
                                <input id="history_date_from" type="date" name="date_from" value="{{ old('date_from') }}" class="input input-bordered w-full" />
                            </div>
                            <div>
                                <label class="label" for="history_date_to">
                                    <span class="label-text font-medium">Date To</span>
                                </label>
                                <input id="history_date_to" type="date" name="date_to" value="{{ old('date_to') }}" class="input input-bordered w-full" />
                            </div>
                        </div>

                        <div>
                            <label class="label">
                                <span class="label-text font-medium">Columns</span>
                            </label>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($historyExportColumns as $column => $label)
                                    <label class="label cursor-pointer justify-start gap-2 rounded border border-base-300 px-3 py-2">
                                        <input type="checkbox" name="columns[]" value="{{ $column }}" class="checkbox checkbox-sm"
                                            @checked(in_array($column, old('columns', array_keys($historyExportColumns)), true)) />
                                        <span class="label-text">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary justify-self-start">Run Export</button>
                    </form>

                    <div>
                        <h4 class="mb-2 font-medium">Recent History Exports</h4>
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
                                    @forelse ($recentOrderHistoryExports as $exportLog)
                                        <tr>
                                            <td>{{ strtoupper($exportLog->file_format) }}</td>
                                            <td><span class="badge">{{ $exportLog->status->value }}</span></td>
                                            <td>{{ $exportLog->record_count }}</td>
                                            <td>
                                                @if ($exportLog->output_path)
                                                    <a href="{{ route('orders.history.download', $exportLog) }}" class="link link-primary">Download</a>
                                                @else
                                                    <span class="text-base-content/50">Pending</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-base-content/50">No history exports yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="space-y-4">
                @forelse($orders as $order)
                    <div class="border border-base-300 bg-base-100 p-6">
                        <div class="mb-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="mb-2 flex items-center gap-3">
                                    <span class="font-semibold text-base-content">{{ $order->reference_number }}</span>
                                    <span class="badge text-xs font-semibold px-3 py-1 
                                                @if($order->status === 'cancelled') badge-error text-error-content
                                                @elseif($order->status === 'processing' || $order->status === 'pending') badge-info text-info-content
                                                @elseif($order->status === 'completed') badge-success text-success-content
                                                @else badge-neutral text-neutral-content
                                                @endif">
                                        {{ ucfirst($order->status) }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-2 text-sm text-neutral">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                                        stroke="currentColor" class="size-4">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                    </svg>
                                    {{ $order->created_at->format('F j, Y') }}
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="mb-1 text-2xl font-bold text-primary">₱{{ number_format((float) $order->total_amount, 2) }}</div>
                                <div class="text-sm text-neutral">{{ $order->item_count }} {{ $order->item_count > 1 ? 'items' : 'item' }}</div>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-primary btn-outline">View Details</a>
                            <a href="{{ route('orders.invoice', $order) }}" class="btn btn-sm btn-outline">Download Invoice</a>
                        </div>
                    </div>
                @empty
                    <div class="border border-base-300 bg-base-100 p-12 text-center">
                        <h3 class="mb-2 text-lg font-semibold text-base-content">No orders found</h3>
                        <p class="text-sm text-neutral">You haven't placed any orders that match the current filters.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
