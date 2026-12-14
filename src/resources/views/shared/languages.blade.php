@php
    $currentLanguage = app()->getLocale();
    $page = request()->route()?->getName();
    $conferencePages = ['conferences.show', 'conferences.edit', 'conferences.public'];
    $paperPages = ['papers.index', 'papers.show', 'papers.create', 'papers.queue', 'papers.screening'];
    $localeRoute = in_array($page, [...$conferencePages, ...$paperPages, 'conferences.create'], true)
        ? $page : (auth()->check() ? 'workspace' : 'login');
    $currentLocation = match (true) {
        in_array($localeRoute, $conferencePages, true) => ['conference' => request()->route('conference')],
        in_array($localeRoute, $paperPages, true) => array_filter([
            'conference' => request()->route('conference'), 'paper' => request()->route('paper'),
            'page' => request()->integer('page') > 1 ? request()->integer('page') : null,
        ]),
        $localeRoute === 'workspace' && request()->integer('page') > 1 => ['page' => request()->integer('page')],
        default => [],
    };
@endphp
<nav class="language-switch" aria-label="{{ __('ui.language') }}">
    @foreach (['fa' => 'فارسی', 'en' => 'English'] as $language => $label)
        <a href="{{ route($localeRoute, ['locale' => $language, ...$currentLocation]) }}"
            lang="{{ $language }}" dir="{{ $language === 'fa' ? 'rtl' : 'ltr' }}"
            @if ($language === $currentLanguage) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</nav>
