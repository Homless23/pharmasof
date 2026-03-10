@props([
    'icon' => null,
    'title' => '',
    'subtitle' => null,
    'pageClass' => null,
])

<div class="page-hero {{ $pageClass }}">
    <div class="page-hero__title">
        <div class="page-hero__icon">
            {!! html_entity_decode((string) $icon, ENT_QUOTES, 'UTF-8') !!}
        </div>
        <div>
            <h1>{{ $title }}</h1>
            @if(!is_null($subtitle))
                <div class="page-hero__subtitle">{!! $subtitle !!}</div>
            @endif
        </div>
    </div>
    @isset($actions)
        <div class="actions">
            {{ $actions }}
        </div>
    @endisset
</div>
