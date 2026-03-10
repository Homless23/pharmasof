@extends('layouts.dashboard')

@section('content')
<x-page-hero
    :icon="'<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;24&quot; height=&quot;24&quot; viewBox=&quot;0 0 24 24&quot; fill=&quot;none&quot; stroke=&quot;currentColor&quot; stroke-width=&quot;2&quot;><rect x=&quot;3&quot; y=&quot;3&quot; width=&quot;7&quot; height=&quot;7&quot;/><rect x=&quot;14&quot; y=&quot;3&quot; width=&quot;7&quot; height=&quot;7&quot;/><rect x=&quot;14&quot; y=&quot;14&quot; width=&quot;7&quot; height=&quot;7&quot;/><rect x=&quot;3&quot; y=&quot;14&quot; width=&quot;7&quot; height=&quot;7&quot;/></svg>'"
    :title="ucwords(str_replace('-', ' ', $module))"
    :subtitle="'<span class=&quot;pill&quot; style=&quot;margin-top: 4px;&quot;>Module Shell</span>'"
/>

<section class="section-card">
    <x-empty-state
        message="Module scaffold is active"
        hint="Business workflows can now be expanded safely with role controls and logging."
    />
</section>
@endsection
