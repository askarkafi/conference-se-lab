@props(['name', 'label', 'value' => null, 'type' => 'text'])

<x-field :$name :$label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
        {{ $attributes }} @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
</x-field>
