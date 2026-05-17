@extends('layouts.admin')

@section('page-title', 'Data Management')
@section('breadcrumb', 'Admin › Data Management')

@section('content')
    <style>
        [x-cloak] { display: none !important; }
    </style>

    @php
        $formatBytes = function (?int $bytes): string {
            if ($bytes === null) {
                return 'Unavailable';
            }

            if ($bytes < 1024) {
                return $bytes . ' B';
            }

            $units = ['KB', 'MB', 'GB', 'TB'];
            $value = $bytes;
            $unitIndex = -1;

            while ($value >= 1024 && $unitIndex < count($units) - 1) {
                $value /= 1024;
                $unitIndex++;
            }

            return number_format($value, 2) . ' ' . $units[$unitIndex];
        };

        $statusBadgeClass = function (?string $value): string {
            return match ($value) {
                'completed' => 'badge-success',
                'failed' => 'badge-error',
                'processing', 'pending' => 'badge-warning',
                default => 'badge-ghost',
            };
        };
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-base-content">
                Data <span class="text-primary">Management</span>
            </h2>
            <p class="text-sm text-base-content/50 mt-0.5">
                Imports, exports, backups, audits, API usage, and system health.
            </p>
        </div>
        <div class="flex gap-2 flex-shrink-0">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline btn-sm gap-1.5">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 7a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1V7zM13 7a1 1 0 011-1h6a1 1 0 011 1v3a1 1 0 01-1 1h-6a1 1 0 01-1-1V7zM13 15a1 1 0 011-1h6a1 1 0 011 1v2a1 1 0 01-1 1h-6a1 1 0 01-1-1v-2zM3 17a1 1 0 011-1h6a1 1 0 011 1v1a1 1 0 01-1 1H4a1 1 0 01-1-1v-1z" />
                </svg>
                Business Dashboard
            </a>
            <form method="POST" action="{{ route('admin.backups.run') }}">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm gap-1.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M7 10l5 5 5-5M12 15V3" />
                    </svg>
                    Run Backup Now
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <x-admin.stat-card label="Import Success Rate" value="{{ $importStatusSummary['success_rate'] }}%"
            sub-label="{{ $importStatusSummary['processing'] }} queued or processing" accent-color="bg-emerald-500"
            label-class="text-[11px] font-bold uppercase tracking-[0.18em] text-emerald-600"
            sub-label-class="text-xs text-base-content/60 mt-1">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3 3m0 0l-3-3m3 3V8" />
            </svg>
        </x-admin.stat-card>

        <x-admin.stat-card label="Export Success Rate" value="{{ $exportStatusSummary['success_rate'] }}%"
            sub-label="{{ $exportStatusSummary['processing'] }} queued or processing" accent-color="bg-sky-500"
            label-class="text-[11px] font-bold uppercase tracking-[0.18em] text-sky-600"
            sub-label-class="text-xs text-base-content/60 mt-1">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M12 8v8m0 0l3-3m-3 3l-3-3" />
            </svg>
        </x-admin.stat-card>

        <x-admin.stat-card label="Rate Limit Hits" value="{{ number_format($apiUsageSummary['total_rate_limit_hits']) }}"
            sub-label="{{ number_format($apiUsageSummary['tracked_endpoints']) }} tracked endpoints" accent-color="bg-amber-500"
            label-class="text-[11px] font-bold uppercase tracking-[0.18em] text-amber-600"
            sub-label-class="text-xs text-base-content/60 mt-1">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </x-admin.stat-card>

        <x-admin.stat-card label="Failed Jobs" value="{{ number_format($systemHealthSummary['failed_job_count']) }}"
            sub-label="{{ number_format($systemHealthSummary['queue_backlog']) }} queued jobs pending" accent-color="bg-rose-500"
            label-class="text-[11px] font-bold uppercase tracking-[0.18em] text-rose-600"
            sub-label-class="text-xs text-base-content/60 mt-1">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-14 w-14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                    d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM4.93 19h14.14c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.198 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </x-admin.stat-card>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mb-6">
        <div class="card border-t-4 border-t-primary border-x border-b border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-primary/80">Latest Backup</p>
                <div class="flex items-start justify-between gap-3">
                    <h3 class="text-xl font-extrabold text-primary leading-tight">
                    {{ $latestBackupRun?->backup_type ? ucfirst(str_replace('_', ' ', $latestBackupRun->backup_type)) : 'No backup runs yet' }}
                    </h3>
                    <span class="badge {{ $statusBadgeClass($latestBackupRun?->status?->value) }}">
                        {{ $latestBackupRun?->status?->value ?? 'n/a' }}
                    </span>
                </div>
                <p class="text-sm text-base-content/60">
                    Stored on <span class="font-semibold text-base-content/80">{{ $latestBackupRun?->storage_disk ?? 'n/a' }}</span>
                </p>
                <p class="text-sm text-base-content/60">
                    Size: <span class="font-semibold text-base-content/80">{{ $formatBytes($latestBackupRun?->archive_size_bytes) }}</span>
                </p>
                <p class="text-sm text-base-content/60 break-all">
                    Archive: <span class="text-base-content/80">{{ $latestBackupRun?->archive_path ?? 'n/a' }}</span>
                </p>
            </div>
        </div>

        <div class="card border-t-4 border-t-success border-x border-b border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-success/80">Last Successful Backup</p>
                <div class="flex items-start justify-between gap-3">
                    <h3 class="text-xl font-extrabold text-success leading-tight">
                    {{ $latestSuccessfulBackup?->finished_at?->format('F j, Y g:i A') ?? 'No successful backup yet' }}
                    </h3>
                    <span class="badge badge-success">healthy</span>
                </div>
                <p class="text-sm text-base-content/60">
                    Type: <span class="font-semibold text-base-content/80">{{ $latestSuccessfulBackup?->backup_type ? ucfirst(str_replace('_', ' ', $latestSuccessfulBackup->backup_type)) : 'n/a' }}</span>
                </p>
                <p class="text-sm text-base-content/60">
                    Size: <span class="font-semibold text-base-content/80">{{ $formatBytes($latestSuccessfulBackup?->archive_size_bytes) }}</span>
                </p>
                <p class="text-sm text-base-content/60">
                    Stored on: <span class="font-semibold text-base-content/80">{{ $latestSuccessfulBackup?->storage_disk ?? 'n/a' }}</span>
                </p>
            </div>
        </div>

        <div class="card border-t-4 border-t-warning border-x border-b border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-warning/80">Latest Monitor Result</p>
                <div class="flex items-start justify-between gap-3">
                    <h3 class="text-xl font-extrabold text-warning leading-tight">
                    {{ $latestMonitorRun?->finished_at?->format('F j, Y g:i A') ?? 'No monitor run yet' }}
                    </h3>
                    <span class="badge {{ $statusBadgeClass($latestMonitorRun?->health_status) }}">
                        {{ $latestMonitorRun?->health_status ?? 'n/a' }}
                    </span>
                </div>
                <p class="text-sm text-base-content/60">
                    Verification:
                    <span class="badge {{ $statusBadgeClass($latestMonitorRun?->verification_status) }}">{{ $latestMonitorRun?->verification_status ?? 'n/a' }}</span>
                </p>
                <p class="text-sm text-base-content/60">
                    Health:
                    <span class="badge {{ $statusBadgeClass($latestMonitorRun?->health_status) }}">{{ $latestMonitorRun?->health_status ?? 'n/a' }}</span>
                </p>
                <p class="text-sm text-base-content/60">
                    Failure: <span class="{{ $latestMonitorRun?->failure_message ? 'text-error font-medium' : 'text-success font-medium' }}">{{ $latestMonitorRun?->failure_message ?? 'None' }}</span>
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
        <div>
            <div class="flex items-end justify-between mb-3">
                <div>
                    <h3 class="text-lg font-bold text-base-content">Import Status</h3>
                    <p class="text-xs text-base-content/40">Recent user and book import activity.</p>
                </div>
                <div class="text-xs text-base-content/50">
                    {{ $importStatusSummary['completed'] }} completed / {{ $importStatusSummary['failed'] }} failed
                </div>
            </div>

            <div class="bg-base-100 border border-base-300 overflow-x-auto">
                <table class="table table-sm w-full">
                    <thead>
                        <tr class="bg-base-200 border-b border-base-300">
                            <th>File</th>
                            <th>Status</th>
                            <th>Rows</th>
                            <th>Started</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentImportLogs as $log)
                            <tr class="border-b border-base-200">
                                <td>
                                    <p class="font-medium">{{ $log->filename }}</p>
                                    <p class="text-xs text-base-content/50">{{ strtoupper($log->file_format) }}</p>
                                </td>
                                <td><span class="badge">{{ $log->status->value }}</span></td>
                                <td>{{ number_format($log->processed_rows ?? 0) }} / {{ number_format($log->total_rows ?? 0) }}</td>
                                <td>{{ $log->started_at?->format('M d, Y g:i A') ?? 'n/a' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-base-content/50">No import activity yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <div class="flex items-end justify-between mb-3">
                <div>
                    <h3 class="text-lg font-bold text-base-content">Export Status</h3>
                    <p class="text-xs text-base-content/40">Recent export jobs across books, orders, reports, and users.</p>
                </div>
                <div class="text-xs text-base-content/50">
                    {{ $exportStatusSummary['completed'] }} completed / {{ $exportStatusSummary['failed'] }} failed
                </div>
            </div>

            <div class="bg-base-100 border border-base-300 overflow-x-auto">
                <table class="table table-sm w-full">
                    <thead>
                        <tr class="bg-base-200 border-b border-base-300">
                            <th>Type</th>
                            <th>Status</th>
                            <th>Records</th>
                            <th>Queued</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentExportLogs as $log)
                            <tr class="border-b border-base-200">
                                <td>
                                    <p class="font-medium">{{ str_replace('_', ' ', ucfirst($log->export_type)) }}</p>
                                    <p class="text-xs text-base-content/50">{{ strtoupper($log->file_format) }}</p>
                                </td>
                                <td><span class="badge">{{ $log->status->value }}</span></td>
                                <td>{{ number_format($log->record_count ?? 0) }}</td>
                                <td>{{ $log->queued_at?->format('M d, Y g:i A') ?? 'n/a' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-base-content/50">No export activity yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
        <div>
            <div class="flex items-end justify-between mb-3">
                <div>
                    <h3 class="text-lg font-bold text-base-content">Audit Log Summary</h3>
                    <p class="text-xs text-base-content/40">
                        {{ number_format($criticalAuditCount) }} critical delete/restore events recorded.
                    </p>
                </div>
            </div>

            <div class="bg-base-100 border border-base-300 overflow-x-auto">
                <table class="table table-sm w-full">
                    <thead>
                        <tr class="bg-base-200 border-b border-base-300">
                            <th>Event</th>
                            <th>Target</th>
                            <th>User</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAuditEvents as $audit)
                            <tr class="border-b border-base-200">
                                <td><span class="badge">{{ $audit->event }}</span></td>
                                <td>{{ class_basename($audit->auditable_type) }} #{{ $audit->auditable_id }}</td>
                                <td>{{ $audit->user_id ?? 'system' }}</td>
                                <td>{{ $audit->created_at?->format('M d, Y g:i A') ?? 'n/a' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-base-content/50">No audit events recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <div class="flex items-end justify-between mb-3">
                <div>
                    <h3 class="text-lg font-bold text-base-content">API Usage Statistics</h3>
                    <p class="text-xs text-base-content/40">
                        {{ number_format($apiUsageSummary['total_hits']) }} tracked hits with {{ number_format($apiUsageSummary['total_rate_limit_hits']) }} rate-limit hits.
                    </p>
                </div>
            </div>

            <div class="bg-base-100 border border-base-300 overflow-x-auto">
                <table class="table table-sm w-full">
                    <thead>
                        <tr class="bg-base-200 border-b border-base-300">
                            <th>Endpoint</th>
                            <th>Total Hits</th>
                            <th>Rate-Limit Hits</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($apiUsageSummary['endpoint_breakdown'] as $endpoint)
                            <tr class="border-b border-base-200">
                                <td>{{ $endpoint->endpoint ?? 'Unspecified endpoint' }}</td>
                                <td>{{ number_format($endpoint->total_hits) }}</td>
                                <td>{{ number_format($endpoint->throttled_hits) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-base-content/50">No tracked API usage yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <div>
            <div class="flex items-end justify-between mb-3">
                <div>
                    <h3 class="text-lg font-bold text-base-content">System Health</h3>
                    <p class="text-xs text-base-content/40">Current database, storage, and queue health snapshot.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body">
                        <p class="text-xs font-semibold uppercase tracking-widest text-base-content/40">Database Size</p>
                        <h4 class="text-xl font-bold">{{ $formatBytes($systemHealthSummary['database_size_bytes']) }}</h4>
                    </div>
                </div>
                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body">
                        <p class="text-xs font-semibold uppercase tracking-widest text-base-content/40">Storage Usage</p>
                        <h4 class="text-xl font-bold">{{ $formatBytes($systemHealthSummary['storage_usage_bytes']) }}</h4>
                    </div>
                </div>
                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body">
                        <p class="text-xs font-semibold uppercase tracking-widest text-base-content/40">Queue Backlog</p>
                        <h4 class="text-xl font-bold">{{ number_format($systemHealthSummary['queue_backlog']) }}</h4>
                    </div>
                </div>
                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body">
                        <p class="text-xs font-semibold uppercase tracking-widest text-base-content/40">Failed Jobs</p>
                        <h4 class="text-xl font-bold">{{ number_format($systemHealthSummary['failed_job_count']) }}</h4>
                    </div>
                </div>
            </div>
        </div>

        <div x-data="{ selectedTask: null }" class="relative">
            <div class="flex items-end justify-between mb-3">
                <div>
                    <h3 class="text-lg font-bold text-base-content">Recent Failed Maintenance Tasks</h3>
                    <p class="text-xs text-base-content/40">Latest scheduler, archive, and backup failures.</p>
                </div>
            </div>

            <div class="bg-base-100 border border-base-300 overflow-x-auto">
                <table class="table table-sm w-full">
                    <thead>
                        <tr class="bg-base-200 border-b border-base-300">
                            <th>Task</th>
                            <th>Command</th>
                            <th>Finished</th>
                            <th>Error</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentFailedMaintenanceTasks as $failedTask)
                            @php
                                $taskPayload = json_encode([
                                    'task_key' => $failedTask->task_key,
                                    'command_name' => $failedTask->command_name,
                                    'status' => $failedTask->status?->value,
                                    'exit_code' => $failedTask->exit_code,
                                    'duration_ms' => $failedTask->duration_ms,
                                    'message' => $failedTask->message,
                                    'error_summary' => $failedTask->error_summary,
                                    'run_context' => $failedTask->run_context,
                                    'status_payload' => $failedTask->status_payload,
                                    'started_at' => $failedTask->started_at?->format('M d, Y g:i A'),
                                    'finished_at' => $failedTask->finished_at?->format('M d, Y g:i A'),
                                ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
                            @endphp
                            <tr class="border-b border-base-200 cursor-pointer hover:bg-base-200/70 transition-colors"
                                data-task="{{ $taskPayload }}"
                                @click="selectedTask = JSON.parse($el.dataset.task)">
                                <td>{{ $failedTask->task_key }}</td>
                                <td>{{ $failedTask->command_name }}</td>
                                <td>{{ $failedTask->finished_at?->format('M d, Y g:i A') ?? 'n/a' }}</td>
                                <td class="text-error">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="truncate max-w-[16rem] block">{{ $failedTask->error_summary }}</span>
                                        <span class="inline-flex items-center border border-orange-300 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-orange-600 whitespace-nowrap">
                                            View details
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-base-content/50">No recent failed maintenance tasks.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div
                x-cloak
                x-show="selectedTask"
                x-transition.opacity
                class="fixed inset-0 z-40 bg-black/40"
                @click="selectedTask = null"
            ></div>

            <aside
                x-cloak
                x-show="selectedTask"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="fixed inset-y-0 right-0 z-50 w-full max-w-2xl overflow-y-auto border-l border-base-300 bg-base-100 shadow-2xl"
            >
                <div class="sticky top-0 flex items-start justify-between gap-4 border-b border-base-300 bg-base-100 px-6 py-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-error/80">Failure Details</p>
                        <h3 class="text-xl font-extrabold text-base-content" x-text="selectedTask?.task_key"></h3>
                        <p class="text-sm text-base-content/50 mt-1" x-text="selectedTask?.command_name"></p>
                    </div>
                    <button type="button" class="btn btn-ghost btn-sm btn-square" @click="selectedTask = null">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-6 p-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="card border border-base-300 bg-base-100">
                            <div class="card-body p-4">
                                <p class="text-xs font-semibold uppercase tracking-widest text-base-content/40">Status</p>
                                <p class="mt-1"><span class="badge badge-error" x-text="selectedTask?.status ?? 'failed'"></span></p>
                            </div>
                        </div>
                        <div class="card border border-base-300 bg-base-100">
                            <div class="card-body p-4">
                                <p class="text-xs font-semibold uppercase tracking-widest text-base-content/40">Exit Code</p>
                                <p class="mt-1 text-lg font-bold text-base-content" x-text="selectedTask?.exit_code ?? 'n/a'"></p>
                            </div>
                        </div>
                        <div class="card border border-base-300 bg-base-100">
                            <div class="card-body p-4">
                                <p class="text-xs font-semibold uppercase tracking-widest text-base-content/40">Started</p>
                                <p class="mt-1 text-sm text-base-content/80" x-text="selectedTask?.started_at ?? 'n/a'"></p>
                            </div>
                        </div>
                        <div class="card border border-base-300 bg-base-100">
                            <div class="card-body p-4">
                                <p class="text-xs font-semibold uppercase tracking-widest text-base-content/40">Finished</p>
                                <p class="mt-1 text-sm text-base-content/80" x-text="selectedTask?.finished_at ?? 'n/a'"></p>
                            </div>
                        </div>
                        <div class="card border border-base-300 bg-base-100 sm:col-span-2">
                            <div class="card-body p-4">
                                <p class="text-xs font-semibold uppercase tracking-widest text-base-content/40">Duration</p>
                                <p class="mt-1 text-sm text-base-content/80">
                                    <span x-text="selectedTask?.duration_ms !== null && selectedTask?.duration_ms !== undefined ? `${selectedTask.duration_ms} ms` : 'n/a'"></span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-sm font-bold uppercase tracking-wide text-error mb-2">Error Summary</h4>
                        <div class="rounded-box border border-error/30 bg-error/5 p-4">
                            <pre class="text-sm text-error whitespace-pre-wrap break-words font-mono" x-text="selectedTask?.error_summary ?? 'No error summary available.'"></pre>
                        </div>
                    </div>

                    <div x-show="selectedTask?.message" x-cloak>
                        <h4 class="text-sm font-bold uppercase tracking-wide text-base-content mb-2">Task Message</h4>
                        <div class="rounded-box border border-base-300 bg-base-200/50 p-4">
                            <pre class="text-sm text-base-content whitespace-pre-wrap break-words font-mono" x-text="selectedTask?.message"></pre>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-sm font-bold uppercase tracking-wide text-base-content mb-2">Run Context</h4>
                        <div class="rounded-box border border-base-300 bg-base-200/50 p-4">
                            <pre class="text-sm text-base-content whitespace-pre-wrap break-words font-mono" x-text="JSON.stringify(selectedTask?.run_context ?? {}, null, 2)"></pre>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-sm font-bold uppercase tracking-wide text-base-content mb-2">Status Payload</h4>
                        <div class="rounded-box border border-base-300 bg-base-200/50 p-4">
                            <pre class="text-sm text-base-content whitespace-pre-wrap break-words font-mono" x-text="JSON.stringify(selectedTask?.status_payload ?? {}, null, 2)"></pre>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
