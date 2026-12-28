<div class="workspace-shell" data-layout="workspace">
    <header class="workspace-masthead">
        <x-brand :href="route('workspace', ['locale' => app()->getLocale()])" />
        <div class="workspace-account">
            <bdi class="account-name">{{ auth()->user()->name }}</bdi>
            <form method="post" action="{{ route('logout', ['locale' => app()->getLocale()]) }}">
                @csrf
                <button class="logout-button" type="submit">{{ __('ui.sign_out') }}</button>
            </form>
        </div>
    </header>

    <aside class="workspace-sidebar">
        <nav aria-label="{{ __('ui.primary_navigation') }}" class="sidebar-nav">
            <a href="{{ route('workspace', ['locale' => app()->getLocale()]) }}" @if(request()->routeIs('workspace')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2"/><path d="M3.5 9.5h17M9 10v9M14 13h3"/></svg>
                {{ __('ui.workspace') }}
            </a>
            <a href="{{ route('papers.index', app()->getLocale()) }}" @if(request()->routeIs('papers.index', 'papers.show')) aria-current="page" @endif>
                {{ __('papers.papers') }}
            </a>
            <a href="{{ route('reviews.inbox', app()->getLocale()) }}" @if(request()->routeIs('reviews.inbox', 'reviews.show')) aria-current="page" @endif>{{ __('reviews.title') }}</a>
            <a href="{{ route('decisions.inbox',app()->getLocale()) }}">{{ __('decisions.notifications') }}</a>
            @if(app(\App\Modules\Identity\Contracts\ConferencePermissions::class)->hasAnyConference(auth()->id(), 'attendance'))
                <a href="{{ route('attendance.index',app()->getLocale()) }}" @if(request()->routeIs('attendance.*')) aria-current="page" @endif>{{ __('extensions.attendance') }}</a>
            @endif
            @if(app(\App\Modules\Identity\Contracts\ScientificAccess::class)->chairConferences(auth()->id()))
                <a href="{{ route('publication.index',app()->getLocale()) }}" @if(request()->routeIs('publication.*')) aria-current="page" @endif>{{ __('extensions.publication') }}</a>
            @endif
            @if(app(\App\Modules\Identity\Contracts\ConferencePermissions::class)->hasAnyConference(auth()->id(), 'finance'))
                <a href="{{ route('registration.finance.index',app()->getLocale()) }}">{{ __('registration.finance') }}</a>
            @endif
        </nav>
    </aside>

    <div class="workspace-body">
        <div class="workspace-bar">
            <span class="workspace-context">{{ $context }}</span>
            @include('shared.languages')
        </div>
        <main id="main-content" class="workspace-content" tabindex="-1">
            <x-feedback />
            {{ $slot }}
        </main>
    </div>
</div>
