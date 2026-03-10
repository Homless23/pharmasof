@props([
    'target' => null,
    'confirmLabel' => 'Save',
    'cancelLabel' => 'Cancel',
    'confirmClass' => 'btn-primary',
    'danger' => false,
    'confirmType' => 'submit',
])

<div class="dropdown-menu modal-footer">
    <button type="{{ $confirmType }}" class="btn {{ $danger ? 'btn-danger' : $confirmClass }}">{{ $confirmLabel }}</button>
    <button type="button" class="btn btn-ghost" data-modal-close @if($target) data-modal-target="{{ $target }}" @endif>{{ $cancelLabel }}</button>
    {{ $slot }}
</div>
