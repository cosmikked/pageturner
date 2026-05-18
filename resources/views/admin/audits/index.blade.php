@extends('layouts.admin')

@section('page-title', 'Audit Logs')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h2 class="text-3xl font-bold text-base-content">Audit Logs</h2>
                <p class="mt-1 text-base-content/60">Search and export compliance-grade audit trails with diff visibility and redaction.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.audits.export.csv', request()->query()) }}" class="btn btn-outline btn-sm">Export CSV</a>
                <a href="{{ route('admin.audits.export.pdf', request()->query()) }}" class="btn btn-primary btn-sm">Export PDF</a>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
            <div class="card border border-base-300 bg-base-100"><div class="card-body p-4"><p class="text-xs uppercase text-base-content/50">Total</p><p class="text-2xl font-bold">{{ number_format($summary['total']) }}</p></div></div>
            <div class="card border border-base-300 bg-base-100"><div class="card-body p-4"><p class="text-xs uppercase text-base-content/50">Critical</p><p class="text-2xl font-bold text-error">{{ number_format($summary['critical']) }}</p></div></div>
            <div class="card border border-base-300 bg-base-100"><div class="card-body p-4"><p class="text-xs uppercase text-base-content/50">Today</p><p class="text-2xl font-bold">{{ number_format($summary['today']) }}</p></div></div>
            <div class="card border border-base-300 bg-base-100"><div class="card-body p-4"><p class="text-xs uppercase text-base-content/50">Filtered</p><p class="text-2xl font-bold">{{ number_format($summary['filtered']) }}</p></div></div>
        </div>

        <div class="card border border-base-300 bg-base-100">
            <div class="card-body p-4">
                <form method="GET" action="{{ route('admin.audits.index') }}" class="grid gap-4 lg:grid-cols-4 xl:grid-cols-7">
                    <select name="user_id" class="select select-bordered">
                        <option value="">Any user</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected(($filters['user_id'] ?? '') == $user->id)>{{ $user->email }}</option>
                        @endforeach
                    </select>
                    <select name="event" class="select select-bordered">
                        <option value="">Any event</option>
                        @foreach ($eventOptions as $event)
                            <option value="{{ $event }}" @selected(($filters['event'] ?? '') === $event)>{{ $event }}</option>
                        @endforeach
                    </select>
                    <select name="auditable_type" class="select select-bordered">
                        <option value="">Any model</option>
                        @foreach ($modelOptions as $type)
                            <option value="{{ $type }}" @selected(($filters['auditable_type'] ?? '') === $type)>{{ class_basename($type) }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="auditable_id" value="{{ $filters['auditable_id'] ?? '' }}" class="input input-bordered" placeholder="Target ID">
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="input input-bordered">
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="input input-bordered">
                    <label class="label cursor-pointer justify-start gap-2 rounded border border-base-300 px-3">
                        <input type="checkbox" name="critical_only" value="1" class="checkbox checkbox-sm" @checked((bool) ($filters['critical_only'] ?? false))>
                        <span class="label-text">Critical only</span>
                    </label>
                    <div class="xl:col-span-7 flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                        <a href="{{ route('admin.audits.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border border-base-300 bg-base-100 overflow-x-auto">
            <table class="table table-zebra">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Target</th>
                        <th>User</th>
                        <th>Critical</th>
                        <th>Context</th>
                        <th>Time</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($audits as $audit)
                        <tr>
                            <td><span class="badge">{{ $audit->event }}</span></td>
                            <td>{{ class_basename((string) $audit->auditable_type) }} #{{ $audit->auditable_id ?? 'n/a' }}</td>
                            <td>{{ $audit->user?->email ?? 'system' }}</td>
                            <td>
                                @if (str_contains((string) $audit->tags, 'critical'))
                                    <span class="badge badge-error badge-outline">Critical</span>
                                @else
                                    <span class="badge badge-ghost">Standard</span>
                                @endif
                            </td>
                            <td class="text-xs text-base-content/60">{{ data_get($audit->metadata, 'method', 'n/a') }} {{ data_get($audit->metadata, 'ip_address', '') }}</td>
                            <td>{{ $audit->created_at?->format('M d, Y g:i A') }}</td>
                            <td><a href="{{ route('admin.audits.show', $audit) }}" class="link link-primary">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-base-content/50">No audit records matched the current filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $audits->links() }}</div>
        </div>
    </div>
@endsection
