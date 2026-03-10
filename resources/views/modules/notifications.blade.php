@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--notifications"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-bell&quot;><path d=&quot;M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9&quot;/><path d=&quot;M10.3 21a1.94 1.94 0 0 0 3.4 0&quot;/></svg>'"
    title="Internal Notifications"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>'.$rows->where('is_read', false)->count().' unread</span>'"
>
    <x-slot:actions>
        <button class="btn btn-primary" type="button" data-modal-open="modal-add-notification" aria-controls="modal-add-notification" aria-expanded="false">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-bell-plus" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M15 8h6"/><path d="M18 5v6"/><path d="M20.002 14.464a9 9 0 0 0 .738.863A1 1 0 0 1 20 17H4a1 1 0 0 1-.74-1.673C4.59 13.956 6 12.499 6 8a6 6 0 0 1 8.75-5.332"/></svg>' !!} Post Bulletin
        </button>
    </x-slot:actions>
</x-page-hero>

<div class="card table-wrap stagger" style="max-width: 900px; margin-bottom: 24px;">
    <table class="table table-animated">
        <thead>
            <tr>
                <th style="width: 140px;">Received</th>
                <th>Notification</th>
                <th style="width: 120px;">Severity</th>
                <th style="width: 100px; text-align: center;">Status</th>
                <th style="width: 120px; text-align: right;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr style="{{ $row->is_read ? 'opacity: 0.6; background-color: var(--clr-bg);' : '' }}">
                    <td>
                        <div style="font-weight: {{ $row->is_read ? '400' : '600' }};">{{ $row->created_at->format('d M g:i A') }}</div>
                        <div style="font-size: 11px; color: var(--clr-text-muted);">From: {{ $row->creator?->name ?? 'System' }}</div>
                    </td>
                    <td>
                        <div style="font-weight: 500; margin-bottom: 4px;">{{ $row->title }}</div>
                        <div style="font-size: 13px; color: var(--clr-text-soft);">{{ $row->message }}</div>
                    </td>
                    <td>
                        @if($row->severity === 'critical') <span class="pill pill-warn" style="background:#fee2e2; color:#b91c1c;">Critical</span>
                        @elseif($row->severity === 'warning') <span class="pill pill-warn">Warning</span>
                        @else <span class="pill pill-info">Info</span>
                        @endif
                    </td>
                    <td style="text-align: center;">
                        @if($row->is_read)
                            <div style="font-size: 12px; color: var(--clr-text-muted);">Read by {{ $row->reader?->name }}<br>{{ $row->read_at->format('M d') }}</div>
                        @else
                            <div style="width: 8px; height: 8px; border-radius: 50%; background: var(--clr-brand); margin: 0 auto;"></div>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if(!$row->is_read)
                            <form method="POST" action="{{ route('modules.notifications.read', $row->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-soft" style="padding: 4px 12px; font-size: 13px;">Clear</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">
                    <x-empty-state
                        :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-bell-off empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><path d=&quot;M10.268 21a2 2 0 0 0 3.464 0&quot;/><path d=&quot;M17 17H4a1 1 0 0 1-.74-1.673C4.59 13.956 6 12.499 6 8c0-1.2.39-2.316 1.05-3.23&quot;/><path d=&quot;M22 17a1 1 0 0 1-1.042.996&quot;/><path d=&quot;m2 2 20 20&quot;/><path d=&quot;M8.647 3.327A5.992 5.992 0 0 1 14 2c3.314 0 6 2.686 6 6v3.23&quot;/></svg>'"
                        message="Inbox Empty"
                        hint="No internal notifications found."
                    />
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div id="modal-add-notification" class="modal-overlay" hidden>
    <div class="modal">
        <form method="POST" action="{{ route('modules.notifications.store') }}">
            @csrf
            <h3 style="margin-top:0;">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-radio" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9"/><path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/><path d="M19.1 4.9C23 8.8 23 15.1 19.1 19"/></svg>' !!} Post Bulletin</h3>
            <div class="field">
                <label>Title *<input type="text" name="title" required maxlength="180"></label>
            </div>
            <div class="field">
                <label>Severity Level *</label>
                <select name="severity" required>
                    <option value="info">Info (Standard)</option>
                    <option value="warning">Warning (Important)</option>
                    <option value="critical">Critical (Action Required)</option>
                </select>
            </div>
            <div class="field"><label>Message content *<textarea name="message" required rows="4" maxlength="3000"></textarea></label></div>
            <x-modal-footer target="modal-add-notification" confirm-label="Broadcast Output" />
        </form>
    </div>
</div>
@endsection
