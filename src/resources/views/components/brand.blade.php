@props(['href'])

<a href="{{ $href }}" {{ $attributes->class('brand') }}>
    @include('shared.mark')
    <bdi dir="ltr">ConferenceSE <span class="brand-lab">Lab</span></bdi>
</a>
