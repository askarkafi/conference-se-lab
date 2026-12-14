<div data-layout="public-conference">
    <header class="public-conference-header">
        <x-brand :href="route('conferences.public', ['locale' => app()->getLocale(), 'conference' => request()->route('conference')])" />
        @include('shared.languages')
    </header>
    <main id="main-content" class="public-conference-main" tabindex="-1">{{ $slot }}</main>
</div>
