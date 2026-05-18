<h1>Critical Audit Alert</h1>

<p>
    Event: <strong>{{ $audit->event }}</strong><br>
    Actor: <strong>{{ $audit->user?->email ?? 'system' }}</strong><br>
    Target: <strong>{{ class_basename((string) $audit->auditable_type) }} #{{ $audit->auditable_id ?? 'n/a' }}</strong><br>
    Time: <strong>{{ $audit->created_at?->toDateTimeString() }}</strong>
</p>

<p>
    IP: {{ $audit->ip_address ?? 'n/a' }}<br>
    URL: {{ $audit->url ?? 'n/a' }}
</p>

@if ($diffRows !== [])
    <table width="100%" cellpadding="6" cellspacing="0" border="1">
        <thead>
            <tr>
                <th align="left">Field</th>
                <th align="left">Old</th>
                <th align="left">New</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($diffRows as $row)
                <tr>
                    <td>{{ $row['field'] }}</td>
                    <td>{{ $row['old'] }}</td>
                    <td>{{ $row['new'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
