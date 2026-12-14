@php
    $locale = app()->getLocale();
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}" data-palette="{{ \App\Support\Appearance::systemPalette() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <title>@yield('title') · ConferenceSE Lab</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas text-content">
    <a class="skip-link" href="#main-content">{{ __('ui.skip') }}</a>

    @hasSection('public-content')
        <x-public-conference-shell>
            @yield('public-content')
        </x-public-conference-shell>
    @elseif (auth()->check())
        <x-workspace-shell>
            <x-slot:context>@yield('context', __('ui.workspace'))</x-slot:context>
            @yield('content')
        </x-workspace-shell>
    @else
        <x-authentication-shell>
            @yield('content')
        </x-authentication-shell>
    @endif
</body>
</html>
