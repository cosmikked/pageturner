<h1>Weekly Backup Summary</h1>

<p>Reporting Period: {{ $summary['period_label'] }}</p>

<p>Total Backup Runs: {{ $summary['total_runs'] }}</p>
<p>Successful Runs: {{ $summary['successful_runs'] }}</p>
<p>Failed Runs: {{ $summary['failed_runs'] }}</p>
<p>Healthy Runs: {{ $summary['healthy_runs'] }}</p>
<p>Unhealthy Runs: {{ $summary['unhealthy_runs'] }}</p>

<p>Latest Successful Backup:</p>
<ul>
    <li>Type: {{ $summary['latest_success']['backup_type'] ?? 'N/A' }}</li>
    <li>Disk: {{ $summary['latest_success']['storage_disk'] ?? 'N/A' }}</li>
    <li>Path: {{ $summary['latest_success']['archive_path'] ?? 'N/A' }}</li>
    <li>Finished At: {{ $summary['latest_success']['finished_at'] ?? 'N/A' }}</li>
</ul>

<p>Disk Breakdown:</p>
<ul>
    @foreach ($summary['disk_breakdown'] as $disk => $count)
        <li>{{ $disk }}: {{ $count }} run(s)</li>
    @endforeach
</ul>

@if (!empty($summary['recent_failures']))
    <p>Recent Failures:</p>
    <ul>
        @foreach ($summary['recent_failures'] as $failure)
            <li>
                {{ $failure['backup_type'] }} |
                {{ $failure['storage_disk'] }} |
                {{ $failure['finished_at'] }} |
                {{ $failure['failure_message'] }}
            </li>
        @endforeach
    </ul>
@endif
