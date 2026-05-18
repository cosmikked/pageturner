<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Audit Trail Export</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #ccc; padding: 6px; vertical-align: top; word-break: break-word; overflow-wrap: anywhere; }
        th { background: #f3f4f6; text-align: left; }
        .metadata {
            white-space: pre-wrap;
            word-break: break-word;
            overflow-wrap: anywhere;
            font-size: 9px;
            line-height: 1.35;
        }
        .id-cell {
            font-size: 8px;
        }
    </style>
</head>
<body>
    <h1>Audit Trail Export</h1>
    <p>Generated {{ $generatedAt->format('Y-m-d H:i:s') }}</p>
    <table>
        <colgroup>
            <col style="width: 16%;">
            <col style="width: 14%;">
            <col style="width: 14%;">
            <col style="width: 16%;">
            <col style="width: 28%;">
            <col style="width: 12%;">
        </colgroup>
        <thead>
            <tr>
                <th>ID</th>
                <th>Event</th>
                <th>User</th>
                <th>Target</th>
                <th>Metadata</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td class="id-cell">{{ $row['id'] }}</td>
                    <td>{{ $row['event'] }}</td>
                    <td>{{ $row['user'] }}</td>
                    <td>{{ $row['auditable_type'] }} #{{ $row['auditable_id'] }}</td>
                    <td class="metadata">{{ json_encode(json_decode($row['metadata'], true) ?? $row['metadata'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</td>
                    <td>{{ $row['created_at'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
