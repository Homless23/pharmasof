<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Audit Logs Report</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; margin: 0; padding: 0; }
        .header { text-align: center; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #000; }
        .header h1 { margin: 0; font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
        th { background-color: #f4f4f4; font-weight: bold; }
        .meta { margin-top: 20px; font-size: 9px; color: #555; border-top: 1px solid #ddd; padding-top: 5px; }
        .json-box { font-family: monospace; font-size: 9px; word-wrap: break-word; white-space: pre-wrap; margin: 4px 0; padding: 4px; background: #f9f9f9; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Pharmasoft - Compliance Access Audit</h1>
        <div>Generated: {{ $generatedAt }}</div>
        @if(array_filter($filters))
            <div style="margin-top: 5px;">
                <strong>Applied Filters:</strong>
                @foreach(array_filter($filters) as $k => $v)
                    <span style="margin-right:10px;">{{ ucfirst($k) }}: {{ $v }}</span>
                @endforeach
            </div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 120px;">Timestamp / Event</th>
                <th style="width: 100px;">User & IP</th>
                <th style="width: 120px;">Target</th>
                <th>Details & Payload Diffs</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                <tr>
                    <td>
                        {{ $row['time'] }}<br>
                        <strong>{{ strtoupper($row['event']) }}</strong>
                    </td>
                    <td>
                        {{ $row['user'] }}<br>
                        <span style="color:#666;">{{ $row['ip_address'] }}</span>
                    </td>
                    <td>{{ $row['target'] }}</td>
                    <td>
                        <div style="font-weight: bold; margin-bottom: 4px;">{{ $row['summary'] }}</div>
                        @if($row['old_values'] !== '[]')
                            <div class="json-box"><strong>Before:</strong> {{ $row['old_values'] }}</div>
                        @endif
                        @if($row['new_values'] !== '[]')
                            <div class="json-box"><strong>After:</strong> {{ $row['new_values'] }}</div>
                        @endif
                    </td>
                </tr>
            @endforeach
            @if(count($rows) === 0)
                <tr><td colspan="4" style="text-align: center; padding: 20px;">No audit records found matching criteria.</td></tr>
            @endif
        </tbody>
    </table>

    <div class="meta">
        <div><strong>Chain of Custody Verifier:</strong></div>
        <div>Total Rows: {{ count($rows) }}</div>
        <div>SHA-256 Checksum: {{ $checksum }}</div>
        <div style="font-style: italic; margin-top: 5px;">This document satisfies HIPAA/GDPR unalterable access log compliance requirements. Do not alter digitally.</div>
    </div>
</body>
</html>
