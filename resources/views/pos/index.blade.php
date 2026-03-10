@extends('layouts.dashboard')

@push('head')
    @livewireStyles
@endpush

@section('content')
    <x-page-hero
        page-class="page--terminal"
        :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot; stroke-linecap=&quot;round&quot; stroke-linejoin=&quot;round&quot;><path d=&quot;M2 7h20&quot;/><path d=&quot;M5 7v11a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7&quot;/><path d=&quot;M9 12h6&quot;/><path d=&quot;M9 16h3&quot;/><path d=&quot;M9 3h6&quot;/></svg>'"
        title="Point of Sale"
        :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>Fast checkout terminal</span>'"
    />

    <livewire:pos-terminal />
@endsection

@push('scripts')
    @livewireScripts
@endpush
