@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--suppliers"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-building-2&quot;><path d=&quot;M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z&quot;/><path d=&quot;M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2&quot;/><path d=&quot;M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2&quot;/><path d=&quot;M10 6h4&quot;/><path d=&quot;M10 10h4&quot;/><path d=&quot;M10 14h4&quot;/><path d=&quot;M10 18h4&quot;/></svg>'"
    title="Suppliers Directory"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>'.$rows->count().' suppliers</span>'"
>
    <x-slot:actions>
        <button class="btn btn-primary" type="button" data-modal-open="modal-add-supplier" aria-controls="modal-add-supplier" aria-expanded="false">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>' !!} Add Supplier
        </button>
    </x-slot:actions>
</x-page-hero>

<div class="card table-wrap stagger" style="margin-bottom: 24px;">
    <table class="table table-animated">
        <thead>
            <tr>
                <th>Supplier Name</th>
                <th>Contact Info</th>
                <th>Address</th>
                <th>Status</th>
                <th style="width: 120px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><strong>{{ $row->name }}</strong></td>
                    <td>
                        <div>{{ $row->contact_person ?? 'N/A' }}</div>
                        <div style="font-size: 12px; color: var(--clr-text-muted);">
                            @if($row->phone){!! '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-smartphone" style="display:inline;vertical-align:text-bottom;margin-right:2px;"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/></svg>' !!} {{ $row->phone }}<br>@endif
                            @if($row->email){!! '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-inbox" style="display:inline;vertical-align:text-bottom;margin-right:2px;"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>' !!} {{ $row->email }}@endif
                        </div>
                    </td>
                    <td>{{ $row->address ?? '-' }}</td>
                    <td>
                        @if ($row->is_active)
                            <span class="pill pill-active">Active</span>
                        @else
                            <span class="pill">Inactive</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('suppliers.ledger', $row->id) }}" class="btn btn-soft" style="font-size: 12px; padding: 4px 8px;">
                            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-book" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>' !!} Ledger
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">
                    <x-empty-state
                        :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-building-2 empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><path d=&quot;M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z&quot;/><path d=&quot;M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2&quot;/><path d=&quot;M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2&quot;/><path d=&quot;M10 6h4&quot;/><path d=&quot;M10 10h4&quot;/><path d=&quot;M10 14h4&quot;/><path d=&quot;M10 18h4&quot;/></svg>'"
                        message="No Suppliers Found"
                    />
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div id="modal-add-supplier" class="modal-overlay" hidden>
    <div class="modal">
        <form method="POST" action="{{ route('suppliers.store') }}">
            @csrf
            <h3 style="margin-top:0;">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>' !!} Add New Supplier</h3>
            <div class="field"><label>Supplier Name *<input type="text" name="name" required></label></div>
            <div class="field"><label>Contact Person<input type="text" name="contact_person"></label></div>
            <div style="display:flex; gap:12px;">
                <div class="field" style="flex:1;"><label>Phone<input type="text" name="phone"></label></div>
                <div class="field" style="flex:1;"><label>Email<input type="email" name="email"></label></div>
            </div>
            <div class="field"><label>Address<input type="text" name="address"></label></div>
            <div class="field"><label>Notes<input type="text" name="notes"></label></div>
            <x-modal-footer target="modal-add-supplier" confirm-label="Save Supplier" />
        </form>
    </div>
</div>
@endsection
