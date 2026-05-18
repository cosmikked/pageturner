@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-base-200 py-8">
        <div class="mx-auto max-w-6xl px-4">
            <div class="mb-8">
                <div class="mb-2 flex items-center gap-3">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="size-6">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 5.25h16.5m-16.5 4.5h16.5m-16.5 4.5h16.5m-16.5 4.5h10.5" />
                    </svg>
                    <h1 class="text-3xl font-bold text-base-content">Data Portability</h1>
                </div>
                <p class="text-sm text-neutral">Download your personal data, order history, and reading activity.</p>
            </div>

            <section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                <div class="rounded-xl border border-base-300 bg-base-100 p-5 shadow-sm">
                <h2 class="text-base font-semibold text-base-content">Export My Data</h2>
                <p class="mt-2 text-sm text-base-content/60">Generate a GDPR-style JSON export of your profile, orders, reviews, exports, and reading history.</p>
                <form method="POST" action="{{ route('customer.exports.personal-data.store') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">Download JSON Export</button>
                </form>
                </div>

                <div class="rounded-xl border border-base-300 bg-base-100 p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-base-content">Export Order History</h2>
                    <p class="mt-2 text-sm text-base-content/60">Download your order history in CSV, Excel, or PDF format.</p>
                    <form method="POST" action="{{ route('customer.exports.order-history.store') }}" class="mt-4 grid gap-3">
                        @csrf
                        <label class="form-control">
                            <span class="label-text mb-1 text-sm font-medium">Format</span>
                            <select name="format" class="select select-bordered w-full">
                                @foreach ($orderHistoryFormats as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="form-control">
                            <span class="label-text mb-1 text-sm font-medium">Status</span>
                            <select name="status" class="select select-bordered w-full">
                                <option value="">Any status</option>
                                @foreach (['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="grid gap-3 md:grid-cols-2">
                            <label class="form-control">
                                <span class="label-text mb-1 text-sm font-medium">Date From</span>
                                <input type="date" name="date_from" class="input input-bordered w-full" />
                            </label>
                            <label class="form-control">
                                <span class="label-text mb-1 text-sm font-medium">Date To</span>
                                <input type="date" name="date_to" class="input input-bordered w-full" />
                            </label>
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm justify-self-start">Export Orders</button>
                    </form>
                </div>

                <div class="rounded-xl border border-base-300 bg-base-100 p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-base-content">Export Reading History</h2>
                    <p class="mt-2 text-sm text-base-content/60">Export viewed, purchased, and reviewed book activity from your account history.</p>
                    <form method="POST" action="{{ route('customer.exports.reading-history.store') }}" class="mt-4 grid gap-3">
                        @csrf
                        <label class="form-control">
                            <span class="label-text mb-1 text-sm font-medium">Format</span>
                            <select name="format" class="select select-bordered w-full">
                                @foreach ($readingHistoryFormats as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="grid gap-2">
                            <span class="text-sm font-medium text-base-content">Activity Types</span>
                            @foreach ($readingHistoryActivityTypes as $value => $label)
                                <label class="label cursor-pointer justify-start gap-2 rounded border border-base-300 px-3 py-2">
                                    <input type="checkbox" name="activity_types[]" value="{{ $value }}" class="checkbox checkbox-sm" checked />
                                    <span class="label-text">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="grid gap-3 md:grid-cols-2">
                            <label class="form-control">
                                <span class="label-text mb-1 text-sm font-medium">Date From</span>
                                <input type="date" name="date_from" class="input input-bordered w-full" />
                            </label>
                            <label class="form-control">
                                <span class="label-text mb-1 text-sm font-medium">Date To</span>
                                <input type="date" name="date_to" class="input input-bordered w-full" />
                            </label>
                        </div>
                        <button type="submit" class="btn btn-outline btn-sm justify-self-start">Export Reading History</button>
                    </form>
                </div>
            </section>

            <section class="mt-8 overflow-x-auto rounded-xl border border-base-300 bg-base-100 shadow-sm">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Export</th>
                            <th>Format</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Download</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentPortabilityExports as $exportLog)
                            <tr>
                                <td>
                                    {{ match($exportLog->export_type) {
                                        \App\Services\CustomerDataPortabilityService::PERSONAL_DATA_EXPORT => 'Personal Data',
                                        \App\Services\CustomerDataPortabilityService::READING_HISTORY_EXPORT => 'Reading History',
                                        \App\Services\OrderExportService::CUSTOMER_ORDER_HISTORY_EXPORT => 'Order History',
                                        default => 'Export',
                                    } }}
                                </td>
                                <td>{{ strtoupper($exportLog->file_format) }}</td>
                                <td><span class="badge">{{ $exportLog->status->value }}</span></td>
                                <td>{{ $exportLog->created_at->format('M d, Y H:i') }}</td>
                                <td>
                                    @if ($exportLog->output_path)
                                        <a href="{{ route('customer.exports.download', $exportLog) }}" class="link link-primary">Download</a>
                                    @else
                                        <span class="text-base-content/50">Pending</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-base-content/50">No portability exports yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
@endsection
