@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--pharmacies"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-store&quot;><path d=&quot;m2 7 4.41-2.205a2 2 0 0 1 1.79 0L12 7l3.8-1.9a2 2 0 0 1 1.8 0L22 7v14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7Z&quot;/><path d=&quot;M6 14v4&quot;/><path d=&quot;M10 14v4&quot;/><path d=&quot;M14 14v4&quot;/><path d=&quot;M18 14v4&quot;/><path d=&quot;M6 7v4a2 2 0 0 0 4 0V7&quot;/><path d=&quot;M10 7v4a2 2 0 0 0 4 0V7&quot;/><path d=&quot;M14 7v4a2 2 0 0 0 4 0V7&quot;/></svg>'"
    title="Pharmacy Locations"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>'.$rows->count().' locations</span>'"
>
    <x-slot:actions>
        <button class="btn btn-primary" type="button" data-modal-open="modal-add-pharmacy" aria-controls="modal-add-pharmacy" aria-expanded="false">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>' !!} Add Location
        </button>
    </x-slot:actions>
</x-page-hero>

<div class="card table-wrap stagger" style="max-width: 800px;">
    <table class="table table-animated">
        <thead>
            <tr>
                <th>Pharmacy Name</th>
                <th>Internal Code</th>
                <th>Status</th>
                <th style="text-align: right;">Context Switch</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
                <tr>
                    <td>
                        <strong style="display:flex; align-items:center; gap:8px;">
                            {{ $row->name }}
                            @if($row->id === $currentPharmacyId)
                                <span class="pill pill-active" style="font-size: 10px; padding: 2px 6px;">CURRENT</span>
                            @endif
                        </strong>
                    </td>
                    <td>{{ $row->code }}</td>
                    <td>
                        @if ($row->is_active)
                            <span class="pill pill-active">Active</span>
                        @else
                            <span class="pill">Inactive</span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        @if($row->is_active && $row->id !== $currentPharmacyId)
                            <form method="POST" action="{{ route('admin.pharmacies.switch') }}" style="display: inline-block;">
                                @csrf
                                <input type="hidden" name="pharmacy_id" value="{{ $row->id }}">
                                <button type="submit" class="btn btn-soft" style="padding: 4px 12px; font-size: 13px;">
                                    {!! '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right-left" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="m16 3 4 4-4 4"/><path d="M20 7H4"/><path d="m8 21-4-4 4-4"/><path d="M4 17h16"/></svg>' !!} Switch Context
                                </button>
                            </form>
                        @elseif($row->id === $currentPharmacyId)
                            <button class="btn btn-soft" disabled style="opacity:0.5; padding: 4px 12px; font-size: 13px;">Active Context</button>
                        @endif
                    </td>
                </tr>
            @endforeach
            @if($rows->isEmpty())
                <tr>
                    <td colspan="4">
                        <x-empty-state
                            :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-store empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><path d=&quot;m2 7 4.41-2.205a2 2 0 0 1 1.79 0L12 7l3.8-1.9a2 2 0 0 1 1.8 0L22 7v14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7Z&quot;/><path d=&quot;M6 14v4&quot;/><path d=&quot;M10 14v4&quot;/><path d=&quot;M14 14v4&quot;/><path d=&quot;M18 14v4&quot;/><path d=&quot;M6 7v4a2 2 0 0 0 4 0V7&quot;/><path d=&quot;M10 7v4a2 2 0 0 0 4 0V7&quot;/><path d=&quot;M14 7v4a2 2 0 0 0 4 0V7&quot;/></svg>'"
                            message="No Pharmacies Registered"
                        />
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
</div>

<div id="modal-add-pharmacy" class="modal-overlay" hidden>
    <div class="modal">
        <form method="POST" action="{{ route('admin.pharmacies.store') }}">
            @csrf
            <h3 style="margin-top:0;">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>' !!} Register New Pharmacy Location</h3>
            <div class="field">
                <label>Pharmacy Name *<input type="text" name="name" required></label>
            </div>
            <div class="field">
                <label>Internal Branch Code *<input type="text" name="code" required pattern="^[A-Za-z0-9\-_]+$" title="Alphanumeric, dashes, underscores only"></label>
            </div>
            <x-modal-footer target="modal-add-pharmacy" confirm-label="Register Location" />
        </form>
    </div>
</div>
@endsection
