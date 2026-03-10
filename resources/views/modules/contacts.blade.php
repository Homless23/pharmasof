@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--contacts"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-users&quot;><path d=&quot;M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2&quot;/><circle cx=&quot;9&quot; cy=&quot;7&quot; r=&quot;4&quot;/><path d=&quot;M22 21v-2a4 4 0 0 0-3-3.87&quot;/><path d=&quot;M16 3.13a4 4 0 0 1 0 7.75&quot;/></svg>'"
    title="Business Contacts"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>'.$rows->count().' contacts</span>'"
>
    <x-slot:actions>
        <button class="btn btn-primary" data-modal-open="modal-add-contact" type="button" aria-controls="modal-add-contact" aria-expanded="false">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>' !!} Add Contact
        </button>
    </x-slot:actions>
</x-page-hero>

<div class="card table-wrap stagger" style="margin-bottom: 24px;">
    <table class="table table-animated">
        <thead>
            <tr>
                <th>Name / Entity</th>
                <th>Type</th>
                <th>Contact Info</th>
                <th>Address & Notes</th>
                <th style="width: 80px;">Status</th>
                <th style="width: 80px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><strong>{{ $row->name }}</strong></td>
                    <td>
                        <span class="pill" style="text-transform: capitalize;">{{ $row->type }}</span>
                    </td>
                    <td>
                        <div>{{ $row->phone ?? '-' }}</div>
                        <div style="font-size: 12px; color: var(--clr-text-muted);">{{ $row->email ?? '-' }}</div>
                    </td>
                    <td>
                        <div style="font-size: 13px;">{{ $row->address ?? '-' }}</div>
                        @if($row->notes)
                            <div style="font-size: 12px; color: var(--clr-text-soft); font-style: italic; margin-top: 4px;">{{ $row->notes }}</div>
                        @endif
                    </td>
                    <td>
                        @if ($row->is_active)
                            <span class="pill pill-active">Active</span>
                        @else
                            <span class="pill">Inactive</span>
                        @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('modules.contacts.toggle', $row->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-soft" style="padding: 4px 8px; font-size: 12px;">Toggle</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">
                    <x-empty-state
                        :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-users empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><path d=&quot;M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2&quot;/><circle cx=&quot;9&quot; cy=&quot;7&quot; r=&quot;4&quot;/><path d=&quot;M22 21v-2a4 4 0 0 0-3-3.87&quot;/><path d=&quot;M16 3.13a4 4 0 0 1 0 7.75&quot;/></svg>'"
                        message="No Contacts Saved"
                    />
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div id="modal-add-contact" class="modal-overlay" hidden>
    <div class="modal">
        <div class="modal__header">
            <div class="modal__title">Add Business Contact</div>
            <button class="modal__close" type="button" data-modal-close data-modal-target="modal-add-contact" aria-label="Close contact modal">X</button>
        </div>
        <form method="POST" action="{{ route('modules.contacts.store') }}">
            @csrf
            <div class="field">
                <label>Contact Name *<input type="text" name="name" required></label>
            </div>
            <div class="field">
                <label>Type *</label>
                <select name="type" required>
                    <option value="doctor">Doctor / Prescriber</option>
                    <option value="supplier">Distributor / Supplier</option>
                    <option value="customer">Corporate Customer</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div style="display:flex; gap:12px;">
                <div class="field" style="flex:1;"><label>Phone<input type="text" name="phone"></label></div>
                <div class="field" style="flex:1;"><label>Email<input type="email" name="email"></label></div>
            </div>
            <div class="field"><label>Address<input type="text" name="address"></label></div>
            <div class="field"><label>Notes<input type="text" name="notes"></label></div>
            <x-modal-footer target="modal-add-contact" confirm-label="Save Contact" />
        </form>
    </div>
</div>
@endsection
