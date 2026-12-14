@props(['status'])

<span data-status="{{ $status }}" {{ $attributes->class('status-tag') }}>
    {{ __('ui.status.'.$status) }}
</span>
