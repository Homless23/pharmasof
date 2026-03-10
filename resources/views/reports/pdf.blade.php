<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Report {{ $type }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #333; padding: 4px; }
    </style>
</head>
<body>
    <h2>Report: {{ strtoupper($type) }}</h2>
    <p>From {{ $from }} to {{ $to }}</p>
    <table>
        <thead>
            @if (!empty($rows))
                <tr>
                    @foreach (array_keys($rows[0]) as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            @endif
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $value)
                        <td>{{ $value }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td>No rows found.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p style="margin-top: 12px;">
        Generated at: {{ $generatedAt }} | Rows: {{ count($rows) }} | Checksum (SHA-256): {{ $checksum }}
    </p>
</body>
</html>
