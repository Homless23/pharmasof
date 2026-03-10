@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--queue"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot;><path d=&quot;M16 3h5v5&quot;/><path d=&quot;M8 3H3v5&quot;/><path d=&quot;M21 14v7h-7&quot;/><path d=&quot;M3 14v7h7&quot;/><path d=&quot;m21 3-7 7&quot;/><path d=&quot;m3 3 7 7&quot;/><path d=&quot;m14 14 7 7&quot;/><path d=&quot;m10 14-7 7&quot;/></svg>'"
    title="POS Queue"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>Resilience and replay console</span>'"
>
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.pos-queue.replay-all') }}">
            @csrf
            <button class="btn btn-primary" type="submit">Replay All Pending/Failed</button>
        </form>
    </x-slot:actions>
</x-page-hero>

<div class="card table-wrap">
    <table class="table table-animated">
        <thead>
            <tr>
                <th>ID</th>
                <th>Status</th>
                <th>Attempts</th>
                <th>Queued At</th>
                <th>Processed At</th>
                <th>Sale</th>
                <th>Error</th>
                <th style="text-align: right;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td><strong>#{{ $row->id }}</strong></td>
                    <td>
                        @if ($row->status === 'processed')
                            <span class="pill pill-active">Processed</span>
                        @elseif ($row->status === 'failed')
                            <span class="pill" style="color: var(--clr-red);">Failed</span>
                        @else
                            <span class="pill">{{ ucfirst($row->status) }}</span>
                        @endif
                    </td>
                    <td>{{ $row->attempts }}</td>
                    <td>{{ $row->created_at }}</td>
                    <td>{{ $row->processed_at ?? '-' }}</td>
                    <td>{{ $row->sale?->sale_number ?? '-' }}</td>
                    <td style="max-width: 280px; white-space: normal;">{{ $row->error_message ?: '-' }}</td>
                    <td style="text-align: right;">
                        @if (in_array($row->status, ['pending', 'failed'], true))
                            <form method="POST" action="{{ route('admin.pos-queue.replay-one', $row) }}">
                                @csrf
                                <button class="btn btn-soft" type="submit" style="min-height: 34px; padding: 4px 12px;">Replay</button>
                            </form>
                        @else
                            <span style="color: var(--clr-text-muted);">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <x-empty-state
                            message="No queue entries"
                            hint="POS queue is clean and fully processed."
                        />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
