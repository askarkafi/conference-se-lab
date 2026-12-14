@props(['name', 'label'])

<div {{ $attributes->class('form-field') }}>
    <label for="{{ $name }}">{{ $label }}</label>
    {{ $slot }}
    @error($name)
        <p class="field-error" id="{{ $name }}-error">{{ $message }}</p>
    @enderror
</div>
