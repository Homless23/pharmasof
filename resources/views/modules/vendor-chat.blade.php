@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--vendor-chat"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-message-square&quot;><path d=&quot;M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z&quot;/></svg>'"
    title="Vendor Portal / Chat Integration"
    subtitle="Communicate directly with suppliers"
>
    <x-slot:actions>
        <button class="btn btn-primary" type="button" data-modal-open="modal-add-chat" aria-controls="modal-add-chat" aria-expanded="false">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-send" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>' !!} Compose message
        </button>
    </x-slot:actions>
</x-page-hero>

<div class="pos-grid stagger">
    <section class="pos-main stack-vert">
        @forelse($rows as $msg)
            <div class="card" style="padding: 16px; border-left: 4px solid {{ $msg->direction === 'outbound' ? 'var(--clr-brand)' : 'var(--clr-orange)' }};">
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                    <div style="font-weight: 500;">
                        {{ $msg->supplier?->name ?? 'Unknown Supplier' }}
                        <span class="pill" style="margin-left: 8px;">{{ strtoupper($msg->direction) }}</span>
                    </div>
                    <div style="font-size: 12px; color: var(--clr-text-muted);">
                        {{ \Carbon\Carbon::parse($msg->sent_at)->format('d M, Y H:i:s') }}
                    </div>
                </div>
                @if($msg->subject)
                    <div style="font-weight: 600; margin-bottom: 4px; color: var(--clr-text-soft);">Subject: {{ $msg->subject }}</div>
                @endif
                <div style="font-size: 14px; line-height: 1.5; white-space: pre-wrap;">{{ $msg->message }}</div>
                <div style="margin-top: 12px; font-size: 11px; color: var(--clr-text-muted); text-align: right;">
                    Operator: {{ $msg->sender?->name ?? 'Automated' }}
                </div>
            </div>
        @empty
            <x-empty-state
                style="padding: 48px;"
                :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-message-square-off empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><path d=&quot;M21 15V5a2 2 0 0 0-2-2H9&quot;/><path d=&quot;m2 2 20 20&quot;/><path d=&quot;M3.6 3.6c-.4.3-.6.8-.6 1.4v16l4-4h10c.5 0 1-.2 1.4-.6&quot;/></svg>'"
                message="No Chat Logs Available"
                hint="Integrate your EDI systems or manually compose messages to distributors to log communication."
            />
        @endforelse
    </section>

    <aside class="pos-summary">
        <h3>Supplier Quicklinks</h3>
        <ul class="list-unstyled-vert">
            @foreach($suppliers->take(10) as $sup)
                <li>
                    <a href="{{ route('suppliers.ledger', $sup->id) }}" class="btn btn-soft" style="width: 100%; justify-content: flex-start; padding: 8px; font-size: 13px;">
                        {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-truck"><path d="M5 18H3c-.6 0-1-.4-1-1V7c0-.6.4-1 1-1h10c.6 0 1 .4 1 1v11"/><path d="M14 9h4l4 4v5c0 .6-.4 1-1 1h-2"/><circle cx="7" cy="18" r="2"/><path d="M15 18H9"/><circle cx="17" cy="18" r="2"/></svg>' !!} {{ $sup->name }}
                    </a>
                </li>
            @endforeach
        </ul>
        <a href="{{ route('suppliers.index') }}" style="display: block; margin-top: 12px; font-size: 13px; color: var(--clr-brand);">View all directory &rarr;</a>
    </aside>
</div>

<div id="modal-add-chat" class="modal-overlay" hidden>
    <div class="modal">
        <form method="POST" action="{{ route('modules.vendor-chat.store') }}">
            @csrf
            <h3 style="margin-top:0;">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-mail" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>' !!} Send Vendor Message</h3>
            <div class="field">
                <label>Direction</label>
                <select name="direction" required>
                    <option value="outbound">Outbound (Sent to Supplier)</option>
                    <option value="inbound">Inbound (Logged from Supplier)</option>
                </select>
            </div>
            <div class="field">
                <label>Supplier *</label>
                <select name="supplier_id" required>
                    <option value="">-- Assign to --</option>
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label>Subject (Optional)<input type="text" name="subject"></label></div>
            <div class="field"><label>Payload *<textarea name="message" required rows="6" maxlength="3000"></textarea></label></div>
            <x-modal-footer target="modal-add-chat" confirm-label="Commit Sequence" />
        </form>
    </div>
</div>
@endsection
