@props([
    'icon' => null,
    'message' => '',
    'actionLabel' => null,
    'actionUrl' => null,
    'hint' => null,
])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    @if($icon)
        <div class="empty-state__icon">{!! $icon !!}</div>
    @endif
    <div class="empty-state__title">{{ $message }}</div>
    @if($hint)
        <div class="empty-state__hint">{{ $hint }}</div>
    @endif
    {{ $slot }}
    @if($actionLabel && $actionUrl)
        <a href="{{ $actionUrl }}" class="btn btn-soft empty-state__action">{{ $actionLabel }}</a>
    @endif
</div>
