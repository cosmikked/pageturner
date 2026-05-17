@extends('layouts.admin')

@section('page-title', 'Financial Reports')
@section('content')
    <div class="space-y-6">
        <div>
            <h2 class="text-3xl font-bold text-base-content">Financial Reports</h2>
            <p class="mt-1 text-base-content/60">Generate revenue summaries and review daily sales report exports.</p>
        </div>

        <div class="card border border-base-300 bg-base-100">
            <div class="card-body">
                <h3 class="card-title">Revenue Summary Export</h3>
                <form method="POST" action="{{ route('admin.reports.revenue-summary.export') }}" class="mt-2 grid gap-4 md:grid-cols-3">
                    @csrf
                    <div>
                        <label class="label" for="date_from">
                            <span class="label-text font-medium">Date From</span>
                        </label>
                        <input id="date_from" type="date" name="date_from" value="{{ old('date_from', now()->subDays(7)->toDateString()) }}" class="input input-bordered w-full" />
                        @error('date_from')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="label" for="date_to">
                            <span class="label-text font-medium">Date To</span>
                        </label>
                        <input id="date_to" type="date" name="date_to" value="{{ old('date_to', now()->toDateString()) }}" class="input input-bordered w-full" />
                        @error('date_to')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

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

                    <div class="md:col-span-3">
                        <button type="submit" class="btn btn-primary">Export Revenue Summary</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border border-base-300 bg-base-100">
            <div class="card-body">
                <h3 class="card-title">Recent Report Exports</h3>
                <div class="overflow-x-auto">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Format</th>
                                <th>Status</th>
                                <th>Records</th>
                                <th>Download</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentFinancialExports as $exportLog)
                                <tr>
                                    <td>{{ str($exportLog->export_type)->replace('_', ' ')->title() }}</td>
                                    <td>{{ strtoupper($exportLog->file_format) }}</td>
                                    <td><span class="badge">{{ $exportLog->status->value }}</span></td>
                                    <td>{{ $exportLog->record_count }}</td>
                                    <td>
                                        @if ($exportLog->output_path)
                                            <a href="{{ route('admin.reports.download', $exportLog) }}" class="link link-primary">Download</a>
                                        @else
                                            <span class="text-base-content/50">Pending</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-base-content/50">No report exports yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
