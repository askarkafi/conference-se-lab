@props(['headingId', 'heading'])

<section aria-labelledby="{{ $headingId }}" {{ $attributes->class('data-panel') }}>
    <header class="panel-heading">
        <h2 id="{{ $headingId }}">{{ $heading }}</h2>
        {{ $headingAside ?? '' }}
    </header>
    {{ $slot }}
</section>
