@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--medicines"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-pill&quot;><path d=&quot;m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z&quot;/><path d=&quot;m8.5 8.5 7 7&quot;/></svg>'"
    title="Medicines & Inventory"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>'.$rows->count().' items</span>'"
>
    <x-slot:actions>
        <button class="btn btn-primary" type="button" data-modal-open="modal-add-medicine" aria-controls="modal-add-medicine" aria-expanded="false">
            {!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>' !!} <span data-en="Add Medicine" data-np="औषधि थप्नुस्">Add Medicine</span>
        </button>
    </x-slot:actions>
</x-page-hero>

<x-filter-bar class="stagger">
    <form method="GET" action="{{ route('medicines.index') }}" class="filter-form">
        <div class="search-wrap" style="flex: 1; min-width: 250px; margin-bottom: 0;">
            <span class="search-icon">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>' !!}</span>
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by name, SKU, or generic name..." style="margin-bottom: 0;" data-en="Search" data-np="खोज्नुस्">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="hidden" name="include_archived" value="{{ $includeArchived ? 1 : 0 }}">
        </div>
        <div class="filter-form__chips">
            <a class="chip {{ $status === 'all' && !$includeArchived ? 'is-active' : '' }}" href="{{ route('medicines.index', ['status' => 'all', 'include_archived' => 0, 'q' => $q, 'sort' => $sort, 'dir' => $dir]) }}">All Active</a>
            <a class="chip {{ $status === 'active' ? 'is-active' : '' }}" href="{{ route('medicines.index', ['status' => 'active', 'include_archived' => 0, 'q' => $q, 'sort' => $sort, 'dir' => $dir]) }}">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check" style="display:inline;vertical-align:text-bottom;margin-right:2px;"><line x1="20" x2="9" y1="6" y2="17"/><line x1="9" x2="4" y1="17" y2="12"/></svg>' !!} Active</a>
            <a class="chip {{ $status === 'inactive' ? 'is-active' : '' }}" href="{{ route('medicines.index', ['status' => 'inactive', 'include_archived' => 0, 'q' => $q, 'sort' => $sort, 'dir' => $dir]) }}">Inactive</a>
            <a class="chip {{ $includeArchived ? 'is-active' : '' }}" href="{{ route('medicines.index', ['status' => $status, 'include_archived' => 1, 'q' => $q, 'sort' => $sort, 'dir' => $dir]) }}">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-archive" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/></svg>' !!} Show Archived</a>
        </div>
        <button type="submit" class="btn btn-soft">Filter</button>
    </form>
</x-filter-bar>

<div class="card table-wrap stagger">
    <table class="table table-animated">
        <thead>
            <tr>
                <th><a href="{{ route('medicines.index', ['sort' => 'sku', 'dir' => $sort==='sku'&&$dir==='asc'?'desc':'asc', 'q'=>$q, 'status'=>$status, 'include_archived'=>$includeArchived]) }}">SKU {{ $sort==='sku'?($dir==='asc'?'↑':'↓'):'' }}</a></th>
                <th><a href="{{ route('medicines.index', ['sort' => 'name', 'dir' => $sort==='name'&&$dir==='asc'?'desc':'asc', 'q'=>$q, 'status'=>$status, 'include_archived'=>$includeArchived]) }}">Medicine {{ $sort==='name'?($dir==='asc'?'↑':'↓'):'' }}</a></th>
                <th>Form / Strength</th>
                <th>Stock</th>
                <th>Reorder At</th>
                <th>Status</th>
                <th style="width: 100px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr class="{{ $row->trashed() ? 'row-expired' : '' }}">
                    <td><strong>{{ $row->sku }}</strong></td>
                    <td>
                        <div style="font-weight: 600;" data-en="Medicine Name" data-np="औषधिको नाम">{{ $row->name }}</div>
                        <div style="font-size: 12px; color: var(--clr-text-muted);" data-en="Generic Name" data-np="सामान्य नाम">{{ $row->generic_name }}</div>
                    </td>
                    <td>{{ $row->dosage_form }} <span style="color:var(--clr-text-muted)">{{ $row->strength }}</span></td>
                    <td>
                        @php
                            $available = $row->batches()->where('quantity_remaining', '>', 0)->whereDate('expiry_date', '>=', today())->sum('quantity_remaining');
                            $low = $available <= $row->reorder_level;
                        @endphp
                        <span class="{{ $low ? 'low-stock-num' : '' }}">{{ $available }}</span>
                    </td>
                    <td>{{ $row->reorder_level }}</td>
                    <td>
                        @if ($row->trashed())
                            <span class="pill">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-archive" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/></svg>' !!} Archived</span>
                        @elseif ($row->is_active)
                            <span class="pill pill-active">Active</span>
                        @else
                            <span class="pill">Inactive</span>
                        @endif
                    </td>
                    <td>
                        <details class="dropdown">
                            <summary class="btn-ghost" style="padding: 4px 8px;">Actions</summary>
                            <div class="dropdown-menu">
                                @if ($row->trashed())
                                    <form method="POST" action="{{ route('medicines.restore', $row->id) }}">
                                        @csrf
                                        <button class="dropdown-item">Restore</button>
                                    </form>
                                @else
                                    <button class="dropdown-item" type="button" data-modal-open="modal-edit-{{ $row->id }}" aria-controls="modal-edit-{{ $row->id }}" aria-expanded="false">Edit</button>
                                    <form method="POST" action="{{ route('medicines.toggle-status', $row->id) }}">
                                        @csrf
                                        <button class="dropdown-item">{{ $row->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                    <hr>
                                    <form method="POST" action="{{ route('medicines.archive', $row->id) }}">
                                        @csrf
                                        <button class="dropdown-item dropdown-item--danger">Archive</button>
                                    </form>
                                @endif
                            </div>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">
                    <x-empty-state
                        :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;48&quot; height=&quot;48&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot; class=&quot;lucide lucide-pill empty-state__icon-svg&quot; style=&quot;display:inline;vertical-align:text-bottom;margin-right:4px;&quot;><path d=&quot;m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z&quot;/><path d=&quot;m8.5 8.5 7 7&quot;/></svg>'"
                        message="No Medicines Found"
                    />
                </td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div id="modal-add-medicine" class="modal-overlay" hidden>
    <div class="modal">
        <form method="POST" action="{{ route('medicines.store') }}">
            @csrf
            <h3 style="margin-top:0;">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-plus" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>' !!} <span data-en="Add Medicine" data-np="औषधि थप्नुस्">Add New Medicine</span></h3>
            <div class="field"><label>SKU *<input type="text" name="sku" required></label></div>
            <div class="field"><label>Name *<input type="text" name="name" required></label></div>
            <div class="field"><label>Generic Name<input type="text" name="generic_name"></label></div>
            <div style="display:flex; gap:12px;">
                <div class="field" style="flex:1;"><label>Form<input type="text" name="dosage_form"></label></div>
                <div class="field" style="flex:1;"><label>Strength<input type="text" name="strength"></label></div>
            </div>
            <div class="field"><label>Manufacturer<input type="text" name="manufacturer"></label></div>
            <div class="field"><label>Reorder Level<input type="number" name="reorder_level" min="0"></label></div>
            <x-modal-footer target="modal-add-medicine" confirm-label="Save Medicine" />
        </form>
    </div>
</div>

@foreach($rows as $row)
    @if(!$row->trashed())
    <div id="modal-edit-{{ $row->id }}" class="modal-overlay" hidden>
        <div class="modal">
            <form method="POST" action="{{ route('medicines.update', $row->id) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="include_archived" value="{{ $includeArchived ? 1 : 0 }}">
                <h3 style="margin-top:0;">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-pencil" style="display:inline;vertical-align:text-bottom;margin-right:4px;"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>' !!} Edit {{ $row->name }}</h3>
                <div class="field"><label>SKU *<input type="text" name="sku" required value="{{ $row->sku }}"></label></div>
                <div class="field"><label>Name *<input type="text" name="name" required value="{{ $row->name }}"></label></div>
                <div class="field"><label>Generic Name<input type="text" name="generic_name" value="{{ $row->generic_name }}"></label></div>
                <div style="display:flex; gap:12px;">
                    <div class="field" style="flex:1;"><label>Form<input type="text" name="dosage_form" value="{{ $row->dosage_form }}"></label></div>
                    <div class="field" style="flex:1;"><label>Strength<input type="text" name="strength" value="{{ $row->strength }}"></label></div>
                </div>
                <div class="field"><label>Manufacturer<input type="text" name="manufacturer" value="{{ $row->manufacturer }}"></label></div>
                <div class="field"><label>Reorder Level<input type="number" name="reorder_level" min="0" value="{{ $row->reorder_level }}"></label></div>
                <x-modal-footer :target="'modal-edit-'.$row->id" confirm-label="Save Changes" />
            </form>
        </div>
    </div>
    @endif
@endforeach
@endsection
