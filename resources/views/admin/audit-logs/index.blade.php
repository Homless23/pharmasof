@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--audit"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-shield-alert&quot;><path d=&quot;M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2-1 4-3 6-3s4 2 6 3a1 1 0 0 1 1 1z&quot;/><line x1=&quot;12&quot; y1=&quot;8&quot; x2=&quot;12&quot; y2=&quot;12&quot;/><line x1=&quot;12&quot; y1=&quot;16&quot; x2=&quot;12.01&quot; y2=&quot;16&quot;/></svg>'"
    title="Security & Audit Logs"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>' . e($rows->total() . ' events') . '</span>'"
>
    <x-slot:actions>
        <a href="{{ route('admin.audit-logs.export-csv', request()->query()) }}" class="btn btn-soft">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-download" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>' !!} CSV
        </a>
        <a href="{{ route('admin.audit-logs.export-pdf', request()->query()) }}" class="btn btn-primary" target="_blank">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-text" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/></svg>' !!} PDF Report
        </a>
    </x-slot:actions>
</x-page-hero>

<x-filter-bar class="stagger">
    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="filter-form">
        <div class="field">
            <label>User</label>
            <select name="user_id">
                <option value="">All Users</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" {{ (string)$filters['user_id'] === (string)$u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label>Event Type</label>
            <select name="event">
                <option value="">All Events</option>
                <option value="created" {{ $filters['event'] === 'created' ? 'selected' : '' }}>Created</option>
                <option value="updated" {{ $filters['event'] === 'updated' ? 'selected' : '' }}>Updated</option>
                <option value="deleted" {{ $filters['event'] === 'deleted' ? 'selected' : '' }}>Deleted</option>
                <option value="login" {{ $filters['event'] === 'login' ? 'selected' : '' }}>Login</option>
                <option value="void" {{ $filters['event'] === 'void' ? 'selected' : '' }}>Voided</option>
                <option value="switch" {{ $filters['event'] === 'switch' ? 'selected' : '' }}>Context Switch</option>
                <option value="replay" {{ $filters['event'] === 'replay' ? 'selected' : '' }}>Offline Replay</option>
            </select>
        </div>
        <div class="field">
            <label>Target Table</label>
            <input type="text" name="table_name" value="{{ $filters['table_name'] }}" placeholder="sales, medicines...">
        </div>
        <div class="field">
            <label>From Date</label>
            <input type="date" name="from" value="{{ $filters['from'] }}">
        </div>
        <div class="field">
            <label>To Date</label>
            <input type="date" name="to" value="{{ $filters['to'] }}">
        </div>
        <div class="flex-row-between" style="gap: 8px;">
            <button type="submit" class="btn btn-soft">Filter</button>
            <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-ghost" style="padding: 10px 16px;">Reset</a>
        </div>
    </form>
</x-filter-bar>

<div class="card table-wrap stagger" style="margin-bottom: 24px;">
    <table class="table table-animated">
        <thead>
            <tr>
                <th>Timestamp</th>
                <th>User / IP</th>
                <th>Action</th>
                <th>Target Resource</th>
                <th>Summary</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td style="white-space: nowrap;">
                        <div style="font-weight: 600;">{{ $row->created_at->format('M d, Y') }}</div>
                        <div style="font-size: 12px; color: var(--clr-text-muted);">{{ $row->created_at->format('H:i:s') }}</div>
                    </td>
                    <td>
                        <div style="font-weight: 500;">{{ $row->user?->name ?? 'System Process' }}</div>
                        <div style="font-size: 12px; color: var(--clr-text-muted); font-family: monospace;">{{ $row->ip_address }}</div>
                    </td>
                    <td>
                        @if($row->event === 'created') <span class="pill pill-active">CRE</span>
                        @elseif($row->event === 'updated') <span class="pill pill-info">UPD</span>
                        @elseif($row->event === 'deleted' || $row->event === 'void') <span class="pill pill-warn">DEL</span>
                        @else <span class="pill">{{ strtoupper(substr($row->event, 0, 3)) }}</span>
                        @endif
                        <div style="font-size: 11px; margin-top: 4px; color: var(--clr-text-soft);">{{ $row->event }}</div>
                    </td>
                    <td>
                        @if($row->table_name)
                            <div style="font-family: monospace; font-size: 13px;">{{ $row->table_name }}</div>
                            <div style="font-size: 12px; color: var(--clr-text-muted);">ID: {{ $row->record_id }}</div>
                        @else
                            - 
                        @endif
                    </td>
                    <td>
                        <div>{{ $row->summary }}</div>
                        @if(!empty($row->old_values) || !empty($row->new_values))
                        <details style="margin-top: 8px;">
                            <summary style="font-size: 12px; cursor: pointer; color: var(--clr-brand); font-weight: 500;">View JSON Diff</summary>
                            <div style="display: flex; gap: 12px; margin-top: 8px;">
                                @if(!empty($row->old_values))
                                <div style="flex:1; background: #fef2f2; border: 1px solid #fca5a5; padding: 8px; border-radius: 4px; font-family: monospace; font-size: 11px; white-space: pre-wrap; overflow-x: auto;">
                                    <strong>Before:</strong><br>{{ json_encode($row->old_values, JSON_PRETTY_PRINT) }}
                                </div>
                                @endif
                                @if(!empty($row->new_values))
                                <div style="flex:1; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 8px; border-radius: 4px; font-family: monospace; font-size: 11px; white-space: pre-wrap; overflow-x: auto;">
                                    <strong>After:</strong><br>{{ json_encode($row->new_values, JSON_PRETTY_PRINT) }}
                                </div>
                                @endif
                            </div>
                        </details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">
                    <x-empty-state
                        :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-shield-alert empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><path d=&quot;M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2-1 4-3 6-3s4 2 6 3a1 1 0 0 1 1 1z&quot;/><line x1=&quot;12&quot; y1=&quot;8&quot; x2=&quot;12&quot; y2=&quot;12&quot;/><line x1=&quot;12&quot; y1=&quot;16&quot; x2=&quot;12.01&quot; y2=&quot;16&quot;/></svg>'"
                        message="No Audit Logs Found"
                    />
                </td></tr>
            @endforelse
        </tbody>
    </table>
    
    <div style="padding: 16px; border-top: 1px solid var(--clr-border);">
        {{ $rows->links() }}
    </div>
</div>
@endsection
