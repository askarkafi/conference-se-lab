@php
    $locale = app()->getLocale();
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#183c32">
    <title>@yield('title') · ConferenceSE Lab</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">{{ __('ui.skip') }}</a>

    @auth
        <div class="workspace-shell">
            <aside class="workspace-sidebar">
                <a class="brand" href="{{ route('workspace', ['locale' => $locale]) }}">
                    @include('shared.mark')
                    <span dir="ltr">ConferenceSE <span class="brand-lab">Lab</span></span>
                </a>
                <nav aria-label="{{ __('ui.primary_navigation') }}" class="sidebar-nav">
                    <a href="{{ route('workspace', ['locale' => $locale]) }}" @if(request()->routeIs('workspace')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2"/><path d="M3.5 9.5h17M9 10v9M14 13h3"/></svg>
                        {{ __('ui.workspace') }}
                    </a>
                </nav>
                <div class="sidebar-account">
                    <span class="account-name" dir="auto">{{ auth()->user()->name }}</span>
                    <form method="post" action="{{ route('logout', ['locale' => $locale]) }}">
                        @csrf
                        <button class="logout-button" type="submit">{{ __('ui.sign_out') }}</button>
                    </form>
                </div>
            </aside>
            <div class="workspace-body">
                <header class="workspace-bar">
                    <span class="workspace-context">@yield('context', __('ui.workspace'))</span>
                    @include('shared.languages')
                </header>
                <main id="main-content" class="workspace-content" tabindex="-1">
                    @if (session('status'))
                        <p class="notice" role="status">{{ session('status') }}</p>
                    @endif
                    @yield('content')
                </main>
            </div>
        </div>
    @else
        <main id="main-content" class="guest-content" tabindex="-1">
            @yield('content')
        </main>
    @endauth
</body>
</html>
