@extends('layouts.admin')

@section('page-title', 'Audit Detail')

@section('content')
    <div class="space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-3xl font-bold text-base-content">{{ $audit->event }}</h2>
                <p class="mt-1 text-base-content/60">{{ class_basename((string) $audit->auditable_type) }} #{{ $audit->auditable_id ?? 'n/a' }} by {{ $audit->user?->email ?? 'system' }}</p>
            </div>
            <a href="{{ route('admin.audits.index', request()->query()) }}" class="btn btn-outline btn-sm">Back to logs</a>
        </div>

        <div class="grid gap-4 md:grid-cols-4">
            <div class="card border border-base-300 bg-base-100"><div class="card-body p-4"><p class="text-xs uppercase text-base-content/50">Event</p><p class="font-bold">{{ $audit->event }}</p></div></div>
            <div class="card border border-base-300 bg-base-100"><div class="card-body p-4"><p class="text-xs uppercase text-base-content/50">User</p><p class="font-bold">{{ $audit->user?->email ?? 'system' }}</p></div></div>
            <div class="card border border-base-300 bg-base-100"><div class="card-body p-4"><p class="text-xs uppercase text-base-content/50">IP</p><p class="font-bold">{{ $audit->ip_address ?? 'n/a' }}</p></div></div>
            <div class="card border border-base-300 bg-base-100"><div class="card-body p-4"><p class="text-xs uppercase text-base-content/50">Checksum</p><p class="font-mono text-sm break-all">{{ $audit->checksum }}</p></div></div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card border border-base-300 bg-base-100">
                <div class="card-body">
                    <h3 class="text-lg font-semibold">Value Diff</h3>
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead>
                                <tr><th>Field</th><th>Old</th><th>New</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($diffRows as $row)
                                    <tr>
                                        <td class="font-medium">{{ $row['field'] }}</td>
                                        <td><pre class="whitespace-pre-wrap text-xs">{{ $row['old'] }}</pre></td>
                                        <td><pre class="whitespace-pre-wrap text-xs">{{ $row['new'] }}</pre></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-base-content/50">No value changes stored for this audit event.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card border border-base-300 bg-base-100">
                <div class="card-body">
                    <h3 class="text-lg font-semibold">Metadata</h3>
                    <pre class="rounded-box bg-base-200 p-4 text-sm whitespace-pre-wrap">{{ json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
            </div>
        </div>
    </div>
@endsection
