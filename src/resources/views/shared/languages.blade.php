@php
    $currentLanguage = app()->getLocale();
    $localeRoute = request()->routeIs('conferences.show') ? 'conferences.show' : (auth()->check() ? 'workspace' : 'login');
    $currentLocation = match (true) {
        $localeRoute === 'conferences.show' => ['conference' => request()->route('conference')],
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
