@extends('layouts.dashboard')

@section('content')
<x-page-hero
    page-class="page--operations"
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot;><circle cx=&quot;12&quot; cy=&quot;12&quot; r=&quot;10&quot;/><path d=&quot;m15 9-6 6&quot;/><path d=&quot;m9 9 6 6&quot;/></svg>'"
    title="POS Operations"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>Sensitive actions with audit trail</span>'"
/>

<section class="section-card">
    <div class="section-card__header">
        <div class="section-card__icon">{!! '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15V6"/><path d="M18.5 8.5 12 12l-6.5-3.5"/><path d="M3 6v9"/><path d="M3 6 12 2l9 4-9 4Z"/><path d="M3 15l9 5 9-5"/></svg>' !!}</div>
        <div>
            <h2 class="section-card__title">Void Sale</h2>
            <div class="section-card__subtitle">Only use when correction is required by policy.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('pos.void') }}" class="form-grid">
        @csrf
        <label class="field">
            <span>Sale Number</span>
            <input type="text" name="sale_number" required>
        </label>
        <label class="field span-2">
            <span>Reason</span>
            <input type="text" name="reason" required>
        </label>
        <div class="field span-3">
            <button class="btn btn-danger" type="submit">Void Sale</button>
        </div>
    </form>
</section>
@endsection
